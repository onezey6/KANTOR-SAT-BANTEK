<?php

declare(strict_types=1);

namespace App\Http\Controllers\Rooms\Yanma;

use App\Http\Controllers\Concerns\ResolvesCurrentRoom;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\YanmaProtocolEvent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProtocolEventController extends Controller
{
    use ResolvesCurrentRoom;

    public function index(Request $request): View
    {
        $room = $this->resolveRoom($request, 'yanma');

        $events = YanmaProtocolEvent::query()
            ->where('room_id', $room->id)
            ->orderByDesc('event_date')
            ->paginate(12);

        return view('rooms.yanma.protocols', [
            'room' => $room,
            'events' => $events,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'yanma');

        $validated = $request->validate([
            'service_type' => ['required', 'in:Upacara & Protokoler,Penyiapan Ruang Rapat,Pengawalan Protokoler,Pembinaan Korsik'],
            'event_date' => ['required', 'date'],
            'title' => ['required', 'string', 'max:200'],
            'location' => ['nullable', 'string', 'max:150'],
            'personnel_assigned' => ['required', 'integer', 'min:1', 'max:500'],
            'status' => ['required', 'in:terjadwal,berlangsung,selesai'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        /** @var User $user */
        $user = $request->user();

        YanmaProtocolEvent::query()->create([
            'room_id' => $room->id,
            'created_by' => $user->id,
            ...$validated,
        ]);

        return redirect()
            ->route('rooms.yanma.protocols.index')
            ->with('status', 'Kegiatan protokoler / rapat / Korsik berhasil dicatat.');
    }

    public function destroy(Request $request, YanmaProtocolEvent $protocolEvent): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'yanma');
        $this->assertRoomOwnership($room, $protocolEvent);

        $protocolEvent->delete();

        return redirect()
            ->route('rooms.yanma.protocols.index')
            ->with('status', 'Data kegiatan protokoler / Korsik berhasil dihapus.');
    }
}
