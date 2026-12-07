<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LogFirearmStockCheck extends Model
{
    use Auditable;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'room_id',
        'checked_by',
        'check_date',
        'total_registered',
        'in_vault_count',
        'on_duty_count',
        'damaged_count',
        'ammo_physical_count',
        'lock_seal_ok',
        'cctv_alarm_ok',
        'humidity_ok',
        'findings',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'check_date' => 'date',
            'total_registered' => 'integer',
            'in_vault_count' => 'integer',
            'on_duty_count' => 'integer',
            'damaged_count' => 'integer',
            'ammo_physical_count' => 'integer',
            'lock_seal_ok' => 'boolean',
            'cctv_alarm_ok' => 'boolean',
            'humidity_ok' => 'boolean',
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
    public function inspector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_by');
    }
}
