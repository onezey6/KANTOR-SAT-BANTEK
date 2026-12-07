<?php

declare(strict_types=1);

namespace App\Models\Logistik;

use App\Enums\Logistik\ItemCondition;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LogLoanItem extends Model
{
    protected $table = 'log_loan_items';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'loan_id',
        'item_id',
        'qty',
        'qty_returned',
        'condition_out',
        'condition_in',
        'damage_note',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'qty' => 'integer',
            'qty_returned' => 'integer',
            'condition_out' => ItemCondition::class,
            'condition_in' => ItemCondition::class,
        ];
    }

    /**
     * @return BelongsTo<LogLoan, $this>
     */
    public function loan(): BelongsTo
    {
        return $this->belongsTo(LogLoan::class, 'loan_id');
    }

    /**
     * @return BelongsTo<LogItem, $this>
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(LogItem::class, 'item_id');
    }

    /**
     * @return HasMany<LogLoanItemAccessory, $this>
     */
    public function accessories(): HasMany
    {
        return $this->hasMany(LogLoanItemAccessory::class, 'loan_item_id');
    }
}
