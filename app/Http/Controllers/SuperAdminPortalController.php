<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Document;
use App\Models\Room;
use App\Models\RoomActivity;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\RoomStorageQuotaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SuperAdminPortalController extends Controller
{
    public function __construct(private RoomStorageQuotaService $quota) {}

    public function index(): View
    {
        $rooms = Room::query()
            ->withCount([
                'documents',
                'activities as active_activities_count' => fn ($query) => $query->whereIn('status', ['planned', 'ongoing']),
                'users as active_users_count' => fn ($query) => $query->where('is_active', true),
            ])
            ->orderBy('id')
            ->get();

        $roomQuotas = $this->quota->allRoomsUsage($rooms);
        $totalAllocatedGb = (int) collect($roomQuotas)->sum('quota_gb');
        $totalUsedBytes = (int) collect($roomQuotas)->sum('used_bytes');

        $summary = [
            'active_rooms' => Room::query()->where('is_active', true)->count(),
            'total_documents' => Document::query()->count(),
            'ongoing_activities' => RoomActivity::query()->where('status', 'ongoing')->count(),
            'active_users' => User::query()->commandUsers()->where('is_active', true)->count(),
            'total_allocated_gb' => $totalAllocatedGb,
            'total_server_gb' => RoomStorageQuotaService::TOTAL_SERVER_CAPACITY_GB,
            'total_used_label' => $this->quota->formatBytes($totalUsedBytes),
        ];

        $recentLogs = ActivityLog::query()
            ->with(['user:id,name,username,role', 'room:id,code,name,slug'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        return view('super-admin.portal', [
            'rooms' => $rooms,
            'roomQuotas' => $roomQuotas,
            'summary' => $summary,
            'recentLogs' => $recentLogs,
        ]);
    }

    public function updateQuota(Request $request, Room $room): RedirectResponse
    {
        $validated = $request->validate([
            'storage_quota_gb' => ['required', 'integer', 'min:5', 'max:4096'],
        ]);

        $oldQuota = $this->quota->quotaGbFor($room);
        $newQuota = (int) $validated['storage_quota_gb'];

        $room->update([
            'storage_quota_gb' => $newQuota,
        ]);

        AuditLogger::log(
            action: 'update_quota',
            tableName: 'rooms',
            recordId: $room->id,
            description: sprintf('Mengubah kuota penyimpanan %s dari %d GB menjadi %d GB', $room->name, $oldQuota, $newQuota),
            roomId: $room->id,
        );

        return redirect()
            ->route('super-admin.portal')
            ->with('status', sprintf('Kuota penyimpanan %s berhasil diperbarui menjadi %d GB.', $room->name, $newQuota));
    }
}
