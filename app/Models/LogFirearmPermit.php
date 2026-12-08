<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class LogFirearmPermit extends Model
{
    use Auditable;
    use SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'room_id',
        'log_firearm_id',
        'uploaded_by',
        'permit_type',
        'permit_number',
        'holder_name',
        'holder_nrp',
        'holder_rank',
        'issued_date',
        'expired_date',
        'scan_path',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'issued_date' => 'date',
            'expired_date' => 'date',
        ];
    }

    public function isExpired(): bool
    {
        return $this->expired_date->lt(today());
    }

    public function isExpiringSoon(): bool
    {
        return ! $this->isExpired() && $this->expired_date->lte(today()->addDays(30));
    }

    public function daysRemaining(): int
    {
        return (int) today()->diffInDays($this->expired_date, false);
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
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
