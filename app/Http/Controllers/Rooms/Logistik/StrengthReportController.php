<?php

declare(strict_types=1);

namespace App\Http\Controllers\Rooms\Logistik;

use App\Http\Controllers\Concerns\ResolvesCurrentRoom;
use App\Http\Controllers\Controller;
use App\Models\LogFirearmPiketLog;
use App\Models\LogFirearmStockCheck;
use App\Models\Logistik\LogSetting;
use App\Services\AuditLogger;
use App\Services\Logistik\InventoryService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class StrengthReportController extends Controller
{
    use ResolvesCurrentRoom;

    public function __construct(private InventoryService $inventory) {}

    public function pdf(Request $request): Response
    {
        $room = $this->resolveRoom($request, 'logistik');

        $weaponDashboard = $this->inventory->weaponDashboardData($room->id);
        $ammoByCaliber = $this->inventory->ammoSummaryByCaliber($room->id);
        $alerts = $this->inventory->logistikComplianceAlerts($room->id);

        $activePiketLogs = LogFirearmPiketLog::query()
            ->with('firearm:id,serial_number,firearm_type,caliber')
            ->where('room_id', $room->id)
            ->whereNull('returned_at')
            ->orderByDesc('checked_out_at')
            ->get();

        $latestStockCheck = LogFirearmStockCheck::query()
            ->with('inspector:id,name')
            ->where('room_id', $room->id)
            ->orderByDesc('check_date')
            ->latest()
            ->first();

        $instansi = [
            'nama' => LogSetting::getValue($room->id, 'instansi_nama', 'SATUAN BANTEK — RUANGAN LOGISTIK'),
            'alamat' => LogSetting::getValue($room->id, 'instansi_alamat', 'Markas Komando Satuan Bantek'),
            'kota' => LogSetting::getValue($room->id, 'instansi_kota', 'Jakarta'),
            'tempat' => LogSetting::getValue($room->id, 'document_place', 'Jakarta'),
        ];

        $pejabat = [
            'nama' => LogSetting::getValue($room->id, 'pejabat_nama', 'Kepala Urusan Logistik'),
            'pangkat' => LogSetting::getValue($room->id, 'pejabat_pangkat', 'AKP'),
            'jabatan' => LogSetting::getValue($room->id, 'pejabat_jabatan', 'Kaur Logistik'),
            'nip' => LogSetting::getValue($room->id, 'pejabat_nip', '-'),
        ];

        $generatedAt = now('Asia/Jakarta');

        AuditLogger::log(
            action: 'export_pdf',
            tableName: 'log_items',
            recordId: $room->id,
            description: 'Mencetak Laporan Apel Kekuatan Senpi & Amunisi (PDF)',
            roomId: $room->id,
        );

        $pdf = Pdf::loadView('rooms.logistik.documents.pdf.apel-kekuatan', [
            'room' => $room,
            'instansi' => $instansi,
            'pejabat' => $pejabat,
            'generatedAt' => $generatedAt,
            'weaponDashboard' => $weaponDashboard,
            'ammoByCaliber' => $ammoByCaliber,
            'alerts' => $alerts,
            'activePiketLogs' => $activePiketLogs,
            'latestStockCheck' => $latestStockCheck,
            'operator' => $request->user(),
        ])->setPaper('a4', 'portrait');

        return $pdf->stream('Laporan-Apel-Kekuatan-Senpi-'.$generatedAt->format('Ymd-Hi').'.pdf');
    }
}
