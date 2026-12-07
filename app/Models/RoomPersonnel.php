<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RoomPersonnel extends Model
{
    use Auditable;

    protected $table = 'room_personnel';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'room_id',
        'nama',
        'pangkat',
        'nrp',
        'jabatan',
        'penugasan',
        'source_group',
        'tmt_jabatan',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tmt_jabatan' => 'date',
        ];
    }

    public function liveTenureLabel(): ?string
    {
        if ($this->tmt_jabatan === null) {
            return null;
        }

        $today = now('Asia/Jakarta')->startOfDay();
        if ($this->tmt_jabatan->gt($today)) {
            return '0 Tahun 0 Bulan 0 Hari';
        }

        $diff = $this->tmt_jabatan->diff($today);

        return sprintf('%d Tahun %d Bulan %d Hari', $diff->y, $diff->m, $diff->d);
    }

    /**
     * @return BelongsTo<Room, $this>
     */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }
}
