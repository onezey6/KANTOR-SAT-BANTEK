<?php

declare(strict_types=1);

namespace App\Http\Controllers\Rooms\Pid;

use App\Http\Controllers\Concerns\ResolvesCurrentRoom;
use App\Http\Controllers\Controller;
use App\Models\Pid\PidContent;
use App\Services\AuditLogger;
use App\Services\RoomStorageQuotaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PidController extends Controller
{
    use ResolvesCurrentRoom;

    public function __construct(private RoomStorageQuotaService $quota) {}

    /**
     * Standard activity presets for PID documentation filtering.
     *
     * @return list<string>
     */
    private function activityPresets(): array
    {
        return [
            'Apel & Upacara',
            'Latihan & Pembinaan',
            'Operasi & Pengamanan',
            'Rapat & Kunjungan',
            'Bakti Sosial & Humas',
            'Rilis & Publikasi',
            'Lainnya',
        ];
    }

    public function index(Request $request): View
    {
        $room = $this->resolveRoom($request, 'pid');
        $search = $request->string('q')->trim()->toString();
        $category = $request->string('category')->trim()->toString();
        $activityType = $request->string('activity_type')->trim()->toString();
        $mediaType = $request->string('media_type')->trim()->toString();
        $status = $request->string('status')->trim()->toString();

        $contents = PidContent::query()
            ->with('user:id,name')
            ->where('room_id', $room->id)
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($sub) use ($search): void {
                    $sub->where('title', 'like', "%{$search}%")
                        ->orWhere('activity_type', 'like', "%{$search}%")
                        ->orWhere('location', 'like', "%{$search}%")
                        ->orWhere('pic_name', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->when($category !== '', fn ($q) => $q->where('category', $category))
            ->when($activityType !== '', fn ($q) => $q->where('activity_type', $activityType))
            ->when($mediaType !== '', fn ($q) => $q->where('media_type', $mediaType))
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->latest('event_date')
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $mediaCounts = PidContent::query()
            ->where('room_id', $room->id)
            ->selectRaw('media_type, COUNT(*) as total')
            ->groupBy('media_type')
            ->pluck('total', 'media_type');

        $existingActivities = PidContent::query()
            ->where('room_id', $room->id)
            ->whereNotNull('activity_type')
            ->where('activity_type', '!=', '')
            ->distinct()
            ->pluck('activity_type')
            ->all();

        $activityOptions = collect($this->activityPresets())
            ->merge($existingActivities)
            ->unique()
            ->values();

        return view('rooms.pid.index', [
            'room' => $room,
            'contents' => $contents,
            'activityOptions' => $activityOptions,
            'search' => $search,
            'selectedCategory' => $category,
            'selectedActivityType' => $activityType,
            'selectedMediaType' => $mediaType,
            'selectedStatus' => $status,
            'summary' => [
                'total' => (int) $mediaCounts->sum(),
                'foto' => (int) $mediaCounts->get('foto', 0),
                'video' => (int) $mediaCounts->get('video', 0),
                'dokumen' => (int) ($mediaCounts->get('dokumen', 0) + $mediaCounts->get('lainnya', 0)),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $room = $this->resolveRoom($request, 'pid');

        $validated = $request->validate([
            'category' => ['required', 'in:dokumentasi,rilis_media,informasi_publik,permohonan_info,umum'],
            'activity_type' => ['required', 'string', 'max:100'],
            'custom_activity' => ['nullable', 'string', 'max:100'],
            'title' => ['required', 'string', 'max:200'],
            'event_date' => ['nullable', 'date'],
            'location' => ['nullable', 'string', 'max:160'],
            'pic_name' => ['nullable', 'string', 'max:120'],
            'media_type' => ['nullable', 'in:auto,foto,video,dokumen,lainnya'],
            'status' => ['required', 'in:draft,terverifikasi,publik,arsip'],
            'file' => ['nullable', 'file', 'max:204800', 'mimes:jpg,jpeg,png,webp,gif,mp4,mov,webm,avi,mkv,mp3,wav,pdf,doc,docx,xls,xlsx,ppt,pptx'],
            'files' => ['nullable', 'array', 'max:50'],
            'files.*' => ['file', 'max:204800', 'mimes:jpg,jpeg,png,webp,gif,mp4,mov,webm,avi,mkv,mp3,wav,pdf,doc,docx,xls,xlsx,ppt,pptx'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        $activityLabel = $validated['activity_type'] === 'Lainnya' && ! empty($validated['custom_activity'])
            ? trim($validated['custom_activity'])
            : trim($validated['activity_type']);

        $uploadedFiles = [];
        if ($request->hasFile('files')) {
            $uploadedFiles = $request->file('files');
        } elseif ($request->hasFile('file')) {
            $uploadedFiles = [$request->file('file')];
        }

        $requestedMediaType = $validated['media_type'] ?? 'auto';

        if (count($uploadedFiles) > 0) {
            $totalIncomingBytes = 0;
            foreach ($uploadedFiles as $f) {
                $totalIncomingBytes += (int) $f->getSize();
            }
            $this->quota->ensureCanStore($room, $totalIncomingBytes, $request->hasFile('files') ? 'files' : 'file');
        }

        if (count($uploadedFiles) === 0) {
            PidContent::query()->create([
                'room_id' => $room->id,
                'user_id' => $request->user()?->id,
                'category' => $validated['category'],
                'activity_type' => $activityLabel,
                'title' => trim($validated['title']),
                'event_date' => $validated['event_date'] ?? now()->toDateString(),
                'location' => $validated['location'] ?? null,
                'pic_name' => $validated['pic_name'] ?? $request->user()?->name,
                'media_type' => $requestedMediaType === 'auto' ? 'dokumen' : $requestedMediaType,
                'status' => $validated['status'],
                'description' => $validated['description'] ?? null,
            ]);

            if ($request->expectsJson()) {
                return response()->json(['ok' => true, 'saved' => 1]);
            }

            return back()->with('status', 'Data kegiatan PID berhasil disimpan.');
        }

        $savedCount = 0;
        $batchOffset = max(0, $request->integer('batch_offset'));
        $totalCount = max(count($uploadedFiles), $request->integer('total_count'));
        foreach ($uploadedFiles as $idx => $file) {
            $mime = (string) $file->getClientMimeType();
            $detectedType = $requestedMediaType !== 'auto'
                ? $requestedMediaType
                : (str_starts_with($mime, 'image/')
                    ? 'foto'
                    : (str_starts_with($mime, 'video/')
                        ? 'video'
                        : (str_starts_with($mime, 'audio/') ? 'lainnya' : 'dokumen')));

            $filePath = Storage::disk('local')->putFile('rooms/pid/contents', $file);
            $this->quota->forget($room);
            $seqNumber = $batchOffset + $idx + 1;
            $titleSuffix = $totalCount > 1 ? ' (#'.$seqNumber.')' : '';

            PidContent::query()->create([
                'room_id' => $room->id,
                'user_id' => $request->user()?->id,
                'category' => $validated['category'],
                'activity_type' => $activityLabel,
                'title' => trim($validated['title']).$titleSuffix,
                'event_date' => $validated['event_date'] ?? now()->toDateString(),
                'location' => $validated['location'] ?? null,
                'pic_name' => $validated['pic_name'] ?? $request->user()?->name,
                'media_type' => $detectedType,
                'status' => $validated['status'],
                'file_path' => $filePath,
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $mime,
                'file_size' => $file->getSize(),
                'description' => $validated['description'] ?? null,
            ]);
            $savedCount++;
        }

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'saved' => $savedCount]);
        }

        return back()->with('status', "{$savedCount} file dokumentasi/media PID berhasil diunggah.");
    }

    public function updateStatus(Request $request, PidContent $content): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'pid');
        $this->assertRoomOwnership($room, $content);

        $validated = $request->validate([
            'status' => ['required', 'in:draft,terverifikasi,publik,arsip'],
        ]);

        $content->update(['status' => $validated['status']]);

        return back()->with('status', "Status konten \"{$content->title}\" diperbarui.");
    }

    public function preview(Request $request, PidContent $content): StreamedResponse
    {
        $room = $this->resolveRoom($request, 'pid');
        $this->assertRoomOwnership($room, $content);

        abort_if($content->file_path === null || ! Storage::disk('local')->exists($content->file_path), 404, 'Berkas tidak ditemukan.');

        return Storage::disk('local')->response($content->file_path, $content->original_name ?? basename($content->file_path));
    }

    public function download(Request $request, PidContent $content): StreamedResponse
    {
        $room = $this->resolveRoom($request, 'pid');
        $this->assertRoomOwnership($room, $content);

        abort_if($content->file_path === null || ! Storage::disk('local')->exists($content->file_path), 404, 'Berkas tidak ditemukan.');

        AuditLogger::log(
            action: 'download',
            tableName: 'pid_contents',
            recordId: $content->id,
            description: sprintf('Mengunduh berkas PID: %s (%s)', $content->title, $content->original_name),
            roomId: $room->id,
        );

        return Storage::disk('local')->download($content->file_path, $content->original_name ?? basename($content->file_path));
    }

    public function destroy(Request $request, PidContent $content): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'pid');
        $this->assertRoomOwnership($room, $content);

        if ($content->file_path !== null && Storage::disk('local')->exists($content->file_path)) {
            Storage::disk('local')->delete($content->file_path);
        }

        $title = $content->title;
        $content->delete();
        $this->quota->forget($room);

        return back()->with('status', "Konten PID \"{$title}\" berhasil dihapus.");
    }
}
