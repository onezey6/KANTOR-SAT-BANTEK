<?php

declare(strict_types=1);

namespace App\Models\Logistik;

use App\Enums\Logistik\ItemCondition;
use App\Enums\Logistik\ItemStatus;
use App\Models\Concerns\Auditable;
use App\Models\Room;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class LogItem extends Model
{
    use Auditable, SoftDeletes;

    protected $table = 'log_items';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'room_id',
        'category_id',
        'location_id',
        'code',
        'barcode',
        'name',
        'brand',
        'model',
        'weapon_group',
        'serial_number',
        'registration_number',
        'holder_name',
        'holder_rank',
        'holder_nrp',
        'holder_unit',
        'deployment_status',
        'inspection_note',
        'year',
        'acquisition_date',
        'acquisition_price',
        'condition',
        'status',
        'quantity',
        'min_quantity',
        'image_path',
        'metadata',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'condition' => ItemCondition::class,
            'status' => ItemStatus::class,
            'year' => 'integer',
            'acquisition_date' => 'date',
            'acquisition_price' => 'integer',
            'quantity' => 'integer',
            'min_quantity' => 'integer',
            'metadata' => 'array',
        ];
    }

    public function isLowStock(): bool
    {
        if ($this->category?->is_serialized) {
            return false;
        }

        return $this->quantity <= $this->min_quantity;
    }

    public function photoUrl(): ?string
    {
        if ($this->image_path === null || $this->image_path === '') {
            return null;
        }

        return route('rooms.logistik.items.photo', $this);
    }

    /**
     * @return BelongsTo<Room, $this>
     */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    /**
     * @return BelongsTo<LogCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(LogCategory::class, 'category_id');
    }

    /**
     * @return BelongsTo<LogLocation, $this>
     */
    public function location(): BelongsTo
    {
        return $this->belongsTo(LogLocation::class, 'location_id');
    }

    /**
     * @return HasMany<LogItemPhoto, $this>
     */
    public function photos(): HasMany
    {
        return $this->hasMany(LogItemPhoto::class, 'item_id');
    }

    /**
     * @return HasMany<LogLoanItem, $this>
     */
    public function loanItems(): HasMany
    {
        return $this->hasMany(LogLoanItem::class, 'item_id');
    }

    /**
     * @return HasMany<LogStockMovement, $this>
     */
    public function stockMovements(): HasMany
    {
        return $this->hasMany(LogStockMovement::class, 'log_item_id');
    }

    /**
     * @return HasMany<LogItemCustodyLog, $this>
     */
    public function custodyLogs(): HasMany
    {
        return $this->hasMany(LogItemCustodyLog::class, 'item_id')->latest('changed_at');
    }

    public function holderLabel(): ?string
    {
        if (! $this->holder_name) {
            return null;
        }

        $base = trim(($this->holder_rank ? $this->holder_rank.' ' : '').$this->holder_name);

        return $this->holder_nrp ? $base.' (NRP '.$this->holder_nrp.')' : $base;
    }
}
