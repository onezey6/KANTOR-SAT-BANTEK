<?php

declare(strict_types=1);

namespace App\Http\Controllers\Rooms\Perencanaan;

use App\Http\Controllers\Concerns\ResolvesCurrentRoom;
use App\Http\Controllers\Controller;
use App\Models\RenMonthlyReport;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MonthlyReportController extends Controller
{
    use ResolvesCurrentRoom;

    public function index(Request $request): View
    {
        $room = $this->resolveRoom($request, 'perencanaan');

        $reports = RenMonthlyReport::query()
            ->with('creator:id,name')
            ->where('room_id', $room->id)
            ->orderByDesc('report_date')
            ->paginate(12);

        return view('rooms.perencanaan.monthly-reports', [
            'room' => $room,
            'reports' => $reports,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'perencanaan');

        $validated = $request->validate([
            'period_label' => ['required', 'string', 'max:60'],
            'report_date' => ['required', 'date'],
            'title' => ['required', 'string', 'max:200'],
            'status' => ['required', 'in:draft,terkirim_pasgegana'],
            'summary' => ['nullable', 'string', 'max:2000'],
            'file' => ['nullable', 'file', 'mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png', 'max:10240'],
        ]);

        $filePath = $request->hasFile('file')
            ? $request->file('file')->store('rooms/perencanaan/monthly-reports', 'local')
            : null;

        /** @var User $user */
        $user = $request->user();

        RenMonthlyReport::query()->create([
            'room_id' => $room->id,
            'created_by' => $user->id,
            'period_label' => $validated['period_label'],
            'report_date' => $validated['report_date'],
            'title' => $validated['title'],
            'status' => $validated['status'],
            'summary' => $validated['summary'] ?? null,
            'file_path' => $filePath,
        ]);

        return redirect()
            ->route('rooms.perencanaan.monthly-reports.index')
            ->with('status', 'Laporan bulanan Pasgegana berhasil disimpan.');
    }

    public function download(Request $request, RenMonthlyReport $monthlyReport): StreamedResponse
    {
        $room = $this->resolveRoom($request, 'perencanaan');
        $this->assertRoomOwnership($room, $monthlyReport);

        abort_if(
            $monthlyReport->file_path === null || ! Storage::disk('local')->exists($monthlyReport->file_path),
            404,
            'Berkas laporan bulanan tidak ditemukan.'
        );

        AuditLogger::log(
            action: 'download',
            tableName: 'ren_monthly_reports',
            recordId: $monthlyReport->id,
            description: sprintf('Mengunduh laporan bulanan Pasgegana (%s): %s', $monthlyReport->period_label, $monthlyReport->title),
            roomId: $room->id,
        );

        return Storage::disk('local')->download($monthlyReport->file_path);
    }

    public function destroy(Request $request, RenMonthlyReport $monthlyReport): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'perencanaan');
        $this->assertRoomOwnership($room, $monthlyReport);

        if ($monthlyReport->file_path !== null && Storage::disk('local')->exists($monthlyReport->file_path)) {
            Storage::disk('local')->delete($monthlyReport->file_path);
        }

        $monthlyReport->delete();

        return redirect()
            ->route('rooms.perencanaan.monthly-reports.index')
            ->with('status', 'Laporan bulanan Pasgegana berhasil dihapus.');
    }
}
