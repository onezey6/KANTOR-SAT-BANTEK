<?php

declare(strict_types=1);

namespace App\Http\Controllers\Rooms\Ops;

use App\Http\Controllers\Concerns\ResolvesCurrentRoom;
use App\Http\Controllers\Controller;
use App\Models\OpsOperationalReport;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OperationalReportController extends Controller
{
    use ResolvesCurrentRoom;

    public const REPORT_TYPES = [
        'Laporan Harian',
        'Laporan Mingguan',
        'Laporan Bulanan',
        'Hasil Pelaksanaan Tugas',
        'Situasi & Kondisi',
        'Kejadian Tertentu',
        'Dokumentasi Kegiatan',
        'Data Staf / Personel',
    ];

    public function index(Request $request): View
    {
        $room = $this->resolveRoom($request, 'ops');
        $reportType = $request->string('report_type')->trim()->toString();
        $reportDate = $request->string('report_date')->trim()->toString();

        $reports = OpsOperationalReport::query()
            ->with('creator:id,name')
            ->where('room_id', $room->id)
            ->when($reportType !== '', fn ($query) => $query->where('report_type', $reportType))
            ->when($reportDate !== '', fn ($query) => $query->whereDate('report_date', $reportDate))
            ->orderByDesc('report_date')
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('rooms.ops.reports', [
            'room' => $room,
            'reports' => $reports,
            'reportTypes' => self::REPORT_TYPES,
            'selectedType' => $reportType,
            'selectedDate' => $reportDate,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'ops');

        $validated = $request->validate([
            'report_type' => ['required', 'in:'.implode(',', self::REPORT_TYPES)],
            'report_date' => ['required', 'date'],
            'title' => ['required', 'string', 'max:200'],
            'submitted_by_staff' => ['nullable', 'string', 'max:120'],
            'completeness_status' => ['required', 'in:belum_diperiksa,lengkap,perlu_revisi'],
            'content_summary' => ['required', 'string', 'max:4000'],
            'file' => ['nullable', 'file', 'mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png', 'max:10240'],
        ]);

        $filePath = null;
        $originalName = null;
        if ($request->hasFile('file')) {
            $uploaded = $request->file('file');
            $filePath = $uploaded->store('rooms/ops/reports', 'local');
            $originalName = $uploaded->getClientOriginalName();
        }

        /** @var User $user */
        $user = $request->user();

        OpsOperationalReport::query()->create([
            'room_id' => $room->id,
            'created_by' => $user->id,
            'report_type' => $validated['report_type'],
            'report_date' => $validated['report_date'],
            'title' => $validated['title'],
            'submitted_by_staff' => $validated['submitted_by_staff'] ?? null,
            'completeness_status' => $validated['completeness_status'],
            'content_summary' => $validated['content_summary'],
            'file_path' => $filePath,
            'original_name' => $originalName,
        ]);

        return redirect()
            ->route('rooms.ops.reports.index')
            ->with('status', 'Laporan operasional & data staf berhasil disimpan.');
    }

    public function updateCompleteness(Request $request, OpsOperationalReport $report): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'ops');
        $this->assertRoomOwnership($room, $report);

        $validated = $request->validate([
            'completeness_status' => ['required', 'in:belum_diperiksa,lengkap,perlu_revisi'],
        ]);

        $report->update([
            'completeness_status' => $validated['completeness_status'],
        ]);

        return redirect()
            ->route('rooms.ops.reports.index')
            ->with('status', 'Status pemeriksaan kelengkapan dokumen laporan diperbarui.');
    }

    public function download(Request $request, OpsOperationalReport $report): StreamedResponse
    {
        $room = $this->resolveRoom($request, 'ops');
        $this->assertRoomOwnership($room, $report);

        abort_if(
            $report->file_path === null || ! Storage::disk('local')->exists($report->file_path),
            404,
            'Berkas lampiran laporan tidak ditemukan di private storage.'
        );

        AuditLogger::log(
            action: 'download',
            tableName: 'ops_operational_reports',
            recordId: $report->id,
            description: sprintf('Mengunduh lampiran %s: %s', $report->report_type, $report->title),
            roomId: $room->id,
        );

        return Storage::disk('local')->download($report->file_path, $report->original_name ?: basename($report->file_path));
    }

    public function destroy(Request $request, OpsOperationalReport $report): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'ops');
        $this->assertRoomOwnership($room, $report);

        if ($report->file_path !== null && Storage::disk('local')->exists($report->file_path)) {
            Storage::disk('local')->delete($report->file_path);
        }

        $report->delete();

        return redirect()
            ->route('rooms.ops.reports.index')
            ->with('status', 'Data laporan operasional berhasil dihapus.');
    }
}
