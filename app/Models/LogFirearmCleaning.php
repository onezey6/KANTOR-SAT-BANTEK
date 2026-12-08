<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class LogFirearmCleaning extends Model
{
    use Auditable;
    use SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'room_id',
        'log_firearm_id',
        'cleaned_by_user_id',
        'cleaned_at',
        'technician_name',
        'maintenance_type',
        'condition_after',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'cleaned_at' => 'datetime',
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
     * @return BelongsTo<LogFirearm, $this>
     */
    public function firearm(): BelongsTo
    {
        return $this->belongsTo(LogFirearm::class, 'log_firearm_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function operator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cleaned_by_user_id');
    }
}
