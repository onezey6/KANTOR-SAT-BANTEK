<?php

declare(strict_types=1);

namespace App\Http\Controllers\Rooms\Provost;

use App\Http\Controllers\Concerns\ResolvesCurrentRoom;
use App\Http\Controllers\Controller;
use App\Models\ProvostDisciplineNote;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DisciplineNoteController extends Controller
{
    use ResolvesCurrentRoom;

    public function index(Request $request): View
    {
        $room = $this->resolveRoom($request, 'provost');

        $notes = ProvostDisciplineNote::query()
            ->with('creator:id,name')
            ->where('room_id', $room->id)
            ->orderByDesc('note_date')
            ->paginate(12);

        return view('rooms.provost.discipline', [
            'room' => $room,
            'notes' => $notes,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'provost');

        $validated = $request->validate([
            'note_date' => ['required', 'date'],
            'member_name' => ['required', 'string', 'max:120'],
            'member_nrp' => ['required', 'string', 'max:40'],
            'rank' => ['required', 'string', 'max:60'],
            'category' => ['required', 'in:Pengawasan Apel,Kerapihan Sikap Tampang,Pengingat Disiplin,Konseling Preventif'],
            'summary' => ['required', 'string', 'max:2000'],
            'follow_up_status' => ['required', 'in:terpantau_baik,pembinaan_lanjut'],
        ]);

        /** @var User $user */
        $user = $request->user();

        ProvostDisciplineNote::query()->create([
            'room_id' => $room->id,
            'created_by' => $user->id,
            ...$validated,
        ]);

        return redirect()
            ->route('rooms.provost.discipline.index')
            ->with('status', 'Catatan pembinaan dan pengingat disiplin anggota berhasil disimpan.');
    }

    public function destroy(Request $request, ProvostDisciplineNote $disciplineNote): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'provost');
        $this->assertRoomOwnership($room, $disciplineNote);

        $disciplineNote->delete();

        return redirect()
            ->route('rooms.provost.discipline.index')
            ->with('status', 'Catatan pembinaan disiplin berhasil dihapus.');
    }
}
