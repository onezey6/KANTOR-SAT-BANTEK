<?php

declare(strict_types=1);

namespace App\Http\Controllers\Rooms\Logistik;

use App\Enums\Logistik\LocationType;
use App\Http\Controllers\Concerns\ResolvesCurrentRoom;
use App\Http\Controllers\Controller;
use App\Models\Logistik\LogLocation;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LocationController extends Controller
{
    use ResolvesCurrentRoom;

    public function index(Request $request): View
    {
        $room = $this->resolveRoom($request, 'logistik');

        $locations = LogLocation::query()
            ->with('pic:id,name,rank_name')
            ->withCount('items')
            ->where('room_id', $room->id)
            ->orderBy('code')
            ->paginate(15);

        $users = User::query()
            ->commandUsers()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'rank_name', 'username']);

        return view('rooms.logistik.locations.index', [
            'room' => $room,
            'locations' => $locations,
            'users' => $users,
            'types' => LocationType::options(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'logistik');

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', Rule::unique('log_locations', 'code')->where('room_id', $room->id)],
            'name' => ['required', 'string', 'max:120'],
            'type' => ['required', Rule::enum(LocationType::class)],
            'pic_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'is_restricted' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        LogLocation::query()->create([
            'room_id' => $room->id,
            'code' => strtoupper(trim($validated['code'])),
            'name' => $validated['name'],
            'type' => $validated['type'],
            'pic_user_id' => $validated['pic_user_id'] ?? null,
            'is_restricted' => $request->boolean('is_restricted'),
            'notes' => $validated['notes'] ?? null,
        ]);

        return redirect()
            ->route('rooms.logistik.locations.index')
            ->with('status', 'Lokasi penyimpanan logistik berhasil ditambahkan.');
    }

    public function update(Request $request, LogLocation $location): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'logistik');
        $this->assertRoomOwnership($room, $location);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', Rule::unique('log_locations', 'code')->where('room_id', $room->id)->ignore($location->id)],
            'name' => ['required', 'string', 'max:120'],
            'type' => ['required', Rule::enum(LocationType::class)],
            'pic_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'is_restricted' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $location->update([
            'code' => strtoupper(trim($validated['code'])),
            'name' => $validated['name'],
            'type' => $validated['type'],
            'pic_user_id' => $validated['pic_user_id'] ?? null,
            'is_restricted' => $request->boolean('is_restricted'),
            'notes' => $validated['notes'] ?? null,
        ]);

        return redirect()
            ->route('rooms.logistik.locations.index')
            ->with('status', 'Data lokasi logistik berhasil diperbarui.');
    }

    public function destroy(Request $request, LogLocation $location): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'logistik');
        $this->assertRoomOwnership($room, $location);

        if ($location->items()->exists()) {
            return redirect()
                ->route('rooms.logistik.locations.index')
                ->withErrors(['location' => 'Lokasi masih memiliki barang inventaris yang terdaftar.']);
        }

        $location->delete();

        return redirect()
            ->route('rooms.logistik.locations.index')
            ->with('status', 'Lokasi penyimpanan logistik berhasil dihapus.');
    }
}
