<?php

declare(strict_types=1);

namespace App\Http\Controllers\Concerns;

use App\Models\Room;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

trait ResolvesCurrentRoom
{
    protected function resolveRoom(Request $request, string $slug): Room
    {
        $room = $request->attributes->get('currentRoom');
        if ($room instanceof Room && $room->slug === $slug) {
            return $room;
        }

        return Room::query()->where('slug', $slug)->firstOrFail();
    }

    protected function assertRoomOwnership(Room $room, Model $record): void
    {
        abort_if(
            (int) $record->getAttribute('room_id') !== (int) $room->id,
            403,
            'Akses Ditolak (Anti-IDOR): Objek data ini bukan milik ruangan Anda.'
        );
    }
}
