<?php

declare(strict_types=1);

namespace App\Models\Logistik;

use App\Enums\Logistik\ScanDirection;
use App\Models\Concerns\Auditable;
use App\Models\Room;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LogKiosDevice extends Model
{
    use Auditable;

    protected $table = 'log_kios_devices';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'room_id',
        'name',
        'direction',
        'token',
        'location_id',
        'camera_device_id',
        'camera_label',
        'is_active',
        'last_seen_at',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'direction' => ScanDirection::class,
            'is_active' => 'boolean',
            'last_seen_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'token';
    }

    /**
     * @return BelongsTo<Room, $this>
     */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    /**
     * @return BelongsTo<LogLocation, $this>
     */
    public function location(): BelongsTo
    {
        return $this->belongsTo(LogLocation::class, 'location_id');
    }

    /**
     * @return HasMany<LogGateScan, $this>
     */
    public function scans(): HasMany
    {
        return $this->hasMany(LogGateScan::class, 'kios_device_id');
    }
}
