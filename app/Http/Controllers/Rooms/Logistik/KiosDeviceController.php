<?php

declare(strict_types=1);

namespace App\Http\Controllers\Rooms\Logistik;

use App\Enums\Logistik\ScanDirection;
use App\Http\Controllers\Concerns\ResolvesCurrentRoom;
use App\Http\Controllers\Controller;
use App\Models\Logistik\LogKiosDevice;
use App\Models\Logistik\LogLocation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class KiosDeviceController extends Controller
{
    use ResolvesCurrentRoom;

    public function index(Request $request): View
    {
        $room = $this->resolveRoom($request, 'logistik');

        $devices = LogKiosDevice::query()
            ->with('location')
            ->where('room_id', $room->id)
            ->orderBy('direction')
            ->orderBy('name')
            ->get();

        $locations = LogLocation::query()
            ->where('room_id', $room->id)
            ->orderBy('name')
            ->get();

        return view('rooms.logistik.kios-devices.index', [
            'room' => $room,
            'devices' => $devices,
            'locations' => $locations,
            'directions' => ScanDirection::cases(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'logistik');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'direction' => ['required', Rule::enum(ScanDirection::class)],
            'location_id' => ['nullable', 'integer', Rule::exists('log_locations', 'id')->where('room_id', $room->id)],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        LogKiosDevice::query()->create([
            'room_id' => $room->id,
            'name' => $validated['name'],
            'direction' => $validated['direction'],
            'token' => Str::random(32),
            'location_id' => $validated['location_id'] ?? null,
            'is_active' => true,
            'notes' => $validated['notes'] ?? null,
        ]);

        return redirect()
            ->route('rooms.logistik.kios-devices.index')
            ->with('status', 'Perangkat kios piket baru berhasil didaftarkan.');
    }

    public function camera(Request $request, LogKiosDevice $kiosDevice): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'logistik');
        $this->assertRoomOwnership($room, $kiosDevice);

        $validated = $request->validate([
            'camera_device_id' => ['nullable', 'string', 'max:180'],
            'camera_label' => ['nullable', 'string', 'max:180'],
        ]);

        $kiosDevice->update([
            'camera_device_id' => $validated['camera_device_id'] ?? null,
            'camera_label' => $validated['camera_label'] ?? null,
        ]);

        return back()->with('status', 'Pengaturan kamera perangkat kios diperbarui.');
    }

    public function token(Request $request, LogKiosDevice $kiosDevice): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'logistik');
        $this->assertRoomOwnership($room, $kiosDevice);

        $kiosDevice->update(['token' => Str::random(32)]);

        return redirect()
            ->route('rooms.logistik.kios-devices.index')
            ->with('status', 'Token unik perangkat kios berhasil diperbarui.');
    }

    public function toggle(Request $request, LogKiosDevice $kiosDevice): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'logistik');
        $this->assertRoomOwnership($room, $kiosDevice);

        $kiosDevice->update(['is_active' => ! $kiosDevice->is_active]);

        return redirect()
            ->route('rooms.logistik.kios-devices.index')
            ->with('status', 'Status aktif perangkat kios diubah.');
    }
}
