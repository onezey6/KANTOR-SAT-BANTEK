<?php

declare(strict_types=1);

namespace App\Models\Pid;

use App\Models\Concerns\Auditable;
use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PidContent extends Model
{
    use Auditable;

    protected $table = 'pid_contents';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'room_id',
        'user_id',
        'category',
        'activity_type',
        'title',
        'event_date',
        'location',
        'pic_name',
        'media_type',
        'status',
        'file_path',
        'original_name',
        'mime_type',
        'file_size',
        'description',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'event_date' => 'date',
            'file_size' => 'integer',
        ];
    }

    public function categoryLabel(): string
    {
        return match ($this->category) {
            'dokumentasi' => 'Dokumentasi Kegiatan',
            'rilis_media' => 'Rilis Media & Humas',
            'informasi_publik' => 'Informasi Publik (PPID)',
            'permohonan_info' => 'Permohonan Informasi',
            default => 'Fungsi Umum PID',
        };
    }

    public function isPreviewableImage(): bool
    {
        return str_starts_with((string) $this->mime_type, 'image/');
    }

    public function isPreviewableVideo(): bool
    {
        return str_starts_with((string) $this->mime_type, 'video/');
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
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
