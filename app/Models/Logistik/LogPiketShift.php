<?php

declare(strict_types=1);

namespace App\Models\Logistik;

use App\Enums\Logistik\PiketShiftStatus;
use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LogPiketShift extends Model
{
    protected $table = 'log_piket_shifts';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'room_id',
        'user_id',
        'started_at',
        'ended_at',
        'status',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => PiketShiftStatus::class,
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
        ];
    }

    /**
     * @param  Builder<LogPiketShift>  $query
     * @return Builder<LogPiketShift>
     */
    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('status', PiketShiftStatus::Buka->value);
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
    public function operator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return HasMany<LogGateScan, $this>
     */
    public function scans(): HasMany
    {
        return $this->hasMany(LogGateScan::class, 'piket_shift_id');
    }
}
