<?php

declare(strict_types=1);

namespace App\Models\Logistik;

use App\Enums\Logistik\LocationType;
use App\Models\Concerns\Auditable;
use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LogLocation extends Model
{
    use Auditable;

    protected $table = 'log_locations';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'room_id',
        'code',
        'name',
        'type',
        'pic_user_id',
        'is_restricted',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => LocationType::class,
            'is_restricted' => 'boolean',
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
    public function pic(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pic_user_id');
    }

    /**
     * @return HasMany<LogItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(LogItem::class, 'location_id');
    }
}
