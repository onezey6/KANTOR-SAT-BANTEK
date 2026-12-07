<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Room;
use App\Models\RoomActivity;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RoomActivityController extends Controller
{
    public function index(Request $request, Room $room): View
    {
        $status = $request->string('status')->trim()->toString();

        $activities = RoomActivity::query()
            ->with('creator:id,name,username')
            ->where('room_id', $room->id)
            ->when(in_array($status, ['planned', 'ongoing', 'done'], true), fn ($query) => $query->where('status', $status))
            ->orderByDesc('activity_date')
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('rooms.activities.index', [
            'room' => $room,
            'activities' => $activities,
            'selectedStatus' => $status,
        ]);
    }

    public function store(Request $request, Room $room): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'activity_date' => ['required', 'date'],
            'location' => ['nullable', 'string', 'max:180'],
            'status' => ['required', 'in:planned,ongoing,done'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:5120'],
        ]);

        $photoPath = null;
        if ($request->hasFile('photo')) {
            $photoPath = $request->file('photo')->store("rooms/{$room->slug}/activities", 'local');
        }

        /** @var User $user */
        $user = $request->user();

        RoomActivity::query()->create([
            'room_id' => $room->id,
            'created_by' => $user->id,
            'title' => $validated['title'],
            'activity_date' => $validated['activity_date'],
            'location' => $validated['location'] ?? null,
            'status' => $validated['status'],
            'notes' => $validated['notes'] ?? null,
            'photo_path' => $photoPath,
        ]);

        return redirect()
            ->route('rooms.activities.index', $room->slug)
            ->with('status', 'Kegiatan ruangan berhasil dicatat.');
    }

    public function update(Request $request, Room $room, RoomActivity $activity): RedirectResponse
    {
        abort_if(
            (int) $activity->room_id !== (int) $room->id,
            403,
            'Akses Ditolak (Anti-IDOR): Kegiatan ini bukan milik ruangan Anda.'
        );

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'activity_date' => ['required', 'date'],
            'location' => ['nullable', 'string', 'max:180'],
            'status' => ['required', 'in:planned,ongoing,done'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:5120'],
        ]);

        $photoPath = $activity->photo_path;
        if ($request->hasFile('photo')) {
            if ($photoPath !== null && Storage::disk('local')->exists($photoPath)) {
                Storage::disk('local')->delete($photoPath);
            }
            $photoPath = $request->file('photo')->store("rooms/{$room->slug}/activities", 'local');
        }

        $activity->update([
            'title' => $validated['title'],
            'activity_date' => $validated['activity_date'],
            'location' => $validated['location'] ?? null,
            'status' => $validated['status'],
            'notes' => $validated['notes'] ?? null,
            'photo_path' => $photoPath,
        ]);

        return redirect()
            ->route('rooms.activities.index', $room->slug)
            ->with('status', 'Status & detail kegiatan ruangan diperbarui.');
    }

    public function photo(Room $room, RoomActivity $activity): StreamedResponse
    {
        abort_if(
            (int) $activity->room_id !== (int) $room->id,
            403,
            'Akses Ditolak (Anti-IDOR): Dokumentasi foto milik ruangan lain.'
        );

        abort_if(
            $activity->photo_path === null || ! Storage::disk('local')->exists($activity->photo_path),
            404,
            'Foto dokumentasi kegiatan tidak ditemukan.'
        );

        AuditLogger::log(
            action: 'download',
            tableName: 'room_activities',
            recordId: $activity->id,
            description: sprintf('Mengakses foto dokumentasi kegiatan: %s (%s)', $activity->title, $room->code),
            roomId: $room->id,
        );

        return Storage::disk('local')->response($activity->photo_path);
    }

    public function destroy(Room $room, RoomActivity $activity): RedirectResponse
    {
        abort_if(
            (int) $activity->room_id !== (int) $room->id,
            403,
            'Akses Ditolak (Anti-IDOR): Tidak dapat menghapus kegiatan ruangan lain.'
        );

        if ($activity->photo_path !== null && Storage::disk('local')->exists($activity->photo_path)) {
            Storage::disk('local')->delete($activity->photo_path);
        }

        $activity->delete();

        return redirect()
            ->route('rooms.activities.index', $room->slug)
            ->with('status', 'Kegiatan ruangan berhasil dihapus.');
    }
}
