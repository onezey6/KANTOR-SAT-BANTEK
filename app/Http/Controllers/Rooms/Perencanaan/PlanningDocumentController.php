<?php

declare(strict_types=1);

namespace App\Http\Controllers\Rooms\Perencanaan;

use App\Http\Controllers\Concerns\ResolvesCurrentRoom;
use App\Http\Controllers\Controller;
use App\Models\RenPlanningDocument;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PlanningDocumentController extends Controller
{
    use ResolvesCurrentRoom;

    public const CATEGORIES = [
        'Renstra',
        'Ranrenja',
        'Renja',
        'Tapkin/Perkin',
        'RKA-K/L',
        'DIPA',
        'LKIP',
        'SAKIP',
    ];

    public function index(Request $request): View
    {
        $room = $this->resolveRoom($request, 'perencanaan');
        $year = $request->integer('fiscal_year');

        $documents = RenPlanningDocument::query()
            ->with('creator:id,name')
            ->where('room_id', $room->id)
            ->when($year > 0, fn ($q) => $q->where('fiscal_year', $year))
            ->orderByDesc('fiscal_year')
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('rooms.perencanaan.documents', [
            'room' => $room,
            'documents' => $documents,
            'categories' => self::CATEGORIES,
            'selectedYear' => $year > 0 ? $year : null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'perencanaan');

        $validated = $request->validate([
            'fiscal_year' => ['required', 'integer', 'min:2020', 'max:2035'],
            'category' => ['required', 'in:'.implode(',', self::CATEGORIES)],
            'document_number' => ['nullable', 'string', 'max:100'],
            'title' => ['required', 'string', 'max:200'],
            'budget_ceiling' => ['required', 'integer', 'min:0'],
            'status' => ['required', 'in:draft,final,revisi'],
            'file' => ['nullable', 'file', 'mimes:pdf,doc,docx,xls,xlsx', 'max:10240'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $filePath = $request->hasFile('file')
            ? $request->file('file')->store('rooms/perencanaan/documents', 'local')
            : null;

        /** @var User $user */
        $user = $request->user();

        RenPlanningDocument::query()->create([
            'room_id' => $room->id,
            'created_by' => $user->id,
            'fiscal_year' => (int) $validated['fiscal_year'],
            'category' => $validated['category'],
            'document_number' => $validated['document_number'] ?? null,
            'title' => $validated['title'],
            'budget_ceiling' => (int) $validated['budget_ceiling'],
            'status' => $validated['status'],
            'file_path' => $filePath,
            'notes' => $validated['notes'] ?? null,
        ]);

        return redirect()
            ->route('rooms.perencanaan.documents.index')
            ->with('status', 'Dokumen perencanaan berhasil disimpan.');
    }

    public function download(Request $request, RenPlanningDocument $planningDocument): StreamedResponse
    {
        $room = $this->resolveRoom($request, 'perencanaan');
        $this->assertRoomOwnership($room, $planningDocument);

        abort_if(
            $planningDocument->file_path === null || ! Storage::disk('local')->exists($planningDocument->file_path),
            404,
            'Berkas dokumen perencanaan tidak ditemukan.'
        );

        AuditLogger::log(
            action: 'download',
            tableName: 'ren_planning_documents',
            recordId: $planningDocument->id,
            description: sprintf('Mengunduh dokumen %s TA %d: %s', $planningDocument->category, $planningDocument->fiscal_year, $planningDocument->title),
            roomId: $room->id,
        );

        return Storage::disk('local')->download($planningDocument->file_path);
    }

    public function destroy(Request $request, RenPlanningDocument $planningDocument): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'perencanaan');
        $this->assertRoomOwnership($room, $planningDocument);

        if ($planningDocument->file_path !== null && Storage::disk('local')->exists($planningDocument->file_path)) {
            Storage::disk('local')->delete($planningDocument->file_path);
        }

        $planningDocument->delete();

        return redirect()
            ->route('rooms.perencanaan.documents.index')
            ->with('status', 'Dokumen perencanaan berhasil dihapus.');
    }
}
