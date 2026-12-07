<?php

declare(strict_types=1);

namespace App\Models\Pid;

use App\Models\Concerns\Auditable;
use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PidSocialPost extends Model
{
    use Auditable;

    protected $table = 'pid_social_posts';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'room_id',
        'user_id',
        'pid_content_id',
        'social_account_id',
        'platform',
        'caption',
        'hashtags',
        'status',
        'post_url',
        'published_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
        ];
    }

    public function fullCaption(): string
    {
        $tags = trim((string) $this->hashtags);

        return $tags !== '' ? trim($this->caption)."\n\n".$tags : trim($this->caption);
    }

    public function uploadDestinationUrl(): string
    {
        $encodedText = rawurlencode($this->fullCaption());

        return match ($this->platform) {
            'whatsapp' => 'https://wa.me/?text='.$encodedText,
            'tiktok' => 'https://www.tiktok.com/tiktokstudio/upload',
            'instagram' => 'https://www.instagram.com/',
            'youtube' => 'https://studio.youtube.com/',
            'facebook' => 'https://www.facebook.com/',
            'x' => 'https://x.com/intent/tweet?text='.$encodedText,
            default => 'https://www.instagram.com/',
        };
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

    /**
     * @return BelongsTo<PidContent, $this>
     */
    public function content(): BelongsTo
    {
        return $this->belongsTo(PidContent::class, 'pid_content_id');
    }

    /**
     * @return BelongsTo<PidSocialAccount, $this>
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(PidSocialAccount::class, 'social_account_id');
    }
}
