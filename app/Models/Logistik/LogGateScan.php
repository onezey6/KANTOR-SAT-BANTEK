<?php

declare(strict_types=1);

namespace App\Models\Logistik;

use App\Enums\Logistik\FaceResult;
use App\Enums\Logistik\GateScanKind;
use App\Enums\Logistik\GateScanResult;
use App\Enums\Logistik\ScanDirection;
use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LogGateScan extends Model
{
    protected $table = 'log_gate_scans';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'room_id',
        'piket_shift_id',
        'kios_device_id',
        'operator_user_id',
        'loan_id',
        'loan_item_id',
        'item_id',
        'user_id',
        'document_id',
        'direction',
        'kind',
        'result',
        'raw_code',
        'message',
        'face_result',
        'face_distance',
        'face_score',
        'photo_path',
        'photo_sha256',
        'photo_mime',
        'photo_bytes',
        'scanned_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'direction' => ScanDirection::class,
            'kind' => GateScanKind::class,
            'result' => GateScanResult::class,
            'face_result' => FaceResult::class,
            'face_distance' => 'float',
            'face_score' => 'float',
            'photo_bytes' => 'integer',
            'scanned_at' => 'datetime',
        ];
    }

    public function hasPhoto(): bool
    {
        return $this->photo_path !== null && $this->photo_path !== '';
    }

    /**
     * @return BelongsTo<Room, $this>
     */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    /**
     * @return BelongsTo<LogPiketShift, $this>
     */
    public function shift(): BelongsTo
    {
        return $this->belongsTo(LogPiketShift::class, 'piket_shift_id');
    }

    /**
     * @return BelongsTo<LogKiosDevice, $this>
     */
    public function device(): BelongsTo
    {
        return $this->belongsTo(LogKiosDevice::class, 'kios_device_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function operator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'operator_user_id');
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
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return BelongsTo<LogBaDocument, $this>
     */
    public function document(): BelongsTo
    {
        return $this->belongsTo(LogBaDocument::class, 'document_id');
    }
}
