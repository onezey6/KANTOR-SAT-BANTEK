<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Model;

trait Auditable
{
    /**
     * Boot the Auditable trait to automatically log create, update, and delete actions.
     */
    public static function bootAuditable(): void
    {
        static::created(function (Model $model): void {
            AuditLogger::log(
                action: 'create',
                tableName: $model->getTable(),
                recordId: $model->getKey(),
                description: sprintf('Menambahkan data baru pada %s: %s', $model->getTable(), self::resolveAuditLabel($model)),
                roomId: self::resolveAuditRoomId($model),
            );
        });

        static::updated(function (Model $model): void {
            AuditLogger::log(
                action: 'update',
                tableName: $model->getTable(),
                recordId: $model->getKey(),
                description: sprintf('Memperbarui data pada %s: %s', $model->getTable(), self::resolveAuditLabel($model)),
                roomId: self::resolveAuditRoomId($model),
            );
        });

        static::deleted(function (Model $model): void {
            AuditLogger::log(
                action: 'delete',
                tableName: $model->getTable(),
                recordId: $model->getKey(),
                description: sprintf('Menghapus data pada %s: %s', $model->getTable(), self::resolveAuditLabel($model)),
                roomId: self::resolveAuditRoomId($model),
            );
        });
    }

    private static function resolveAuditLabel(Model $model): string
    {
        foreach (['title', 'serial_number', 'permit_number', 'vehicle_plate', 'subject', 'member_name', 'period_label', 'name'] as $attribute) {
            $value = $model->getAttribute($attribute);
            if (is_string($value) && trim($value) !== '') {
                return $value;
            }
        }

        return '#'.(string) $model->getKey();
    }

    private static function resolveAuditRoomId(Model $model): ?int
    {
        $roomId = $model->getAttribute('room_id');
        if (is_numeric($roomId)) {
            return (int) $roomId;
        }

        $routeRoom = request()?->route('room');
        if (is_object($routeRoom) && isset($routeRoom->id)) {
            return (int) $routeRoom->id;
        }

        return null;
    }
}
