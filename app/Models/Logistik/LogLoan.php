<?php

declare(strict_types=1);

namespace App\Models\Logistik;

use App\Enums\Logistik\LoanStatus;
use App\Enums\Logistik\LoanType;
use App\Models\Concerns\Auditable;
use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class LogLoan extends Model
{
    use Auditable, SoftDeletes;

    protected $table = 'log_loans';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'room_id',
        'code',
        'loan_type',
        'borrower_user_id',
        'approved_by',
        'destination',
        'purpose',
        'start_date',
        'due_date',
        'requested_at',
        'approved_at',
        'returned_at',
        'status',
        'rejected_reason',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'loan_type' => LoanType::class,
            'status' => LoanStatus::class,
            'start_date' => 'date',
            'due_date' => 'date',
            'requested_at' => 'datetime',
            'approved_at' => 'datetime',
            'returned_at' => 'datetime',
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
    public function borrower(): BelongsTo
    {
        return $this->belongsTo(User::class, 'borrower_user_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * @return HasMany<LogLoanItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(LogLoanItem::class, 'loan_id');
    }

    /**
     * @return HasMany<LogBaDocument, $this>
     */
    public function documents(): HasMany
    {
        return $this->hasMany(LogBaDocument::class, 'loan_id');
    }
}
