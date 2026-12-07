<?php

declare(strict_types=1);

namespace App\Http\Controllers\Rooms\Ops;

use App\Http\Controllers\Concerns\ResolvesCurrentRoom;
use App\Http\Controllers\Controller;
use App\Models\OpsAdminLetter;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminLetterController extends Controller
{
    use ResolvesCurrentRoom;

    public const LETTER_TYPES = [
        'Surat Perintah',
        'Surat Masuk',
        'Surat Keluar',
        'Dokumen Resmi',
    ];

    public function index(Request $request): View
    {
        $room = $this->resolveRoom($request, 'ops');
        $letterType = $request->string('letter_type')->trim()->toString();
        $activityType = $request->string('activity_type')->trim()->toString();
        $letterDate = $request->string('letter_date')->trim()->toString();

        $letters = OpsAdminLetter::query()
            ->with('creator:id,name')
            ->where('room_id', $room->id)
            ->when($letterType !== '', fn ($query) => $query->where('letter_type', $letterType))
            ->when($activityType !== '', fn ($query) => $query->where('activity_type', $activityType))
            ->when($letterDate !== '', fn ($query) => $query->whereDate('letter_date', $letterDate))
            ->orderByDesc('letter_date')
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $activityTypes = OpsAdminLetter::query()
            ->where('room_id', $room->id)
            ->select('activity_type')
            ->distinct()
            ->orderBy('activity_type')
            ->pluck('activity_type');

        return view('rooms.ops.letters', [
            'room' => $room,
            'letters' => $letters,
            'letterTypes' => self::LETTER_TYPES,
            'activityTypes' => $activityTypes,
            'selectedLetterType' => $letterType,
            'selectedActivityType' => $activityType,
            'selectedLetterDate' => $letterDate,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'ops');

        $validated = $request->validate([
            'letter_type' => ['required', 'in:'.implode(',', self::LETTER_TYPES)],
            'letter_number' => ['required', 'string', 'max:120'],
            'letter_date' => ['required', 'date'],
            'activity_type' => ['required', 'string', 'max:100'],
            'counterparty' => ['nullable', 'string', 'max:150'],
            'subject' => ['required', 'string', 'max:200'],
            'completeness_status' => ['required', 'in:draft,diperiksa,lengkap_terarsip'],
            'summary' => ['nullable', 'string', 'max:2500'],
            'file' => ['nullable', 'file', 'mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png', 'max:10240'],
        ]);

        $filePath = null;
        $originalName = null;
        if ($request->hasFile('file')) {
            $uploaded = $request->file('file');
            $filePath = $uploaded->store("rooms/ops/letters/{$validated['letter_date']}", 'local');
            $originalName = $uploaded->getClientOriginalName();
        }

        /** @var User $user */
        $user = $request->user();

        OpsAdminLetter::query()->create([
            'room_id' => $room->id,
            'created_by' => $user->id,
            'letter_type' => $validated['letter_type'],
            'letter_number' => $validated['letter_number'],
            'letter_date' => $validated['letter_date'],
            'activity_type' => $validated['activity_type'],
            'counterparty' => $validated['counterparty'] ?? null,
            'subject' => $validated['subject'],
            'completeness_status' => $validated['completeness_status'],
            'summary' => $validated['summary'] ?? null,
            'file_path' => $filePath,
            'original_name' => $originalName,
        ]);

        return redirect()
            ->route('rooms.ops.letters.index')
            ->with('status', 'Surat perintah / dokumen administrasi Ops berhasil diarsipkan.');
    }

    public function updateStatus(Request $request, OpsAdminLetter $letter): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'ops');
        $this->assertRoomOwnership($room, $letter);

        $validated = $request->validate([
            'completeness_status' => ['required', 'in:draft,diperiksa,lengkap_terarsip'],
        ]);

        $letter->update(['completeness_status' => $validated['completeness_status']]);

        return redirect()
            ->route('rooms.ops.letters.index')
            ->with('status', 'Status kelengkapan dokumen surat diperbarui.');
    }

    public function download(Request $request, OpsAdminLetter $letter): StreamedResponse
    {
        $room = $this->resolveRoom($request, 'ops');
        $this->assertRoomOwnership($room, $letter);

        abort_if(
            $letter->file_path === null || ! Storage::disk('local')->exists($letter->file_path),
            404,
            'Berkas digital surat tidak ditemukan.'
        );

        AuditLogger::log(
            action: 'download',
            tableName: 'ops_admin_letters',
            recordId: $letter->id,
            description: sprintf('Mengunduh %s nomor %s', $letter->letter_type, $letter->letter_number),
            roomId: $room->id,
        );

        return Storage::disk('local')->download($letter->file_path, $letter->original_name ?: basename($letter->file_path));
    }

    public function destroy(Request $request, OpsAdminLetter $letter): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'ops');
        $this->assertRoomOwnership($room, $letter);

        if ($letter->file_path !== null && Storage::disk('local')->exists($letter->file_path)) {
            Storage::disk('local')->delete($letter->file_path);
        }

        $letter->delete();

        return redirect()
            ->route('rooms.ops.letters.index')
            ->with('status', 'Dokumen surat administrasi Ops berhasil dihapus.');
    }
}
