<?php

declare(strict_types=1);

namespace App\Models\Pid;

use App\Models\Concerns\Auditable;
use App\Models\Room;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PidSocialAccount extends Model
{
    use Auditable;

    protected $table = 'pid_social_accounts';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'room_id',
        'platform',
        'account_name',
        'handle',
        'status',
        'api_token',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'api_token' => 'encrypted',
        ];
    }

    public function platformLabel(): string
    {
        return match ($this->platform) {
            'tiktok' => 'TikTok',
            'instagram' => 'Instagram',
            'whatsapp' => 'WhatsApp',
            'youtube' => 'YouTube',
            'facebook' => 'Facebook',
            'x' => 'X (Twitter)',
            default => strtoupper($this->platform),
        };
    }

    /**
     * @return BelongsTo<Room, $this>
     */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }
}
