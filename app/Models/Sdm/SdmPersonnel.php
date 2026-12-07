<?php

declare(strict_types=1);

namespace App\Models\Sdm;

use App\Models\Concerns\Auditable;
use App\Models\Room;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SdmPersonnel extends Model
{
    use Auditable;

    protected $table = 'sdm_personnel';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'room_id',
        'sort_order',
        'name',
        'rank',
        'nrp',
        'position',
        'tmt_jabatan',
        'base_position',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'tmt_jabatan' => 'date',
        ];
    }

    public function cleanPosition(): string
    {
        if ($this->base_position !== null && $this->base_position !== '') {
            return $this->base_position;
        }

        return trim((string) preg_replace('/\s*\(\d+\s+Tahun\s+\d+\s+Bulan\s+\d+\s+Hari\)\s*$/i', '', $this->position));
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
