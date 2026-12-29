<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Logistik\LogistikRole;
use App\Models\Logistik\LogLocation;
use App\Models\Sdm\SdmPersonnel;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_SUPER_ADMIN = 'super_admin';

    public const ROLE_ADMIN_RUANG = 'admin_ruang';

    public const ROLE_STAF = 'staf';

    public const ROLE_MODUL = 'modul';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'room_id',
        'sdm_personnel_id',
        'name',
        'username',
        'email',
        'password',
        'role',
        'logistik_role',
        'badge_code',
        'face_descriptor',
        'face_photo_path',
        'face_enrolled_at',
        'rank_name',
        'position',
        'unit',
        'nip',
        'is_active',
        'last_login_at',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'is_active' => 'boolean',
            'password' => 'hashed',
            'logistik_role' => LogistikRole::class,
            'face_descriptor' => 'array',
            'face_enrolled_at' => 'datetime',
        ];
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === self::ROLE_SUPER_ADMIN;
    }

    public function isModuleOnly(): bool
    {
        return $this->role === self::ROLE_MODUL;
    }

    /**
     * Exclude module-only SDM accounts from internal room operational queries.
     *
     * @param  Builder<User>  $query
     * @return Builder<User>
     */
    public function scopeCommandUsers(Builder $query): Builder
    {
        return $query->where('role', '!=', self::ROLE_MODUL);
    }

    public function canAccessRoom(Room $room): bool
    {
        if ($this->isModuleOnly()) {
            return false;
        }

        if ($this->isSuperAdmin()) {
            return true;
        }

        return $this->room_id !== null && (int) $this->room_id === (int) $room->id;
    }

    /**
     * Resolve effective Logistik sub-role while keeping 9-room RBAC intact.
     */
    public function effectiveLogistikRole(): ?LogistikRole
    {
        if ($this->isModuleOnly()) {
            return null;
        }

        if ($this->isSuperAdmin()) {
            return LogistikRole::Admin;
        }

        if ($this->logistik_role !== null) {
            return $this->logistik_role;
        }

        if ($this->role === self::ROLE_ADMIN_RUANG) {
            return LogistikRole::Admin;
        }

        if ($this->role === self::ROLE_STAF) {
            return LogistikRole::Peminjam;
        }

        return null;
    }

    public function hasLogistikRole(LogistikRole ...$roles): bool
    {
        $effective = $this->effectiveLogistikRole();

        return $effective !== null && in_array($effective, $roles, true);
    }

    public function displayName(): string
    {
        return trim(($this->rank_name ? $this->rank_name.' ' : '').$this->name);
    }

    public function hasFace(): bool
    {
        return is_array($this->face_descriptor)
            && count($this->face_descriptor) === 128;
    }

    public function facePhotoUrl(): ?string
    {
        return $this->face_photo_path ? route('rooms.logistik.faces.photo', $this) : null;
    }

    /**
     * @return BelongsTo<Room, $this>
     */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    /**
     * @return BelongsTo<SdmPersonnel, $this>
     */
    public function sdmPersonnel(): BelongsTo
    {
        return $this->belongsTo(SdmPersonnel::class, 'sdm_personnel_id');
    }

    /**
     * @return HasMany<Document, $this>
     */
    public function uploadedDocuments(): HasMany
    {
        return $this->hasMany(Document::class, 'uploaded_by');
    }

    /**
     * @return HasMany<RoomActivity, $this>
     */
    public function createdActivities(): HasMany
    {
        return $this->hasMany(RoomActivity::class, 'created_by');
    }

    /**
     * @return HasMany<ActivityLog, $this>
     */
    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }

    /**
     * @return HasMany<LogLocation, $this>
     */
    public function logistikLocations(): HasMany
    {
        return $this->hasMany(LogLocation::class, 'pic_user_id');
    }
}
