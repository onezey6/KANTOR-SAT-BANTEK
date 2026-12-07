<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RoomImportRow extends Model
{
    protected $table = 'room_import_rows';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'batch_id',
        'room_id',
        'row_index',
        'data',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'row_index' => 'integer',
            'data' => 'array',
        ];
    }

    /**
     * @return BelongsTo<RoomImportBatch, $this>
     */
    public function batch(): BelongsTo
    {
        return $this->belongsTo(RoomImportBatch::class, 'batch_id');
    }
}
