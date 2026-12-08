<?php

declare(strict_types=1);

namespace App\Http\Controllers\Rooms\Logistik;

use App\Http\Controllers\Concerns\ResolvesCurrentRoom;
use App\Http\Controllers\Controller;
use App\Models\LogFirearm;
use App\Models\LogFirearmPermit;
use App\Models\LogFirearmPiketLog;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Logistik\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class FirearmPiketController extends Controller
{
    use ResolvesCurrentRoom;

    public function __construct(private InventoryService $inventory) {}

    public function index(Request $request): View
    {
        $room = $this->resolveRoom($request, 'logistik');

        $availableFirearms = LogFirearm::query()
            ->where('room_id', $room->id)
            ->where('status', 'di_gudang')
            ->where('condition', 'baik')
            ->orderBy('serial_number')
            ->get();

        $activeLogs = LogFirearmPiketLog::query()
            ->with(['firearm', 'handler:id,name'])
            ->where('room_id', $room->id)
            ->whereNull('returned_at')
            ->latest('checked_out_at')
            ->get();

        $historyLogs = LogFirearmPiketLog::query()
            ->with(['firearm', 'handler:id,name'])
            ->where('room_id', $room->id)
            ->whereNotNull('returned_at')
            ->latest('returned_at')
            ->paginate(10);

        $simsaByNrp = LogFirearmPermit::query()
            ->where('room_id', $room->id)
            ->orderByDesc('expired_date')
            ->get()
            ->groupBy('holder_nrp')
            ->map(function ($group): array {
                /** @var LogFirearmPermit $permit */
                $permit = $group->first();

                return [
                    'status' => $permit->isExpired() ? 'expired' : ($permit->isExpiringSoon() ? 'expiring_soon' : 'valid'),
                    'permit_number' => $permit->permit_number,
                    'expired_date' => $permit->expired_date->format('d/m/Y'),
                ];
            })
            ->all();

        return view('rooms.logistik.piket', [
            'room' => $room,
            'availableFirearms' => $availableFirearms,
            'activeLogs' => $activeLogs,
            'historyLogs' => $historyLogs,
            'personnelSuggestions' => $this->inventory->personnelSuggestions($room->id),
            'simsaByNrp' => $simsaByNrp,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'logistik');

        $validated = $request->validate([
            'log_firearm_id' => ['required', 'integer', 'exists:log_firearms,id'],
            'borrower_name' => ['required', 'string', 'max:120'],
            'borrower_nrp' => ['required', 'string', 'max:40'],
            'borrower_rank' => ['required', 'string', 'max:60'],
            'duty_post' => ['required', 'string', 'max:120'],
            'ammo_out' => ['required', 'integer', 'min:0', 'max:500'],
            'allow_expired_simsa' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $simsa = $this->inventory->evaluatePersonnelSimsa(
            $room->id,
            $validated['borrower_nrp'],
            $validated['borrower_name'],
            (int) $validated['log_firearm_id']
        );

        if ($simsa['status'] === 'expired' && ! $request->boolean('allow_expired_simsa')) {
            throw ValidationException::withMessages([
                'borrower_nrp' => 'Penyerahan diblokir: '.$simsa['message'].' Perpanjang SIMSA terlebih dahulu atau centang opsi override darurat.',
            ]);
        }

        /** @var User $user */
        $user = $request->user();

        DB::transaction(function () use ($room, $validated, $user): void {
            /** @var LogFirearm $firearm */
            $firearm = LogFirearm::query()
                ->lockForUpdate()
                ->findOrFail((int) $validated['log_firearm_id']);

            $this->assertRoomOwnership($room, $firearm);

            if ($firearm->status !== 'di_gudang') {
                throw ValidationException::withMessages([
                    'log_firearm_id' => 'Senpi ini tidak berada di gudang (sedang dipakai piket atau perawatan).',
                ]);
            }

            if ($firearm->condition !== 'baik') {
                throw ValidationException::withMessages([
                    'log_firearm_id' => 'Senpi dalam kondisi tidak laik pakai untuk piket.',
                ]);
            }

            $ammoOut = (int) $validated['ammo_out'];
            if ($ammoOut > $firearm->ammo_stock) {
                throw ValidationException::withMessages([
                    'ammo_out' => sprintf('Stok amunisi senpi ini hanya tersedia %d butir.', $firearm->ammo_stock),
                ]);
            }

            $piketLog = LogFirearmPiketLog::query()->create([
                'room_id' => $room->id,
                'log_firearm_id' => $firearm->id,
                'handled_by' => $user->id,
                'borrower_name' => $validated['borrower_name'],
                'borrower_nrp' => $validated['borrower_nrp'],
                'borrower_rank' => $validated['borrower_rank'],
                'duty_post' => $validated['duty_post'],
                'ammo_out' => $ammoOut,
                'checked_out_at' => now(),
                'notes' => $validated['notes'] ?? null,
            ]);

            $firearm->update([
                'status' => 'dipakai_piket',
                'ammo_stock' => $firearm->ammo_stock - $ammoOut,
            ]);

            $this->inventory->syncFirearmToWeaponItem(
                firearm: $firearm->fresh() ?? $firearm,
                actorId: $user->id,
                holderName: $validated['borrower_name'],
                holderRank: $validated['borrower_rank'],
                holderNrp: $validated['borrower_nrp'],
                deploymentStatus: 'PIKET: '.$validated['duty_post'],
                note: sprintf('Pengambilan senpi piket (%s)', $validated['duty_post']),
            );

            AuditLogger::log(
                action: 'checkout_firearm',
                tableName: 'log_firearm_piket_logs',
                recordId: $piketLog->id,
                description: sprintf('Penyerahan senpi piket %s kepada %s (%s)', $firearm->serial_number, $piketLog->borrower_name, $piketLog->duty_post),
                roomId: $room->id,
            );
        });

        $redirect = redirect()
            ->route('rooms.logistik.piket.index')
            ->with('status', 'Senpi piket tercatat keluar dan status gudang diperbarui otomatis menjadi dipakai_piket.');

        if (in_array($simsa['status'], ['missing', 'expiring_soon'], true)) {
            $redirect->with('simsa_warning', $simsa['message']);
        }

        return $redirect;
    }

    public function returnFirearm(Request $request, LogFirearmPiketLog $piketLog): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'logistik');
        $this->assertRoomOwnership($room, $piketLog);

        $validated = $request->validate([
            'ammo_returned' => ['required', 'integer', 'min:0', 'max:500'],
            'return_condition' => ['required', 'in:baik,rusak_ringan,rusak_berat'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        /** @var User $user */
        $user = $request->user();

        DB::transaction(function () use ($room, $piketLog, $validated, $user): void {
            /** @var LogFirearmPiketLog $lockedLog */
            $lockedLog = LogFirearmPiketLog::query()->lockForUpdate()->findOrFail($piketLog->id);

            if ($lockedLog->returned_at !== null) {
                throw ValidationException::withMessages([
                    'ammo_returned' => 'Senpi pada log piket ini sudah dikembalikan sebelumnya.',
                ]);
            }

            $ammoReturned = (int) $validated['ammo_returned'];
            if ($ammoReturned > $lockedLog->ammo_out) {
                throw ValidationException::withMessages([
                    'ammo_returned' => sprintf('Jumlah amunisi kembali (%d btr) tidak boleh melebihi jumlah keluar (%d btr).', $ammoReturned, $lockedLog->ammo_out),
                ]);
            }

            $diff = $lockedLog->ammo_out - $ammoReturned;
            $returnNotes = trim((string) ($validated['notes'] ?? ''));
            if ($diff > 0 && $returnNotes === '') {
                throw ValidationException::withMessages([
                    'notes' => sprintf('Wajib mengisi keterangan pemakaian/selisih amunisi karena berkurang %d butir.', $diff),
                ]);
            }

            /** @var LogFirearm $firearm */
            $firearm = LogFirearm::query()->lockForUpdate()->findOrFail($lockedLog->log_firearm_id);
            $this->assertRoomOwnership($room, $firearm);

            $lockedLog->update([
                'ammo_returned' => $ammoReturned,
                'returned_at' => now(),
                'return_condition' => $validated['return_condition'],
                'notes' => $returnNotes !== '' ? $returnNotes : $lockedLog->notes,
            ]);

            $firearm->update([
                'status' => 'di_gudang',
                'condition' => $validated['return_condition'],
                'ammo_stock' => $firearm->ammo_stock + $ammoReturned,
            ]);

            $this->inventory->syncFirearmToWeaponItem(
                firearm: $firearm->fresh() ?? $firearm,
                actorId: $user->id,
                deploymentStatus: 'GUDANG',
                note: sprintf('Pengembalian senpi piket ke gudang (kondisi: %s)', $validated['return_condition']),
                clearHolder: true,
            );

            $auditDesc = sprintf('Pengembalian senpi piket %s ke gudang oleh %s', $firearm->serial_number, $lockedLog->borrower_name);
            if ($diff > 0) {
                $auditDesc .= sprintf(' [Selisih amunisi -%d btr: %s]', $diff, $returnNotes);
            }

            AuditLogger::log(
                action: 'return_firearm',
                tableName: 'log_firearm_piket_logs',
                recordId: $lockedLog->id,
                description: $auditDesc,
                roomId: $room->id,
            );
        });

        return redirect()
            ->route('rooms.logistik.piket.index')
            ->with('status', 'Senpi piket telah diterima kembali dan status berubah menjadi di_gudang.');
    }

    public function destroy(Request $request, LogFirearmPiketLog $piketLog): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'logistik');
        $this->assertRoomOwnership($room, $piketLog);

        abort_if($piketLog->returned_at === null, 422, 'Log senpi yang masih aktif dipakai piket harus dikembalikan terlebih dahulu.');

        AuditLogger::log(
            action: 'delete',
            tableName: 'log_firearm_piket_logs',
            recordId: $piketLog->id,
            description: sprintf('Mengarsipkan riwayat piket senpi oleh %s', $piketLog->borrower_name),
            roomId: $room->id,
        );

        $piketLog->delete();

        return redirect()
            ->route('rooms.logistik.piket.index')
            ->with('status', 'Riwayat log senpi piket berhasil diarsipkan.');
    }
}
