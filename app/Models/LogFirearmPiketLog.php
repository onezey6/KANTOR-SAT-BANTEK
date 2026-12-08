<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class LogFirearmPiketLog extends Model
{
    use Auditable;
    use SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'room_id',
        'log_firearm_id',
        'handled_by',
        'borrower_name',
        'borrower_nrp',
        'borrower_rank',
        'duty_post',
        'ammo_out',
        'ammo_returned',
        'checked_out_at',
        'returned_at',
        'return_condition',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ammo_out' => 'integer',
            'ammo_returned' => 'integer',
            'checked_out_at' => 'datetime',
            'returned_at' => 'datetime',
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
    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }
}
