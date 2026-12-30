<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\Logistik\ItemStatus;
use App\Enums\Logistik\LoanStatus;
use App\Models\ActivityLog;
use App\Models\LogFirearm;
use App\Models\LogFirearmPermit;
use App\Models\Logistik\LogItem;
use App\Models\Logistik\LogLoan;
use App\Models\OpsAdminLetter;
use App\Models\OpsFileUpload;
use App\Models\OpsMediaDocumentation;
use App\Models\OpsOperationalReport;
use App\Models\ProvostAbkArchive;
use App\Models\ProvostAttendanceRecord;
use App\Models\RenBudgetProposal;
use App\Models\RenPlanningDocument;
use App\Models\Room;
use App\Models\YanmaGuardLog;
use App\Models\YanmaVehicle;
use App\Services\Logistik\InventoryService;
use App\Services\RoomStorageQuotaService;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class RoomDashboardController extends Controller
{
    public function __construct(
        private InventoryService $inventory,
        private RoomStorageQuotaService $quota,
    ) {}

    public function show(Room $room): View
    {
        $stats = [
            'documents_count' => $room->documents()->count(),
            'ongoing_activities' => $room->activities()->where('status', 'ongoing')->count(),
            'planned_activities' => $room->activities()->where('status', 'planned')->count(),
            'personnel_count' => $room->users()->where('is_active', true)->count(),
        ];

        $recentDocuments = $room->documents()
            ->with('uploader:id,name')
            ->latest()
            ->limit(5)
            ->get();

        $recentActivities = $room->activities()
            ->with('creator:id,name')
            ->orderByDesc('activity_date')
            ->latest()
            ->limit(5)
            ->get();

        $recentLogs = ActivityLog::query()
            ->with('user:id,name,username')
            ->where('room_id', $room->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        $specialHighlights = $this->buildRoomHighlights($room);
        $specialMenus = config("room_menus.{$room->slug}", []);
        $weaponDashboard = ($room->slug === 'logistik' && Schema::hasTable('log_items'))
            ? $this->inventory->weaponDashboardData($room->id)
            : null;
        $scannerMonitor = ($room->slug === 'logistik' && Schema::hasTable('log_stock_movements'))
            ? $this->inventory->scannerMonitorData($room->id)
            : null;
        $logistikAlerts = ($room->slug === 'logistik' && Schema::hasTable('log_firearms'))
            ? $this->inventory->logistikComplianceAlerts($room->id)
            : null;

        return view('rooms.dashboard', [
            'room' => $room,
            'stats' => $stats,
            'storageQuota' => $this->quota->usage($room),
            'recentDocuments' => $recentDocuments,
            'recentActivities' => $recentActivities,
            'recentLogs' => $recentLogs,
            'specialHighlights' => $specialHighlights,
            'specialMenus' => $specialMenus,
            'weaponDashboard' => $weaponDashboard,
            'scannerMonitor' => $scannerMonitor,
            'logistikAlerts' => $logistikAlerts,
        ]);
    }

    /**
     * @return list<array{label: string, value: string|int, tone: string}>
     */
    private function buildRoomHighlights(Room $room): array
    {
        if ($room->slug === 'logistik' && Schema::hasTable('log_firearms')) {
            $highlights = [
                [
                    'label' => 'Senpi di Gudang',
                    'value' => LogFirearm::query()->where('room_id', $room->id)->where('status', 'di_gudang')->count(),
                    'tone' => 'emerald',
                ],
                [
                    'label' => 'Senpi Dipakai Piket',
                    'value' => LogFirearm::query()->where('room_id', $room->id)->where('status', 'dipakai_piket')->count(),
                    'tone' => 'amber',
                ],
                [
                    'label' => 'SIMSA Perlu Perhatian',
                    'value' => LogFirearmPermit::query()
                        ->where('room_id', $room->id)
                        ->whereDate('expired_date', '<=', now()->addDays(30)->toDateString())
                        ->count(),
                    'tone' => 'rose',
                ],
            ];

            if (Schema::hasTable('log_items')) {
                $highlights[] = [
                    'label' => 'Barang Inventaris Tersedia',
                    'value' => LogItem::query()->where('room_id', $room->id)->where('status', ItemStatus::Tersedia->value)->count(),
                    'tone' => 'cyan',
                ];
                $highlights[] = [
                    'label' => 'Peminjaman Barang Aktif',
                    'value' => LogLoan::query()->where('room_id', $room->id)->whereIn('status', [
                        LoanStatus::Diajukan->value,
                        LoanStatus::Disetujui->value,
                        LoanStatus::Dipinjam->value,
                        LoanStatus::Terlambat->value,
                    ])->count(),
                    'tone' => 'amber',
                ];
            }

            return $highlights;
        }

        if ($room->slug === 'perencanaan' && Schema::hasTable('ren_planning_documents')) {
            return [
                [
                    'label' => 'Dokumen Renja/DIPA/LKIP',
                    'value' => RenPlanningDocument::query()->where('room_id', $room->id)->count(),
                    'tone' => 'cyan',
                ],
                [
                    'label' => 'Usulan Anggaran & ATK',
                    'value' => RenBudgetProposal::query()->where('room_id', $room->id)->count(),
                    'tone' => 'emerald',
                ],
            ];
        }

        if ($room->slug === 'provost' && Schema::hasTable('provost_abk_archives')) {
            return [
                [
                    'label' => 'Berkas Arsip ABK',
                    'value' => ProvostAbkArchive::query()->where('room_id', $room->id)->count(),
                    'tone' => 'cyan',
                ],
                [
                    'label' => 'Rekap Absen Bulanan',
                    'value' => ProvostAttendanceRecord::query()->where('room_id', $room->id)->count(),
                    'tone' => 'emerald',
                ],
            ];
        }

        if ($room->slug === 'yanma' && Schema::hasTable('yanma_vehicles')) {
            return [
                [
                    'label' => 'Ranmor Dinas Siap Gerak',
                    'value' => YanmaVehicle::query()->where('room_id', $room->id)->where('condition_status', 'siap')->count(),
                    'tone' => 'emerald',
                ],
                [
                    'label' => 'Log Jaga & Pam Markas',
                    'value' => YanmaGuardLog::query()->where('room_id', $room->id)->count(),
                    'tone' => 'cyan',
                ],
            ];
        }

        if ($room->slug === 'ops' && Schema::hasTable('ops_operational_reports')) {
            return [
                [
                    'label' => 'Laporan & Berkas Ops',
                    'value' => OpsOperationalReport::query()->where('room_id', $room->id)->count()
                        + OpsFileUpload::query()->where('room_id', $room->id)->count(),
                    'tone' => 'cyan',
                ],
                [
                    'label' => 'Surat & Sprin Ops',
                    'value' => OpsAdminLetter::query()->where('room_id', $room->id)->count(),
                    'tone' => 'amber',
                ],
                [
                    'label' => 'Dokumentasi Terkirim Pimpinan',
                    'value' => OpsMediaDocumentation::query()->where('room_id', $room->id)->where('dispatch_status', 'terkirim_pimpinan')->count(),
                    'tone' => 'emerald',
                ],
            ];
        }

        return [];
    }
}
