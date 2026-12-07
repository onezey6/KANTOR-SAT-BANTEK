<?php

declare(strict_types=1);

namespace App\Http\Controllers\Rooms\Perencanaan;

use App\Http\Controllers\Concerns\ResolvesCurrentRoom;
use App\Http\Controllers\Controller;
use App\Models\RenBudgetRealization;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BudgetRealizationController extends Controller
{
    use ResolvesCurrentRoom;

    public function index(Request $request): View
    {
        $room = $this->resolveRoom($request, 'perencanaan');

        $realizations = RenBudgetRealization::query()
            ->with('creator:id,name')
            ->where('room_id', $room->id)
            ->orderByDesc('fiscal_year')
            ->orderByDesc('month')
            ->paginate(12);

        return view('rooms.perencanaan.realizations', [
            'room' => $room,
            'realizations' => $realizations,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'perencanaan');

        $validated = $request->validate([
            'fiscal_year' => ['required', 'integer', 'min:2020', 'max:2035'],
            'month' => ['required', 'integer', 'min:1', 'max:12'],
            'title' => ['required', 'string', 'max:200'],
            'pagu_amount' => ['required', 'integer', 'min:0'],
            'realization_amount' => ['required', 'integer', 'min:0'],
            'emonev_status' => ['required', 'in:belum_input,proses_verifikasi,selesai'],
            'pasgegana_submitted' => ['nullable', 'boolean'],
            'sakti_revision_code' => ['nullable', 'string', 'max:100'],
            'sakti_revision_notes' => ['nullable', 'string', 'max:1500'],
            'file' => ['nullable', 'file', 'mimes:pdf,xls,xlsx,doc,docx', 'max:10240'],
        ]);

        $filePath = $request->hasFile('file')
            ? $request->file('file')->store('rooms/perencanaan/realizations', 'local')
            : null;

        /** @var User $user */
        $user = $request->user();

        RenBudgetRealization::query()->create([
            'room_id' => $room->id,
            'created_by' => $user->id,
            'fiscal_year' => (int) $validated['fiscal_year'],
            'month' => (int) $validated['month'],
            'title' => $validated['title'],
            'pagu_amount' => (int) $validated['pagu_amount'],
            'realization_amount' => (int) $validated['realization_amount'],
            'emonev_status' => $validated['emonev_status'],
            'pasgegana_submitted' => $request->boolean('pasgegana_submitted'),
            'sakti_revision_code' => $validated['sakti_revision_code'] ?? null,
            'sakti_revision_notes' => $validated['sakti_revision_notes'] ?? null,
            'file_path' => $filePath,
        ]);

        return redirect()
            ->route('rooms.perencanaan.realizations.index')
            ->with('status', 'Realisasi anggaran, status e-Monev, dan log SAKTI berhasil disimpan.');
    }

    public function download(Request $request, RenBudgetRealization $realization): StreamedResponse
    {
        $room = $this->resolveRoom($request, 'perencanaan');
        $this->assertRoomOwnership($room, $realization);

        abort_if(
            $realization->file_path === null || ! Storage::disk('local')->exists($realization->file_path),
            404,
            'Berkas lampiran realisasi tidak ditemukan.'
        );

        AuditLogger::log(
            action: 'download',
            tableName: 'ren_budget_realizations',
            recordId: $realization->id,
            description: sprintf('Mengunduh lampiran realisasi anggaran: %s', $realization->title),
            roomId: $room->id,
        );

        return Storage::disk('local')->download($realization->file_path);
    }

    public function destroy(Request $request, RenBudgetRealization $realization): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'perencanaan');
        $this->assertRoomOwnership($room, $realization);

        if ($realization->file_path !== null && Storage::disk('local')->exists($realization->file_path)) {
            Storage::disk('local')->delete($realization->file_path);
        }

        $realization->delete();

        return redirect()
            ->route('rooms.perencanaan.realizations.index')
            ->with('status', 'Data realisasi anggaran berhasil dihapus.');
    }
}
