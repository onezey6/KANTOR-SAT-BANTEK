<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\Room;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\RoomStorageQuotaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentController extends Controller
{
    public function __construct(private RoomStorageQuotaService $quota) {}

    public function index(Request $request, Room $room): View
    {
        $category = $request->string('category')->trim()->toString();
        $search = $request->string('q')->trim()->toString();

        $documents = Document::query()
            ->with('uploader:id,name,username')
            ->where('room_id', $room->id)
            ->when($category !== '', fn ($query) => $query->where('category', $category))
            ->when($search !== '', fn ($query) => $query->where('title', 'like', "%{$search}%"))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $categories = Document::query()
            ->where('room_id', $room->id)
            ->select('category')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

        return view('rooms.documents.index', [
            'room' => $room,
            'documents' => $documents,
            'categories' => $categories,
            'selectedCategory' => $category,
            'search' => $search,
        ]);
    }

    public function store(Request $request, Room $room): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'category' => ['required', 'string', 'max:80'],
            'visibility' => ['required', 'in:room_only,public_internal'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'file' => ['required', 'file', 'mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png', 'max:10240'],
        ]);

        $uploadedFile = $request->file('file');
        $this->quota->ensureCanStore($room, (int) $uploadedFile->getSize());
        $storedPath = $uploadedFile->store("rooms/{$room->slug}/documents", 'local');
        $this->quota->forget($room);

        /** @var User $user */
        $user = $request->user();

        Document::query()->create([
            'room_id' => $room->id,
            'uploaded_by' => $user->id,
            'title' => $validated['title'],
            'category' => $validated['category'],
            'file_path' => $storedPath,
            'original_name' => $uploadedFile->getClientOriginalName(),
            'file_type' => strtolower($uploadedFile->getClientOriginalExtension() ?: $uploadedFile->extension() ?: 'bin'),
            'file_size' => (int) $uploadedFile->getSize(),
            'visibility' => $validated['visibility'],
            'notes' => $validated['notes'] ?? null,
        ]);

        return redirect()
            ->route('rooms.documents.index', $room->slug)
            ->with('status', 'Arsip dokumen berhasil diunggah ke penyimpanan privat.');
    }

    public function download(Room $room, Document $document): StreamedResponse
    {
        abort_if(
            (int) $document->room_id !== (int) $room->id,
            403,
            'Akses Ditolak (Anti-IDOR): Dokumen ini milik ruangan lain.'
        );

        abort_unless(
            Storage::disk('local')->exists($document->file_path),
            404,
            'Berkas fisik arsip tidak ditemukan di penyimpanan privat.'
        );

        AuditLogger::log(
            action: 'download',
            tableName: 'documents',
            recordId: $document->id,
            description: sprintf('Mengunduh dokumen arsip: %s (%s)', $document->title, $room->code),
            roomId: $room->id,
        );

        $downloadName = $document->original_name ?: ($document->title.'.'.$document->file_type);

        return Storage::disk('local')->download($document->file_path, $downloadName);
    }

    public function destroy(Room $room, Document $document): RedirectResponse
    {
        abort_if(
            (int) $document->room_id !== (int) $room->id,
            403,
            'Akses Ditolak (Anti-IDOR): Tidak dapat menghapus dokumen ruangan lain.'
        );

        if (Storage::disk('local')->exists($document->file_path)) {
            Storage::disk('local')->delete($document->file_path);
        }

        $document->delete();
        $this->quota->forget($room);

        return redirect()
            ->route('rooms.documents.index', $room->slug)
            ->with('status', 'Arsip dokumen berhasil dihapus dari sistem.');
    }
}
