<?php

declare(strict_types=1);

namespace App\Models\Logistik;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LogLoanItemAccessory extends Model
{
    protected $table = 'log_loan_item_accessories';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'loan_item_id',
        'name',
        'qty_out',
        'qty_in',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'qty_out' => 'integer',
            'qty_in' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<LogLoanItem, $this>
     */
    public function loanItem(): BelongsTo
    {
        return $this->belongsTo(LogLoanItem::class, 'loan_item_id');
    }
}
