<?php

declare(strict_types=1);

namespace App\Models\Logistik;

use App\Models\Room;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LogSetting extends Model
{
    protected $table = 'log_settings';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'room_id',
        'key',
        'value',
    ];

    public static function getValue(int $roomId, string $key, ?string $default = null): ?string
    {
        $row = static::query()
            ->where('room_id', $roomId)
            ->where('key', $key)
            ->first();

        return $row?->value ?? $default;
    }

    public static function setValue(int $roomId, string $key, ?string $value): void
    {
        static::query()->updateOrCreate(
            ['room_id' => $roomId, 'key' => $key],
            ['value' => $value],
        );
    }

    /**
     * @return BelongsTo<Room, $this>
     */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }
}
