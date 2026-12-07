<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class YanmaVehicle extends Model
{
    use Auditable;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'room_id',
        'created_by',
        'vehicle_plate',
        'vehicle_name',
        'vehicle_type',
        'service_purpose',
        'driver_name',
        'condition_status',
        'last_maintenance_date',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'last_maintenance_date' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Room, $this>
     */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
