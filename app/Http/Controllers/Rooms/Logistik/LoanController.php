<?php

declare(strict_types=1);

namespace App\Http\Controllers\Rooms\Logistik;

use App\Enums\Logistik\ItemStatus;
use App\Enums\Logistik\LoanStatus;
use App\Enums\Logistik\LoanType;
use App\Enums\Logistik\LogistikRole;
use App\Http\Controllers\Concerns\ResolvesCurrentRoom;
use App\Http\Controllers\Controller;
use App\Models\Logistik\LogItem;
use App\Models\Logistik\LogLoan;
use App\Models\User;
use App\Services\Logistik\LoanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LoanController extends Controller
{
    use ResolvesCurrentRoom;

    public function __construct(private LoanService $loans) {}

    public function index(Request $request): View
    {
        $room = $this->resolveRoom($request, 'logistik');
        $this->loans->markOverdueLoans($room->id);

        /** @var User $user */
        $user = $request->user();
        $status = $request->string('status')->trim()->toString();

        $query = LogLoan::query()
            ->with(['borrower:id,name,rank_name,badge_code', 'approver:id,name', 'items.item', 'documents'])
            ->where('room_id', $room->id)
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->latest();

        if ($user->effectiveLogistikRole() === LogistikRole::Peminjam && ! $user->isSuperAdmin()) {
            $query->where('borrower_user_id', $user->id);
        }

        return view('rooms.logistik.loans.index', [
            'room' => $room,
            'loans' => $query->paginate(12)->withQueryString(),
            'selectedStatus' => $status,
            'statuses' => LoanStatus::cases(),
        ]);
    }

    public function create(Request $request): View
    {
        $room = $this->resolveRoom($request, 'logistik');

        /** @var User $user */
        $user = $request->user();

        $activeLoanItemIds = DB::table('log_loan_items')
            ->join('log_loans', 'log_loans.id', '=', 'log_loan_items.loan_id')
            ->where('log_loans.room_id', $room->id)
            ->whereNull('log_loans.deleted_at')
            ->whereIn('log_loans.status', [
                LoanStatus::Diajukan->value,
                LoanStatus::Disetujui->value,
                LoanStatus::Dipinjam->value,
                LoanStatus::Terlambat->value,
            ])
            ->pluck('log_loan_items.item_id')
            ->all();

        $availableItems = LogItem::query()
            ->with(['category', 'location'])
            ->where('room_id', $room->id)
            ->where('status', ItemStatus::Tersedia->value)
            ->where(function ($query) use ($activeLoanItemIds): void {
                $query->whereHas('category', fn ($cat) => $cat->where('is_serialized', false))
                    ->orWhereNotIn('id', $activeLoanItemIds !== [] ? $activeLoanItemIds : [0]);
            })
            ->orderBy('code')
            ->get();

        $borrowers = $user->hasLogistikRole(LogistikRole::Admin, LogistikRole::PetugasGudang)
            ? User::query()->commandUsers()->where('is_active', true)->orderBy('name')->get()
            : collect([$user]);

        return view('rooms.logistik.loans.create', [
            'room' => $room,
            'availableItems' => $availableItems,
            'borrowers' => $borrowers,
            'loanTypes' => LoanType::options(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'logistik');

        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'borrower_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'loan_type' => ['required', Rule::enum(LoanType::class)],
            'purpose' => ['required', 'string', 'max:500'],
            'destination' => ['nullable', 'string', 'max:160'],
            'start_date' => ['required', 'date'],
            'due_date' => ['required', 'date', 'after_or_equal:start_date'],
            'item_ids' => ['required', 'array', 'min:1'],
            'item_ids.*' => ['integer'],
            'quantities' => ['nullable', 'array'],
            'accessory_name' => ['nullable', 'array'],
            'accessory_qty' => ['nullable', 'array'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $borrower = $user;
        if (! empty($validated['borrower_user_id']) && $user->hasLogistikRole(LogistikRole::Admin, LogistikRole::PetugasGudang)) {
            $borrower = User::query()->where('is_active', true)->findOrFail((int) $validated['borrower_user_id']);
        }

        $accessories = [];
        foreach ($validated['item_ids'] as $itemId) {
            $accName = trim((string) ($validated['accessory_name'][$itemId] ?? ''));
            if ($accName !== '') {
                $accessories[$itemId] = [[
                    'name' => $accName,
                    'qty_out' => max(1, (int) ($validated['accessory_qty'][$itemId] ?? 1)),
                ]];
            }
        }

        $rows = $this->loans->buildRows(
            roomId: $room->id,
            itemIds: $validated['item_ids'],
            quantities: $validated['quantities'] ?? [],
            accessories: $accessories,
        );

        $loan = $this->loans->create(
            roomId: $room->id,
            requester: $user,
            borrower: $borrower,
            type: LoanType::from($validated['loan_type']),
            purpose: $validated['purpose'],
            destination: $validated['destination'] ?? null,
            startDate: $validated['start_date'],
            dueDate: $validated['due_date'],
            rows: $rows,
            notes: $validated['notes'] ?? null,
        );

        return redirect()
            ->route('rooms.logistik.loans.show', $loan->id)
            ->with('status', "Pengajuan peminjaman {$loan->code} berhasil diajukan.");
    }

    public function show(Request $request, LogLoan $loan): View
    {
        $room = $this->resolveRoom($request, 'logistik');
        $this->assertRoomOwnership($room, $loan);

        /** @var User $user */
        $user = $request->user();
        if ($user->effectiveLogistikRole() === LogistikRole::Peminjam && ! $user->isSuperAdmin()) {
            abort_if((int) $loan->borrower_user_id !== (int) $user->id, 403, 'Anda hanya dapat melihat pengajuan milik sendiri.');
        }

        $loan->load(['borrower', 'approver', 'items.item.category', 'items.accessories', 'documents']);

        return view('rooms.logistik.loans.show', [
            'room' => $room,
            'loan' => $loan,
        ]);
    }

    public function approve(Request $request, LogLoan $loan): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'logistik');
        $this->assertRoomOwnership($room, $loan);

        /** @var User $user */
        $user = $request->user();
        $this->loans->approve($loan, $user);

        return redirect()
            ->route('rooms.logistik.loans.show', $loan->id)
            ->with('status', 'Peminjaman disetujui dan BA Pinjam Pakai otomatis diterbitkan.');
    }

    public function reject(Request $request, LogLoan $loan): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'logistik');
        $this->assertRoomOwnership($room, $loan);

        $validated = $request->validate([
            'rejected_reason' => ['required', 'string', 'max:500'],
        ]);

        /** @var User $user */
        $user = $request->user();
        $this->loans->reject($loan, $user, $validated['rejected_reason']);

        return redirect()
            ->route('rooms.logistik.loans.show', $loan->id)
            ->with('status', 'Pengajuan peminjaman ditolak.');
    }

    public function handover(Request $request, LogLoan $loan): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'logistik');
        $this->assertRoomOwnership($room, $loan);

        /** @var User $user */
        $user = $request->user();
        $this->loans->handover($loan, $user);

        return redirect()
            ->route('rooms.logistik.loans.show', $loan->id)
            ->with('status', 'Barang resmi diserahkan dan status berubah menjadi Dipinjam.');
    }

    public function cancel(Request $request, LogLoan $loan): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'logistik');
        $this->assertRoomOwnership($room, $loan);

        /** @var User $user */
        $user = $request->user();
        if (! $user->hasLogistikRole(LogistikRole::Admin, LogistikRole::PetugasGudang)) {
            abort_if((int) $loan->borrower_user_id !== (int) $user->id, 403);
        }

        $this->loans->cancel($loan);

        return redirect()
            ->route('rooms.logistik.loans.show', $loan->id)
            ->with('status', 'Pengajuan peminjaman dibatalkan.');
    }
}
