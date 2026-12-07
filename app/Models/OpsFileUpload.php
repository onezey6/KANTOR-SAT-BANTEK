<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OpsFileUpload extends Model
{
    use Auditable;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'room_id',
        'uploaded_by',
        'file_category',
        'document_date',
        'title',
        'personnel_source',
        'file_path',
        'original_name',
        'file_type',
        'file_size',
        'is_verified_stored',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'document_date' => 'date',
            'file_size' => 'integer',
            'is_verified_stored' => 'boolean',
        ];
    }

    public function formattedSize(): string
    {
        if ($this->file_size >= 1048576) {
            return number_format($this->file_size / 1048576, 2).' MB';
        }

        return number_format(max(1, $this->file_size) / 1024, 1).' KB';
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
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
