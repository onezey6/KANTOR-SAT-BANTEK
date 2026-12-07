<?php

declare(strict_types=1);

namespace App\Http\Controllers\Rooms\Ops;

use App\Http\Controllers\Concerns\ResolvesCurrentRoom;
use App\Http\Controllers\Controller;
use App\Models\OpsFileUpload;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FileUploadController extends Controller
{
    use ResolvesCurrentRoom;

    public const CATEGORIES = [
        'Laporan Kegiatan',
        'Dokumen Administrasi',
        'Surat Perintah / Tugas',
        'Dokumentasi Kegiatan',
        'Foto Kegiatan',
        'Data Personel',
        'Laporan Harian/Mingguan/Bulanan',
        'Hasil Pelaksanaan Tugas',
    ];

    public function index(Request $request): View
    {
        $room = $this->resolveRoom($request, 'ops');
        $category = $request->string('file_category')->trim()->toString();
        $date = $request->string('document_date')->trim()->toString();

        $uploads = OpsFileUpload::query()
            ->with('uploader:id,name')
            ->where('room_id', $room->id)
            ->when($category !== '', fn ($query) => $query->where('file_category', $category))
            ->when($date !== '', fn ($query) => $query->whereDate('document_date', $date))
            ->orderByDesc('document_date')
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('rooms.ops.uploads', [
            'room' => $room,
            'uploads' => $uploads,
            'categories' => self::CATEGORIES,
            'selectedCategory' => $category,
            'selectedDate' => $date,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'ops');

        $validated = $request->validate([
            'file_category' => ['required', 'in:'.implode(',', self::CATEGORIES)],
            'document_date' => ['required', 'date'],
            'title' => ['required', 'string', 'max:200'],
            'personnel_source' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'file' => ['required', 'file', 'mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png', 'max:15360'],
        ]);

        $uploadedFile = $request->file('file');
        $storedPath = $uploadedFile->store("rooms/ops/uploads/{$validated['document_date']}", 'local');
        $isVerified = Storage::disk('local')->exists($storedPath);

        /** @var User $user */
        $user = $request->user();

        OpsFileUpload::query()->create([
            'room_id' => $room->id,
            'uploaded_by' => $user->id,
            'file_category' => $validated['file_category'],
            'document_date' => $validated['document_date'],
            'title' => $validated['title'],
            'personnel_source' => $validated['personnel_source'] ?? null,
            'file_path' => $storedPath,
            'original_name' => $uploadedFile->getClientOriginalName(),
            'file_type' => strtolower($uploadedFile->getClientOriginalExtension() ?: $uploadedFile->extension() ?: 'bin'),
            'file_size' => (int) $uploadedFile->getSize(),
            'is_verified_stored' => $isVerified,
            'notes' => $validated['notes'] ?? null,
        ]);

        return redirect()
            ->route('rooms.ops.uploads.index')
            ->with('status', 'Berkas berhasil diunggah dan terverifikasi tersimpan di penyimpanan privat sistem.');
    }

    public function download(Request $request, OpsFileUpload $fileUpload): StreamedResponse
    {
        $room = $this->resolveRoom($request, 'ops');
        $this->assertRoomOwnership($room, $fileUpload);

        abort_unless(
            Storage::disk('local')->exists($fileUpload->file_path),
            404,
            'Berkas fisik tidak ditemukan di penyimpanan privat.'
        );

        AuditLogger::log(
            action: 'download',
            tableName: 'ops_file_uploads',
            recordId: $fileUpload->id,
            description: sprintf('Mengunduh file Ops (%s): %s', $fileUpload->file_category, $fileUpload->title),
            roomId: $room->id,
        );

        return Storage::disk('local')->download($fileUpload->file_path, $fileUpload->original_name);
    }

    public function destroy(Request $request, OpsFileUpload $fileUpload): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'ops');
        $this->assertRoomOwnership($room, $fileUpload);

        if (Storage::disk('local')->exists($fileUpload->file_path)) {
            Storage::disk('local')->delete($fileUpload->file_path);
        }

        $fileUpload->delete();

        return redirect()
            ->route('rooms.ops.uploads.index')
            ->with('status', 'File upload Ops berhasil dihapus dari penyimpanan privat.');
    }
}
