<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

final class AuditLogger
{
    /**
     * Record an audit trail entry in activity_logs when an authenticated user is present.
     */
    public static function log(
        string $action,
        string $tableName,
        int|string|null $recordId,
        string $description,
        ?int $roomId = null,
        ?User $user = null,
    ): ?ActivityLog {
        /** @var User|null $actor */
        $actor = $user ?? Auth::user();

        if ($actor === null) {
            return null;
        }

        $resolvedRoomId = $roomId ?? $actor->room_id;
        $ipAddress = app()->runningInConsole() && ! app()->runningUnitTests()
            ? '127.0.0.1'
            : request()?->ip();

        return ActivityLog::query()->create([
            'user_id' => $actor->id,
            'room_id' => $resolvedRoomId,
            'action' => $action,
            'table_name' => $tableName,
            'record_id' => is_numeric($recordId) ? (int) $recordId : null,
            'description' => $description,
            'ip_address' => $ipAddress,
            'created_at' => now(),
        ]);
    }
}
