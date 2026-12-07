<?php

declare(strict_types=1);

namespace App\Models\Logistik;

use App\Models\Concerns\Auditable;
use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LogStockMovement extends Model
{
    use Auditable;

    protected $table = 'log_stock_movements';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'room_id',
        'log_item_id',
        'user_id',
        'reference_no',
        'movement_type',
        'quantity',
        'stock_before',
        'stock_after',
        'source_destination',
        'partner_name',
        'scan_method',
        'notes',
        'shift_label',
        'shift_due_at',
        'scanned_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'stock_before' => 'integer',
            'stock_after' => 'integer',
            'shift_due_at' => 'datetime',
            'scanned_at' => 'datetime',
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
     * @return BelongsTo<LogItem, $this>
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(LogItem::class, 'log_item_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
