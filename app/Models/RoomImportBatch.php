<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RoomImportBatch extends Model
{
    use Auditable;

    protected $table = 'room_import_batches';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'room_id',
        'user_id',
        'title',
        'original_filename',
        'file_type',
        'target_module',
        'headers',
        'row_count',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'headers' => 'array',
            'row_count' => 'integer',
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
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<RoomImportRow, $this>
     */
    public function rows(): HasMany
    {
        return $this->hasMany(RoomImportRow::class, 'batch_id')->orderBy('row_index');
    }
}
