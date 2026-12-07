<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Room;
use App\Models\RoomPersonnel;
use App\Services\RoomPersonnelSyncService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RoomPersonnelController extends Controller
{
    public function index(Request $request, Room $room): View
    {
        $search = $request->string('q')->trim()->toString();

        $personnels = RoomPersonnel::query()
            ->where('room_id', $room->id)
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($sub) use ($search): void {
                    $sub->where('nama', 'like', "%{$search}%")
                        ->orWhere('nrp', 'like', "%{$search}%")
                        ->orWhere('pangkat', 'like', "%{$search}%")
                        ->orWhere('jabatan', 'like', "%{$search}%")
                        ->orWhere('penugasan', 'like', "%{$search}%");
                });
            })
            ->orderBy('id')
            ->paginate(25)
            ->withQueryString();

        return view('rooms.personnel.index', [
            'room' => $room,
            'personnels' => $personnels,
            'search' => $search,
        ]);
    }

    public function sync(Room $room, RoomPersonnelSyncService $syncService): RedirectResponse
    {
        $counts = $syncService->syncAll();
        $totalInRoom = RoomPersonnel::query()->where('room_id', $room->id)->count();

        return back()->with('status', "Sinkronisasi selesai! {$room->name} kini memiliki {$totalInRoom} anggota (sinkron dari SDM & Ops).");
    }

    public function store(Request $request, Room $room): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:160'],
            'pangkat' => ['required', 'string', 'max:60'],
            'nrp' => ['required', 'string', 'max:40', Rule::unique('room_personnel', 'nrp')->where('room_id', $room->id)],
            'jabatan' => ['nullable', 'string', 'max:250'],
            'penugasan' => ['nullable', 'string', 'max:200'],
            'tmt_jabatan' => ['nullable', 'date'],
        ]);

        RoomPersonnel::query()->create([
            'room_id' => $room->id,
            'nama' => trim($validated['nama']),
            'pangkat' => strtoupper(trim($validated['pangkat'])),
            'nrp' => trim($validated['nrp']),
            'jabatan' => $validated['jabatan'] ?? null,
            'penugasan' => $validated['penugasan'] ?? null,
            'source_group' => strtoupper($room->code),
            'tmt_jabatan' => $validated['tmt_jabatan'] ?? now('Asia/Jakarta')->toDateString(),
        ]);

        return back()->with('status', "Anggota {$validated['nama']} berhasil ditambahkan ke {$room->name}.");
    }

    public function destroy(Room $room, RoomPersonnel $personnel): RedirectResponse
    {
        abort_unless($personnel->room_id === $room->id, 403);

        $nama = $personnel->nama;
        $personnel->delete();

        return back()->with('status', "Anggota {$nama} berhasil dihapus dari {$room->name}.");
    }
}
