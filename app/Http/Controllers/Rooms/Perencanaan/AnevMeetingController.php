<?php

declare(strict_types=1);

namespace App\Http\Controllers\Rooms\Perencanaan;

use App\Http\Controllers\Concerns\ResolvesCurrentRoom;
use App\Http\Controllers\Controller;
use App\Models\RenAnevMeeting;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AnevMeetingController extends Controller
{
    use ResolvesCurrentRoom;

    public function index(Request $request): View
    {
        $room = $this->resolveRoom($request, 'perencanaan');

        $meetings = RenAnevMeeting::query()
            ->with('creator:id,name')
            ->where('room_id', $room->id)
            ->orderByDesc('meeting_date')
            ->paginate(12);

        return view('rooms.perencanaan.meetings', [
            'room' => $room,
            'meetings' => $meetings,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'perencanaan');

        $validated = $request->validate([
            'quarter' => ['required', 'in:TW-1,TW-2,TW-3,TW-4,Insidental'],
            'meeting_date' => ['required', 'date'],
            'organizer' => ['required', 'string', 'max:120'],
            'title' => ['required', 'string', 'max:200'],
            'document_type' => ['required', 'in:Lapgunggar,Sprin Rapat,SPD,Nota Dinas,Data Dukung'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'location' => ['nullable', 'string', 'max:150'],
            'file' => ['nullable', 'file', 'mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png', 'max:10240'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $filePath = $request->hasFile('file')
            ? $request->file('file')->store('rooms/perencanaan/meetings', 'local')
            : null;

        /** @var User $user */
        $user = $request->user();

        RenAnevMeeting::query()->create([
            'room_id' => $room->id,
            'created_by' => $user->id,
            'quarter' => $validated['quarter'],
            'meeting_date' => $validated['meeting_date'],
            'organizer' => $validated['organizer'],
            'title' => $validated['title'],
            'document_type' => $validated['document_type'],
            'reference_number' => $validated['reference_number'] ?? null,
            'location' => $validated['location'] ?? null,
            'file_path' => $filePath,
            'notes' => $validated['notes'] ?? null,
        ]);

        return redirect()
            ->route('rooms.perencanaan.meetings.index')
            ->with('status', 'Agenda rapat Anev / berkas Sprin & SPD berhasil dicatat.');
    }

    public function download(Request $request, RenAnevMeeting $meeting): StreamedResponse
    {
        $room = $this->resolveRoom($request, 'perencanaan');
        $this->assertRoomOwnership($room, $meeting);

        abort_if(
            $meeting->file_path === null || ! Storage::disk('local')->exists($meeting->file_path),
            404,
            'Berkas rapat/Sprin tidak ditemukan.'
        );

        AuditLogger::log(
            action: 'download',
            tableName: 'ren_anev_meetings',
            recordId: $meeting->id,
            description: sprintf('Mengunduh berkas %s (%s): %s', $meeting->document_type, $meeting->quarter, $meeting->title),
            roomId: $room->id,
        );

        return Storage::disk('local')->download($meeting->file_path);
    }

    public function destroy(Request $request, RenAnevMeeting $meeting): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'perencanaan');
        $this->assertRoomOwnership($room, $meeting);

        if ($meeting->file_path !== null && Storage::disk('local')->exists($meeting->file_path)) {
            Storage::disk('local')->delete($meeting->file_path);
        }

        $meeting->delete();

        return redirect()
            ->route('rooms.perencanaan.meetings.index')
            ->with('status', 'Data rapat Anev / Sprin berhasil dihapus.');
    }
}
