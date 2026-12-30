<?php

declare(strict_types=1);

namespace App\Http\Controllers\Rooms\Ops;

use App\Http\Controllers\Concerns\ResolvesCurrentRoom;
use App\Http\Controllers\Controller;
use App\Models\OpsMediaDocumentation;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\RoomStorageQuotaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MediaDocumentationController extends Controller
{
    use ResolvesCurrentRoom;

    public function __construct(private RoomStorageQuotaService $quota) {}

    public const MEDIA_TYPES = [
        'Foto Kegiatan',
        'Video Kegiatan',
        'Paket Dokumentasi PDF',
        'Presentasi PowerPoint',
    ];

    public function index(Request $request): View
    {
        $room = $this->resolveRoom($request, 'ops');
        $mediaType = $request->string('media_type')->trim()->toString();
        $activityDate = $request->string('activity_date')->trim()->toString();

        $items = OpsMediaDocumentation::query()
            ->with('creator:id,name')
            ->where('room_id', $room->id)
            ->when($mediaType !== '', fn ($query) => $query->where('media_type', $mediaType))
            ->when($activityDate !== '', fn ($query) => $query->whereDate('activity_date', $activityDate))
            ->orderByDesc('activity_date')
            ->latest()
            ->get();

        $groupedByDate = $items->groupBy(fn (OpsMediaDocumentation $doc): string => $doc->activity_date->format('Y-m-d'));

        return view('rooms.ops.media', [
            'room' => $room,
            'groupedByDate' => $groupedByDate,
            'totalCount' => $items->count(),
            'sentCount' => $items->where('dispatch_status', 'terkirim_pimpinan')->count(),
            'mediaTypes' => self::MEDIA_TYPES,
            'selectedMediaType' => $mediaType,
            'selectedDate' => $activityDate,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'ops');

        $validated = $request->validate([
            'activity_date' => ['required', 'date'],
            'media_type' => ['required', 'in:'.implode(',', self::MEDIA_TYPES)],
            'title' => ['required', 'string', 'max:200'],
            'location' => ['nullable', 'string', 'max:150'],
            'dispatch_status' => ['required', 'in:belum_dikirim,terkirim_pimpinan'],
            'leader_recipient' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,mp4,mov,avi,webm,pdf,ppt,pptx', 'max:51200'],
        ]);

        $uploadedFile = $request->file('file');
        $this->quota->ensureCanStore($room, (int) $uploadedFile->getSize());
        $storedPath = $uploadedFile->store("rooms/ops/media/{$validated['activity_date']}", 'local');
        $this->quota->forget($room);

        /** @var User $user */
        $user = $request->user();
        $isSent = $validated['dispatch_status'] === 'terkirim_pimpinan';

        OpsMediaDocumentation::query()->create([
            'room_id' => $room->id,
            'created_by' => $user->id,
            'activity_date' => $validated['activity_date'],
            'media_type' => $validated['media_type'],
            'title' => $validated['title'],
            'location' => $validated['location'] ?? null,
            'file_path' => $storedPath,
            'original_name' => $uploadedFile->getClientOriginalName(),
            'file_type' => strtolower($uploadedFile->getClientOriginalExtension() ?: $uploadedFile->extension() ?: 'bin'),
            'file_size' => (int) $uploadedFile->getSize(),
            'dispatch_status' => $validated['dispatch_status'],
            'leader_recipient' => $validated['leader_recipient'] ?? ($isSent ? 'Pimpinan Satuan' : null),
            'sent_to_leader_at' => $isSent ? now() : null,
            'notes' => $validated['notes'] ?? null,
        ]);

        return redirect()
            ->route('rooms.ops.media.index')
            ->with('status', 'Dokumentasi kegiatan (foto/video/PDF/PPT) tersusun berdasarkan tanggal dan tersimpan privat.');
    }

    public function sendToLeader(Request $request, OpsMediaDocumentation $media): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'ops');
        $this->assertRoomOwnership($room, $media);

        $validated = $request->validate([
            'leader_recipient' => ['nullable', 'string', 'max:120'],
        ]);

        $recipient = trim((string) ($validated['leader_recipient'] ?? 'Pimpinan Satuan'));
        if ($recipient === '') {
            $recipient = 'Pimpinan Satuan';
        }

        $media->update([
            'dispatch_status' => 'terkirim_pimpinan',
            'leader_recipient' => $recipient,
            'sent_to_leader_at' => now(),
        ]);

        AuditLogger::log(
            action: 'dispatch_leader',
            tableName: 'ops_media_documentations',
            recordId: $media->id,
            description: sprintf('Mengirim dokumentasi "%s" (%s) kepada %s', $media->title, $media->media_type, $recipient),
            roomId: $room->id,
        );

        return redirect()
            ->route('rooms.ops.media.index')
            ->with('status', sprintf('Dokumentasi "%s" ditandai terkirim kepada %s.', $media->title, $recipient));
    }

    public function download(Request $request, OpsMediaDocumentation $media): StreamedResponse
    {
        $room = $this->resolveRoom($request, 'ops');
        $this->assertRoomOwnership($room, $media);

        abort_unless(
            Storage::disk('local')->exists($media->file_path),
            404,
            'Berkas dokumentasi media tidak ditemukan.'
        );

        AuditLogger::log(
            action: 'download',
            tableName: 'ops_media_documentations',
            recordId: $media->id,
            description: sprintf('Mengunduh dokumentasi %s: %s', $media->media_type, $media->title),
            roomId: $room->id,
        );

        return Storage::disk('local')->download($media->file_path, $media->original_name);
    }

    public function preview(Request $request, OpsMediaDocumentation $media): StreamedResponse
    {
        $room = $this->resolveRoom($request, 'ops');
        $this->assertRoomOwnership($room, $media);

        abort_unless(
            Storage::disk('local')->exists($media->file_path),
            404,
            'Berkas preview media tidak ditemukan.'
        );

        return Storage::disk('local')->response($media->file_path);
    }

    public function destroy(Request $request, OpsMediaDocumentation $media): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'ops');
        $this->assertRoomOwnership($room, $media);

        if (Storage::disk('local')->exists($media->file_path)) {
            Storage::disk('local')->delete($media->file_path);
        }

        $media->delete();
        $this->quota->forget($room);

        return redirect()
            ->route('rooms.ops.media.index')
            ->with('status', 'Item dokumentasi kegiatan berhasil dihapus.');
    }
}
