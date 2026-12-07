<?php

declare(strict_types=1);

namespace App\Models\Logistik;

use App\Models\Room;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LogDocumentSequence extends Model
{
    protected $table = 'log_document_sequences';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'room_id',
        'type',
        'year',
        'last_number',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'last_number' => 'integer',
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
