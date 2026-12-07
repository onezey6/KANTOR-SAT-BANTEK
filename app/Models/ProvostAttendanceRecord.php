<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProvostAttendanceRecord extends Model
{
    use Auditable;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'room_id',
        'created_by',
        'year',
        'month',
        'member_name',
        'member_nrp',
        'rank',
        'present_days',
        'leave_days',
        'sick_days',
        'absent_days',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'month' => 'integer',
            'present_days' => 'integer',
            'leave_days' => 'integer',
            'sick_days' => 'integer',
            'absent_days' => 'integer',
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
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
