<?php

declare(strict_types=1);

namespace App\Models\Ops;

use App\Models\Concerns\Auditable;
use App\Models\Room;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OpsNominatifPersonnel extends Model
{
    use Auditable;

    protected $table = 'ops_nominatif_personnel';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'room_id',
        'no_global',
        'no_sub',
        'kelompok_penugasan',
        'nama',
        'pangkat',
        'nrp',
        'jabatan_struktural',
        'penugasan',
        'keterangan',
        'tanggal_nominatif',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'no_global' => 'integer',
            'no_sub' => 'integer',
            'tanggal_nominatif' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Room, $this>
     */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }
}
