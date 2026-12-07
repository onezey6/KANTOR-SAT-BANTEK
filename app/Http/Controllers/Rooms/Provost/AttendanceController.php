<?php

declare(strict_types=1);

namespace App\Http\Controllers\Rooms\Provost;

use App\Http\Controllers\Concerns\ResolvesCurrentRoom;
use App\Http\Controllers\Controller;
use App\Models\ProvostAttendanceRecord;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    use ResolvesCurrentRoom;

    public function index(Request $request): View
    {
        $room = $this->resolveRoom($request, 'provost');

        $records = ProvostAttendanceRecord::query()
            ->with('creator:id,name')
            ->where('room_id', $room->id)
            ->orderByDesc('year')
            ->orderByDesc('month')
            ->orderBy('member_name')
            ->paginate(15);

        return view('rooms.provost.attendance', [
            'room' => $room,
            'records' => $records,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'provost');

        $validated = $request->validate([
            'year' => ['required', 'integer', 'min:2020', 'max:2035'],
            'month' => ['required', 'integer', 'min:1', 'max:12'],
            'member_name' => ['required', 'string', 'max:120'],
            'member_nrp' => ['required', 'string', 'max:40'],
            'rank' => ['required', 'string', 'max:60'],
            'present_days' => ['required', 'integer', 'min:0', 'max:31'],
            'leave_days' => ['required', 'integer', 'min:0', 'max:31'],
            'sick_days' => ['required', 'integer', 'min:0', 'max:31'],
            'absent_days' => ['required', 'integer', 'min:0', 'max:31'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        /** @var User $user */
        $user = $request->user();

        ProvostAttendanceRecord::query()->create([
            'room_id' => $room->id,
            'created_by' => $user->id,
            ...$validated,
        ]);

        return redirect()
            ->route('rooms.provost.attendance.index')
            ->with('status', 'Rekap absen bulanan personel berhasil dicatat.');
    }

    public function destroy(Request $request, ProvostAttendanceRecord $attendanceRecord): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'provost');
        $this->assertRoomOwnership($room, $attendanceRecord);

        $attendanceRecord->delete();

        return redirect()
            ->route('rooms.provost.attendance.index')
            ->with('status', 'Data rekap absen anggota berhasil dihapus.');
    }
}
