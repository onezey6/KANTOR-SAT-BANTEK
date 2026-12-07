<?php

declare(strict_types=1);

namespace App\Http\Controllers\Rooms\Logistik;

use App\Enums\Logistik\FaceResult;
use App\Http\Controllers\Concerns\ResolvesCurrentRoom;
use App\Http\Controllers\Controller;
use App\Models\Logistik\LogGateScan;
use App\Models\Logistik\LogPiketShift;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PiketShiftController extends Controller
{
    use ResolvesCurrentRoom;

    public function index(Request $request): View
    {
        $room = $this->resolveRoom($request, 'logistik');

        $shifts = LogPiketShift::query()
            ->with('operator:id,name,rank_name')
            ->withCount([
                'scans',
                'scans as face_match_count' => fn ($q) => $q->where('face_result', FaceResult::Match->value),
                'scans as face_mismatch_count' => fn ($q) => $q->where('face_result', FaceResult::Mismatch->value),
                'scans as face_override_count' => fn ($q) => $q->where('face_result', FaceResult::Override->value),
            ])
            ->where('room_id', $room->id)
            ->orderByDesc('started_at')
            ->paginate(10);

        $recentScans = LogGateScan::query()
            ->with(['device', 'operator:id,name', 'user:id,name,rank_name', 'item:id,code,name', 'loan:id,code'])
            ->where('room_id', $room->id)
            ->orderByDesc('scanned_at')
            ->limit(25)
            ->get();

        return view('rooms.logistik.piket-shifts.index', [
            'room' => $room,
            'shifts' => $shifts,
            'recentScans' => $recentScans,
        ]);
    }
}
