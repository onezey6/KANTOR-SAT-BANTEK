<?php

declare(strict_types=1);

namespace App\Http\Controllers\Rooms\Perencanaan;

use App\Http\Controllers\Concerns\ResolvesCurrentRoom;
use App\Http\Controllers\Controller;
use App\Models\RenBudgetProposal;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BudgetProposalController extends Controller
{
    use ResolvesCurrentRoom;

    public const TYPES = [
        'Usulan Alsus',
        'Usulan SAR',
        'Logistik Lapangan',
        'Latihan & Pembinaan',
        'Belanja ATK',
        'Barang Cetak',
    ];

    public function index(Request $request): View
    {
        $room = $this->resolveRoom($request, 'perencanaan');

        $proposals = RenBudgetProposal::query()
            ->with('creator:id,name')
            ->where('room_id', $room->id)
            ->latest()
            ->paginate(12);

        return view('rooms.perencanaan.proposals', [
            'room' => $room,
            'proposals' => $proposals,
            'types' => self::TYPES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'perencanaan');

        $validated = $request->validate([
            'proposal_type' => ['required', 'in:'.implode(',', self::TYPES)],
            'fiscal_year' => ['required', 'integer', 'min:2020', 'max:2035'],
            'title' => ['required', 'string', 'max:200'],
            'proposed_amount' => ['required', 'integer', 'min:0'],
            'priority' => ['required', 'in:tinggi,sedang,rutin'],
            'status' => ['required', 'in:diajukan,direviu,disetujui'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        /** @var User $user */
        $user = $request->user();

        RenBudgetProposal::query()->create([
            'room_id' => $room->id,
            'created_by' => $user->id,
            'proposal_type' => $validated['proposal_type'],
            'fiscal_year' => (int) $validated['fiscal_year'],
            'title' => $validated['title'],
            'proposed_amount' => (int) $validated['proposed_amount'],
            'priority' => $validated['priority'],
            'status' => $validated['status'],
            'notes' => $validated['notes'] ?? null,
        ]);

        return redirect()
            ->route('rooms.perencanaan.proposals.index')
            ->with('status', 'Usulan anggaran / belanja ATK satuan berhasil dicatat.');
    }

    public function updateStatus(Request $request, RenBudgetProposal $proposal): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'perencanaan');
        $this->assertRoomOwnership($room, $proposal);

        $validated = $request->validate([
            'status' => ['required', 'in:diajukan,direviu,disetujui'],
        ]);

        $proposal->update(['status' => $validated['status']]);

        return redirect()
            ->route('rooms.perencanaan.proposals.index')
            ->with('status', 'Status usulan anggaran diperbarui.');
    }

    public function destroy(Request $request, RenBudgetProposal $proposal): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'perencanaan');
        $this->assertRoomOwnership($room, $proposal);

        $proposal->delete();

        return redirect()
            ->route('rooms.perencanaan.proposals.index')
            ->with('status', 'Usulan anggaran / ATK berhasil dihapus.');
    }
}
