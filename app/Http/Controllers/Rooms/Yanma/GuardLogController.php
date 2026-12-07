<?php

declare(strict_types=1);

namespace App\Http\Controllers\Rooms\Yanma;

use App\Http\Controllers\Concerns\ResolvesCurrentRoom;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\YanmaGuardLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GuardLogController extends Controller
{
    use ResolvesCurrentRoom;

    public function index(Request $request): View
    {
        $room = $this->resolveRoom($request, 'yanma');

        $logs = YanmaGuardLog::query()
            ->where('room_id', $room->id)
            ->orderByDesc('guard_date')
            ->latest()
            ->paginate(12);

        return view('rooms.yanma.guard-logs', [
            'room' => $room,
            'logs' => $logs,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'yanma');

        $validated = $request->validate([
            'guard_date' => ['required', 'date'],
            'shift' => ['required', 'in:Pagi 08.00-20.00,Malam 20.00-08.00,Siaga 24 Jam'],
            'commander_name' => ['required', 'string', 'max:120'],
            'post_area' => ['required', 'string', 'max:150'],
            'personnel_strength' => ['required', 'integer', 'min:1', 'max:200'],
            'security_situation' => ['required', 'in:aman_terkendali,waspada'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        /** @var User $user */
        $user = $request->user();

        YanmaGuardLog::query()->create([
            'room_id' => $room->id,
            'created_by' => $user->id,
            ...$validated,
        ]);

        return redirect()
            ->route('rooms.yanma.guard-logs.index')
            ->with('status', 'Jadwal penjagaan & log pengamanan markas berhasil disimpan.');
    }

    public function destroy(Request $request, YanmaGuardLog $guardLog): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'yanma');
        $this->assertRoomOwnership($room, $guardLog);

        $guardLog->delete();

        return redirect()
            ->route('rooms.yanma.guard-logs.index')
            ->with('status', 'Log penjagaan markas berhasil dihapus.');
    }
}
