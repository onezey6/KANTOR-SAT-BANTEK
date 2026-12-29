<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Document;
use App\Models\Room;
use App\Models\RoomActivity;
use App\Models\User;
use Illuminate\View\View;

class SuperAdminPortalController extends Controller
{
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

        $summary = [
            'active_rooms' => Room::query()->where('is_active', true)->count(),
            'total_documents' => Document::query()->count(),
            'ongoing_activities' => RoomActivity::query()->where('status', 'ongoing')->count(),
            'active_users' => User::query()->commandUsers()->where('is_active', true)->count(),
        ];

        $recentLogs = ActivityLog::query()
            ->with(['user:id,name,username,role', 'room:id,code,name,slug'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        return view('super-admin.portal', [
            'rooms' => $rooms,
            'summary' => $summary,
            'recentLogs' => $recentLogs,
        ]);
    }
}
