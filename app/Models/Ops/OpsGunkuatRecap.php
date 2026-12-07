<?php

declare(strict_types=1);

namespace App\Models\Ops;

use App\Models\Room;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OpsGunkuatRecap extends Model
{
    protected $table = 'ops_gunkuat_recaps';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'room_id',
        'sort_order',
        'kode',
        'rincian',
        'jumlah',
        'anggota',
        'pns',
        'is_header',
        'tanggal_rekap',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'jumlah' => 'integer',
            'anggota' => 'integer',
            'pns' => 'integer',
            'is_header' => 'boolean',
            'tanggal_rekap' => 'date',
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
