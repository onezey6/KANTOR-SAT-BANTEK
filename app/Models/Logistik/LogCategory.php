<?php

declare(strict_types=1);

namespace App\Models\Logistik;

use App\Models\Concerns\Auditable;
use App\Models\Room;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LogCategory extends Model
{
    use Auditable;

    protected $table = 'log_categories';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'room_id',
        'code',
        'name',
        'is_serialized',
        'needs_maintenance',
        'description',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_serialized' => 'boolean',
            'needs_maintenance' => 'boolean',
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
     * @return HasMany<LogItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(LogItem::class, 'category_id');
    }
}
