<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class LearningModule extends Model
{
    use HasFactory, SoftDeletes;

    public const VISIBILITY_ALL_PERSONNEL = 'all_personnel';

    public const VISIBILITY_ROOM_ONLY = 'room_only';

    public const BIDANG_DEN_BANG = 'Den Bang';

    public const BIDANG_DEN_BANTIS = 'Den Bantis';

    public const BIDANG_PERATURAN = 'Peraturan';

    /**
     * @var array<string, string>
     */
    public const BIDANG_OPTIONS = [
        self::BIDANG_DEN_BANG => 'Detasemen Pengembangan (Den Bang)',
        self::BIDANG_DEN_BANTIS => 'Detasemen Bantuan Teknis (Den Bantis)',
        self::BIDANG_PERATURAN => 'Peraturan, Perkap & SOP',
    ];

    /**
     * @var list<string>
     */
    public const CATEGORIES = [
        'Teknis Bantek',
        'SOP & Prosedur',
        'Senpi & Logistik',
        'Operasional',
        'Pembinaan & Disiplin',
        'Administrasi & Umum',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'room_id',
        'uploaded_by',
        'title',
        'slug',
        'category',
        'bidang',
        'folder_name',
        'summary',
        'description',
        'file_path',
        'original_name',
        'file_type',
        'file_size',
        'visibility',
        'is_published',
        'download_count',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'file_size' => 'integer',
            'download_count' => 'integer',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function downloads(): HasMany
    {
        return $this->hasMany(LearningModuleDownload::class);
    }

    /**
     * Scope modules visible to an authenticated personnel account.
     */
    public function scopeAccessibleBy(Builder $query, User $user): Builder
    {
        if ($user->isSuperAdmin()) {
            return $query;
        }

        return $query->where('is_published', true)
            ->where(function (Builder $sub) use ($user): void {
                $sub->where('visibility', self::VISIBILITY_ALL_PERSONNEL);

                if ($user->room_id !== null) {
                    $sub->orWhere(function (Builder $roomSub) use ($user): void {
                        $roomSub->where('visibility', self::VISIBILITY_ROOM_ONLY)
                            ->where('room_id', $user->room_id);
                    });
                }
            });
    }

    public function canBeAccessedBy(User $user): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if (! $this->is_published) {
            return $this->canBeManagedBy($user);
        }

        if ($this->visibility === self::VISIBILITY_ALL_PERSONNEL) {
            return true;
        }

        return $this->room_id !== null
            && $user->room_id !== null
            && (int) $this->room_id === (int) $user->room_id;
    }

    public function canBeManagedBy(User $user): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if ($user->role !== User::ROLE_ADMIN_RUANG) {
            return false;
        }

        return $this->room_id !== null
            && $user->room_id !== null
            && (int) $this->room_id === (int) $user->room_id;
    }

    public function isPdf(): bool
    {
        return strtolower($this->file_type) === 'pdf';
    }

    public function formattedFileSize(): string
    {
        $bytes = (int) $this->file_size;

        if ($bytes >= 1073741824) {
            return number_format($bytes / 1073741824, 2).' GB';
        }

        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2).' MB';
        }

        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 1).' KB';
        }

        return $bytes.' B';
    }
}
