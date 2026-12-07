<?php

declare(strict_types=1);

namespace App\Models\Logistik;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LogItemPhoto extends Model
{
    protected $table = 'log_item_photos';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'item_id',
        'path',
        'caption',
        'is_primary',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_primary' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<LogItem, $this>
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(LogItem::class, 'item_id');
    }
}
