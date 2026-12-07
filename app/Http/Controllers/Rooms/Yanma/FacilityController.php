<?php

declare(strict_types=1);

namespace App\Http\Controllers\Rooms\Yanma;

use App\Http\Controllers\Concerns\ResolvesCurrentRoom;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\YanmaFacility;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FacilityController extends Controller
{
    use ResolvesCurrentRoom;

    public function index(Request $request): View
    {
        $room = $this->resolveRoom($request, 'yanma');

        $facilities = YanmaFacility::query()
            ->where('room_id', $room->id)
            ->latest()
            ->paginate(12);

        return view('rooms.yanma.facilities', [
            'room' => $room,
            'facilities' => $facilities,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'yanma');

        $validated = $request->validate([
            'category' => ['required', 'in:Pemeliharaan Gedung,Halaman & Lingkungan,Sarpras Markas,Pemondokan / Mess Dinas'],
            'facility_name' => ['required', 'string', 'max:160'],
            'location_block' => ['nullable', 'string', 'max:120'],
            'occupant_or_pic' => ['nullable', 'string', 'max:120'],
            'status' => ['required', 'in:baik,dalam_pemeliharaan,butuh_renovasi'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        /** @var User $user */
        $user = $request->user();

        YanmaFacility::query()->create([
            'room_id' => $room->id,
            'created_by' => $user->id,
            ...$validated,
        ]);

        return redirect()
            ->route('rooms.yanma.facilities.index')
            ->with('status', 'Data gedung / sarpras / pemondokan dinas berhasil disimpan.');
    }

    public function destroy(Request $request, YanmaFacility $facility): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'yanma');
        $this->assertRoomOwnership($room, $facility);

        $facility->delete();

        return redirect()
            ->route('rooms.yanma.facilities.index')
            ->with('status', 'Data gedung / pemondokan dinas berhasil dihapus.');
    }
}
