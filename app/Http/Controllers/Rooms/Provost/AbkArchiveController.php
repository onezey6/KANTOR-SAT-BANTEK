<?php

declare(strict_types=1);

namespace App\Http\Controllers\Rooms\Provost;

use App\Http\Controllers\Concerns\ResolvesCurrentRoom;
use App\Http\Controllers\Controller;
use App\Models\ProvostAbkArchive;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AbkArchiveController extends Controller
{
    use ResolvesCurrentRoom;

    public function index(Request $request): View
    {
        $room = $this->resolveRoom($request, 'provost');
        $year = $request->integer('year');

        $archives = ProvostAbkArchive::query()
            ->with('uploader:id,name')
            ->where('room_id', $room->id)
            ->when($year > 0, fn ($q) => $q->where('year', $year))
            ->orderByDesc('year')
            ->orderByDesc('month')
            ->paginate(12)
            ->withQueryString();

        return view('rooms.provost.abk', [
            'room' => $room,
            'archives' => $archives,
            'selectedYear' => $year > 0 ? $year : null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'provost');

        $validated = $request->validate([
            'year' => ['required', 'integer', 'min:2020', 'max:2035'],
            'month' => ['required', 'integer', 'min:1', 'max:12'],
            'title' => ['required', 'string', 'max:200'],
            'member_count' => ['required', 'integer', 'min:0'],
            'file' => ['required', 'file', 'mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png', 'max:10240'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $filePath = $request->file('file')->store("rooms/provost/abk/{$validated['year']}", 'local');

        /** @var User $user */
        $user = $request->user();

        ProvostAbkArchive::query()->create([
            'room_id' => $room->id,
            'uploaded_by' => $user->id,
            'year' => (int) $validated['year'],
            'month' => (int) $validated['month'],
            'title' => $validated['title'],
            'member_count' => (int) $validated['member_count'],
            'file_path' => $filePath,
            'notes' => $validated['notes'] ?? null,
        ]);

        return redirect()
            ->route('rooms.provost.abk.index')
            ->with('status', 'Berkas ABK berhasil diunggah ke private storage Provost.');
    }

    public function download(Request $request, ProvostAbkArchive $abkArchive): StreamedResponse
    {
        $room = $this->resolveRoom($request, 'provost');
        $this->assertRoomOwnership($room, $abkArchive);

        abort_unless(
            Storage::disk('local')->exists($abkArchive->file_path),
            404,
            'Berkas ABK tidak ditemukan di penyimpanan privat.'
        );

        AuditLogger::log(
            action: 'download',
            tableName: 'provost_abk_archives',
            recordId: $abkArchive->id,
            description: sprintf('Mengunduh berkas ABK %02d/%d: %s', $abkArchive->month, $abkArchive->year, $abkArchive->title),
            roomId: $room->id,
        );

        return Storage::disk('local')->download($abkArchive->file_path);
    }

    public function destroy(Request $request, ProvostAbkArchive $abkArchive): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'provost');
        $this->assertRoomOwnership($room, $abkArchive);

        if (Storage::disk('local')->exists($abkArchive->file_path)) {
            Storage::disk('local')->delete($abkArchive->file_path);
        }

        $abkArchive->delete();

        return redirect()
            ->route('rooms.provost.abk.index')
            ->with('status', 'Arsip ABK berhasil dihapus.');
    }
}
