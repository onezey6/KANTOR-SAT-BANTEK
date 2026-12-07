<?php

declare(strict_types=1);

namespace App\Models\Logistik;

use App\Enums\Logistik\BaDocumentStatus;
use App\Enums\Logistik\BaDocumentType;
use App\Models\Concerns\Auditable;
use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LogBaDocument extends Model
{
    use Auditable;

    protected $table = 'log_ba_documents';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'room_id',
        'type',
        'number',
        'year',
        'sequence',
        'loan_id',
        'subject_user_id',
        'issued_by',
        'issued_at',
        'valid_until',
        'status',
        'content_snapshot',
        'pdf_path',
        'signed_copy_path',
        'verification_code',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => BaDocumentType::class,
            'status' => BaDocumentStatus::class,
            'year' => 'integer',
            'sequence' => 'integer',
            'issued_at' => 'datetime',
            'valid_until' => 'date',
            'content_snapshot' => 'array',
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
     * @return BelongsTo<LogLoan, $this>
     */
    public function loan(): BelongsTo
    {
        return $this->belongsTo(LogLoan::class, 'loan_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(User::class, 'subject_user_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }
}
