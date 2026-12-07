<?php

declare(strict_types=1);

namespace App\Http\Controllers\Rooms\Yanma;

use App\Http\Controllers\Concerns\ResolvesCurrentRoom;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\YanmaVehicle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VehicleController extends Controller
{
    use ResolvesCurrentRoom;

    public function index(Request $request): View
    {
        $room = $this->resolveRoom($request, 'yanma');

        $vehicles = YanmaVehicle::query()
            ->where('room_id', $room->id)
            ->orderBy('vehicle_plate')
            ->paginate(12);

        return view('rooms.yanma.vehicles', [
            'room' => $room,
            'vehicles' => $vehicles,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'yanma');

        $validated = $request->validate([
            'vehicle_plate' => ['required', 'string', 'max:40'],
            'vehicle_name' => ['required', 'string', 'max:120'],
            'vehicle_type' => ['required', 'in:Roda 2,Roda 4,Bus/Truk Angkutan'],
            'service_purpose' => ['required', 'in:Angkutan Personel,Angkutan Pejabat,Operasional Yanma'],
            'driver_name' => ['nullable', 'string', 'max:120'],
            'condition_status' => ['required', 'in:siap,servis_berkala,perbaikan'],
            'last_maintenance_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        /** @var User $user */
        $user = $request->user();

        YanmaVehicle::query()->create([
            'room_id' => $room->id,
            'created_by' => $user->id,
            ...$validated,
        ]);

        return redirect()
            ->route('rooms.yanma.vehicles.index')
            ->with('status', 'Data kendaraan dinas & angkutan berhasil disimpan.');
    }

    public function updateStatus(Request $request, YanmaVehicle $vehicle): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'yanma');
        $this->assertRoomOwnership($room, $vehicle);

        $validated = $request->validate([
            'condition_status' => ['required', 'in:siap,servis_berkala,perbaikan'],
        ]);

        $vehicle->update([
            'condition_status' => $validated['condition_status'],
            'last_maintenance_date' => $validated['condition_status'] === 'siap' ? now()->toDateString() : $vehicle->last_maintenance_date,
        ]);

        return redirect()
            ->route('rooms.yanma.vehicles.index')
            ->with('status', 'Status kesiapan kendaraan dinas diperbarui.');
    }

    public function destroy(Request $request, YanmaVehicle $vehicle): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'yanma');
        $this->assertRoomOwnership($room, $vehicle);

        $vehicle->delete();

        return redirect()
            ->route('rooms.yanma.vehicles.index')
            ->with('status', 'Data kendaraan dinas berhasil dihapus.');
    }
}
