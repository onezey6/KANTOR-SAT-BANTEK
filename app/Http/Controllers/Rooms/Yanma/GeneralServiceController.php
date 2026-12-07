<?php

declare(strict_types=1);

namespace App\Http\Controllers\Rooms\Yanma;

use App\Http\Controllers\Concerns\ResolvesCurrentRoom;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\YanmaGeneralService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GeneralServiceController extends Controller
{
    use ResolvesCurrentRoom;

    public function index(Request $request): View
    {
        $room = $this->resolveRoom($request, 'yanma');

        $services = YanmaGeneralService::query()
            ->where('room_id', $room->id)
            ->orderByDesc('request_date')
            ->paginate(12);

        return view('rooms.yanma.services', [
            'room' => $room,
            'services' => $services,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'yanma');

        $validated = $request->validate([
            'request_date' => ['required', 'date'],
            'category' => ['required', 'in:Kebutuhan Umum Markas,Dukungan Logistik Internal,Administrasi Internal Yanma'],
            'title' => ['required', 'string', 'max:200'],
            'requester_unit' => ['required', 'string', 'max:120'],
            'status' => ['required', 'in:diproses,selesai'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        /** @var User $user */
        $user = $request->user();

        YanmaGeneralService::query()->create([
            'room_id' => $room->id,
            'created_by' => $user->id,
            ...$validated,
        ]);

        return redirect()
            ->route('rooms.yanma.services.index')
            ->with('status', 'Permohonan pelayanan umum & internal Yanma berhasil disimpan.');
    }

    public function updateStatus(Request $request, YanmaGeneralService $service): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'yanma');
        $this->assertRoomOwnership($room, $service);

        $validated = $request->validate([
            'status' => ['required', 'in:diproses,selesai'],
        ]);

        $service->update(['status' => $validated['status']]);

        return redirect()
            ->route('rooms.yanma.services.index')
            ->with('status', 'Status pelayanan umum Yanma diperbarui.');
    }

    public function destroy(Request $request, YanmaGeneralService $service): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'yanma');
        $this->assertRoomOwnership($room, $service);

        $service->delete();

        return redirect()
            ->route('rooms.yanma.services.index')
            ->with('status', 'Data pelayanan umum Yanma berhasil dihapus.');
    }
}
