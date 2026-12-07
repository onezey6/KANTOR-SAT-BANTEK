<?php

declare(strict_types=1);

namespace App\Models\Logistik;

use App\Models\Concerns\Auditable;
use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LogItemCustodyLog extends Model
{
    use Auditable;

    protected $table = 'log_item_custody_logs';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'room_id',
        'item_id',
        'changed_by',
        'previous_holder',
        'new_holder',
        'previous_deployment',
        'new_deployment',
        'note',
        'changed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'changed_at' => 'datetime',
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
        return $this->belongsTo(LogItem::class, 'item_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
