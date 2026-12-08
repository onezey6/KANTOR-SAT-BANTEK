<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class LogFirearm extends Model
{
    use Auditable;
    use SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'room_id',
        'serial_number',
        'firearm_type',
        'caliber',
        'condition',
        'status',
        'ammo_stock',
        'rack_location',
        'last_cleaned_at',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ammo_stock' => 'integer',
            'last_cleaned_at' => 'datetime',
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
     * @return HasMany<LogFirearmPiketLog, $this>
     */
    public function piketLogs(): HasMany
    {
        return $this->hasMany(LogFirearmPiketLog::class);
    }

    /**
     * @return HasMany<LogFirearmPermit, $this>
     */
    public function permits(): HasMany
    {
        return $this->hasMany(LogFirearmPermit::class);
    }

    /**
     * @return HasMany<LogFirearmCleaning, $this>
     */
    public function cleanings(): HasMany
    {
        return $this->hasMany(LogFirearmCleaning::class);
    }
}
