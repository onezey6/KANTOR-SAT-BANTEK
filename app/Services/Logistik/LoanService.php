<?php

declare(strict_types=1);

namespace App\Services\Logistik;

use App\Enums\Logistik\BaDocumentType;
use App\Enums\Logistik\ItemCondition;
use App\Enums\Logistik\ItemStatus;
use App\Enums\Logistik\LoanStatus;
use App\Enums\Logistik\LoanType;
use App\Models\Logistik\LogItem;
use App\Models\Logistik\LogLoan;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LoanService
{
    public function __construct(
        private DocumentNumberService $numbers,
        private BeritaAcaraService $documents,
    ) {}

    public function markOverdueLoans(int $roomId): int
    {
        return LogLoan::query()
            ->where('room_id', $roomId)
            ->where('status', LoanStatus::Dipinjam->value)
            ->whereDate('due_date', '<', today()->toDateString())
            ->update(['status' => LoanStatus::Terlambat->value]);
    }

    /**
     * @param  array<int, array{item_id: int, qty: int, accessories?: array<int, array{name: string, qty_out: int}>}>  $rows
     */
    public function create(
        int $roomId,
        User $requester,
        User $borrower,
        LoanType $type,
        string $purpose,
        ?string $destination,
        string $startDate,
        string $dueDate,
        array $rows,
        ?string $notes = null,
    ): LogLoan {
        return DB::transaction(function () use ($roomId, $borrower, $type, $purpose, $destination, $startDate, $dueDate, $rows, $notes): LogLoan {
            $year = (int) now()->year;
            $sequence = $this->numbers->nextSequence($roomId, 'loan', $year);

            $loan = LogLoan::query()->create([
                'room_id' => $roomId,
                'code' => sprintf('PJM/%d/%04d', $year, $sequence),
                'loan_type' => $type,
                'borrower_user_id' => $borrower->id,
                'destination' => $destination,
                'purpose' => $purpose,
                'start_date' => $startDate,
                'due_date' => $dueDate,
                'requested_at' => now(),
                'status' => LoanStatus::Diajukan,
                'notes' => $notes,
            ]);

            foreach ($rows as $row) {
                $loanItem = $loan->items()->create([
                    'item_id' => $row['item_id'],
                    'qty' => $row['qty'],
                ]);

                foreach ($row['accessories'] ?? [] as $acc) {
                    if (trim($acc['name']) !== '') {
                        $loanItem->accessories()->create([
                            'name' => trim($acc['name']),
                            'qty_out' => max(1, (int) ($acc['qty_out'] ?? 1)),
                            'qty_in' => 0,
                        ]);
                    }
                }
            }

            return $loan->load('items.item');
        });
    }

    public function approve(LogLoan $loan, User $approver): LogLoan
    {
        $this->ensureStatus($loan, LoanStatus::Diajukan, 'Hanya pengajuan yang menunggu persetujuan bisa disetujui.');

        return DB::transaction(function () use ($loan, $approver): LogLoan {
            $loan->update([
                'status' => LoanStatus::Disetujui,
                'approved_by' => $approver->id,
                'approved_at' => now(),
            ]);

            $this->documents->issue($loan->refresh(), BaDocumentType::PinjamPakai, $approver);

            AuditLogger::log(
                action: 'approve',
                tableName: 'log_loans',
                recordId: $loan->id,
                description: sprintf('Menyetujui peminjaman %s dan menerbitkan BA Pinjam Pakai', $loan->code),
                roomId: $loan->room_id,
                user: $approver,
            );

            return $loan->refresh();
        });
    }

    public function reject(LogLoan $loan, User $approver, string $reason): LogLoan
    {
        $this->ensureStatus($loan, LoanStatus::Diajukan, 'Hanya pengajuan yang menunggu persetujuan bisa ditolak.');

        $loan->update([
            'status' => LoanStatus::Ditolak,
            'approved_by' => $approver->id,
            'approved_at' => now(),
            'rejected_reason' => $reason,
        ]);

        AuditLogger::log(
            action: 'reject',
            tableName: 'log_loans',
            recordId: $loan->id,
            description: sprintf('Menolak peminjaman %s: %s', $loan->code, $reason),
            roomId: $loan->room_id,
            user: $approver,
        );

        return $loan->refresh();
    }

    public function handover(LogLoan $loan, ?User $actor = null): LogLoan
    {
        $this->ensureStatus($loan, LoanStatus::Disetujui, 'Barang hanya bisa diserahkan setelah pengajuan disetujui.');

        return DB::transaction(function () use ($loan, $actor): LogLoan {
            $loan->loadMissing('items.item.category');

            foreach ($loan->items as $line) {
                $item = LogItem::query()->lockForUpdate()->find($line->item_id);

                if ($item === null) {
                    continue;
                }

                $line->update([
                    'condition_out' => $line->condition_out ?? $item->condition,
                ]);

                if ($item->category?->is_serialized) {
                    if ($item->status !== ItemStatus::Tersedia) {
                        throw ValidationException::withMessages([
                            'items' => "{$item->code} tidak lagi tersedia untuk diserahkan.",
                        ]);
                    }
                    $item->update(['status' => ItemStatus::Dipinjam]);
                } else {
                    if ($line->qty > $item->quantity) {
                        throw ValidationException::withMessages([
                            'items' => "Stok {$item->code} tidak mencukupi ({$item->quantity}).",
                        ]);
                    }
                    $item->decrement('quantity', $line->qty);
                    if ($item->fresh()->quantity === 0) {
                        $item->update(['status' => ItemStatus::Dipinjam]);
                    }
                }
            }

            $loan->update(['status' => LoanStatus::Dipinjam]);

            AuditLogger::log(
                action: 'handover',
                tableName: 'log_loans',
                recordId: $loan->id,
                description: sprintf('Menyerahkan barang untuk peminjaman %s', $loan->code),
                roomId: $loan->room_id,
                user: $actor,
            );

            return $loan->refresh();
        });
    }

    public function cancel(LogLoan $loan): LogLoan
    {
        $this->ensureStatus($loan, LoanStatus::Diajukan, 'Hanya pengajuan yang belum diproses bisa dibatalkan.');

        $loan->update(['status' => LoanStatus::Dibatalkan]);

        return $loan->refresh();
    }

    /**
     * Catat pengembalian barang di kios masuk atau proses manual.
     *
     * @param  array<int, string>  $conditions  [loan_item_id => kondisi]
     * @param  array<int, string>  $damageNotes
     */
    public function receive(LogLoan $loan, array $conditions = [], array $damageNotes = [], ?User $actor = null): LogLoan
    {
        if (! in_array($loan->status, [LoanStatus::Dipinjam, LoanStatus::Terlambat], true)) {
            throw ValidationException::withMessages([
                'status' => 'Barang hanya bisa dikembalikan dari peminjaman yang sedang berjalan.',
            ]);
        }

        return DB::transaction(function () use ($loan, $conditions, $damageNotes, $actor): LogLoan {
            $loan->loadMissing('items.item.category', 'items.accessories');

            foreach ($loan->items as $line) {
                $item = LogItem::query()->lockForUpdate()->find($line->item_id);

                $conditionIn = ItemCondition::tryFrom((string) ($conditions[$line->id] ?? ''))
                    ?? $line->condition_out
                    ?? $item?->condition
                    ?? ItemCondition::Baik;

                $line->update([
                    'condition_in' => $conditionIn,
                    'qty_returned' => $line->qty,
                    'damage_note' => $damageNotes[$line->id] ?? $line->damage_note,
                ]);

                foreach ($line->accessories as $acc) {
                    $acc->update(['qty_in' => $acc->qty_out]);
                }

                if ($item === null) {
                    continue;
                }

                if ($item->category?->is_serialized) {
                    $nextStatus = $conditionIn === ItemCondition::Hilang
                        ? ItemStatus::Dihapuskan
                        : ($conditionIn === ItemCondition::RusakBerat ? ItemStatus::Diservis : ItemStatus::Tersedia);

                    $item->update([
                        'status' => $nextStatus,
                        'condition' => $conditionIn,
                    ]);
                } else {
                    $item->increment('quantity', $line->qty);
                    $item->update([
                        'status' => ItemStatus::Tersedia,
                        'condition' => $conditionIn,
                    ]);
                }
            }

            $loan->update([
                'status' => LoanStatus::Selesai,
                'returned_at' => now(),
            ]);

            AuditLogger::log(
                action: 'return',
                tableName: 'log_loans',
                recordId: $loan->id,
                description: sprintf('Menerima pengembalian barang untuk peminjaman %s', $loan->code),
                roomId: $loan->room_id,
                user: $actor,
            );

            return $loan->refresh();
        });
    }

    /**
     * Buat peminjaman piket shift otomatis dari kios keluar.
     */
    public function createShiftLoan(int $roomId, User $operator, User $borrower, LogItem $item): LogLoan
    {
        if ((int) $item->room_id !== $roomId) {
            throw ValidationException::withMessages(['item' => 'Barang tidak terdaftar di Ruang Logistik.']);
        }

        if ($item->status !== ItemStatus::Tersedia) {
            throw ValidationException::withMessages([
                'item' => "{$item->code} tidak tersedia (status: {$item->status->label()}).",
            ]);
        }

        if ($this->isOnActiveLoan($item->id)) {
            throw ValidationException::withMessages([
                'item' => "{$item->code} masih tercatat pada peminjaman lain.",
            ]);
        }

        return DB::transaction(function () use ($roomId, $operator, $borrower, $item): LogLoan {
            $loan = $this->create(
                roomId: $roomId,
                requester: $operator,
                borrower: $borrower,
                type: LoanType::PiketShift,
                purpose: 'Piket shift — pengambilan '.$item->name,
                destination: null,
                startDate: now()->toDateString(),
                dueDate: now()->addDay()->toDateString(),
                rows: [['item_id' => $item->id, 'qty' => 1]],
                notes: 'Dibuat otomatis melalui kios piket.',
            );

            $loan->update([
                'status' => LoanStatus::Disetujui,
                'approved_by' => $operator->id,
                'approved_at' => now(),
            ]);

            return $loan->refresh()->load('items.item');
        });
    }

    /**
     * @param  array<int, int|string>  $itemIds
     * @param  array<int|string, mixed>  $quantities
     * @param  array<int|string, array<int, array{name: string, qty_out: int}>>  $accessories
     * @return array<int, array{item_id: int, qty: int, accessories: array<int, array{name: string, qty_out: int}>}>
     */
    public function buildRows(int $roomId, array $itemIds, array $quantities = [], array $accessories = []): array
    {
        $rows = [];
        $errors = [];

        foreach (array_unique(array_map('intval', $itemIds)) as $itemId) {
            $item = LogItem::with('category')
                ->where('room_id', $roomId)
                ->find($itemId);

            if ($item === null) {
                $errors[] = 'Barang tidak ditemukan di inventaris Logistik.';

                continue;
            }

            if ($item->status !== ItemStatus::Tersedia) {
                $errors[] = "{$item->code} tidak tersedia (status: {$item->status->label()}).";

                continue;
            }

            if ($item->category?->is_serialized && $this->isOnActiveLoan($item->id)) {
                $errors[] = "{$item->code} masih tercatat pada peminjaman lain.";

                continue;
            }

            $qty = $item->category?->is_serialized ? 1 : (int) ($quantities[$item->id] ?? 1);
            $qty = max(1, $qty);

            if (! $item->category?->is_serialized && $qty > $item->quantity) {
                $errors[] = "Jumlah {$item->code} melebihi stok ({$item->quantity}).";

                continue;
            }

            $rows[] = [
                'item_id' => $item->id,
                'qty' => $qty,
                'accessories' => $accessories[$item->id] ?? [],
            ];
        }

        if ($errors !== []) {
            throw ValidationException::withMessages(['items' => $errors]);
        }

        return $rows;
    }

    public function isOnActiveLoan(int $itemId): bool
    {
        return DB::table('log_loan_items')
            ->join('log_loans', 'log_loans.id', '=', 'log_loan_items.loan_id')
            ->where('log_loan_items.item_id', $itemId)
            ->whereNull('log_loans.deleted_at')
            ->whereIn('log_loans.status', [
                LoanStatus::Diajukan->value,
                LoanStatus::Disetujui->value,
                LoanStatus::Dipinjam->value,
                LoanStatus::Terlambat->value,
            ])
            ->exists();
    }

    private function ensureStatus(LogLoan $loan, LoanStatus $expected, string $message): void
    {
        if ($loan->status !== $expected) {
            throw ValidationException::withMessages(['status' => $message]);
        }
    }
}
