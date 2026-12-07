<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RenBudgetRealization extends Model
{
    use Auditable;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'room_id',
        'created_by',
        'fiscal_year',
        'month',
        'title',
        'pagu_amount',
        'realization_amount',
        'emonev_status',
        'pasgegana_submitted',
        'sakti_revision_code',
        'sakti_revision_notes',
        'file_path',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fiscal_year' => 'integer',
            'month' => 'integer',
            'pagu_amount' => 'integer',
            'realization_amount' => 'integer',
            'pasgegana_submitted' => 'boolean',
        ];
    }

    public function percentage(): float
    {
        if ($this->pagu_amount <= 0) {
            return 0.0;
        }

        return round(($this->realization_amount / $this->pagu_amount) * 100, 1);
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
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
