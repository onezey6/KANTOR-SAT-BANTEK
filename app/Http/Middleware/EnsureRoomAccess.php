<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\Room;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class EnsureRoomAccess
{
    /**
     * Allow super_admin into all rooms; lock room users strictly to their own room slug.
     */
    public function handle(Request $request, Closure $next, ?string $expectedSlug = null): Response
    {
        /** @var User|null $user */
        $user = $request->user();

        abort_if($user === null || ! $user->is_active, 403, 'Akses Ditolak: Akun tidak aktif atau belum terautentikasi.');

        abort_if(
            $user->isModuleOnly(),
            403,
            'Akses Ditolak: Akun khusus Menu Modul tidak diperbolehkan mengakses ruangan operasional.'
        );

        $routeRoom = $request->route('room');
        $room = null;

        if ($routeRoom instanceof Room) {
            $room = $routeRoom;
        } elseif (is_string($routeRoom) && $routeRoom !== '') {
            $room = Room::query()->where('slug', $routeRoom)->firstOrFail();
        }

        if ($expectedSlug !== null) {
            if ($room !== null) {
                abort_if($room->slug !== $expectedSlug, 403, 'Akses Ditolak: Ketidakcocokan identitas ruangan.');
            } else {
                $room = Room::query()->where('slug', $expectedSlug)->firstOrFail();
            }
        }

        abort_if($room === null, 404, 'Ruangan tidak ditemukan.');

        if (! $user->isSuperAdmin()) {
            $user->loadMissing('room');

            abort_if(
                ! $room->is_active
                || $user->room === null
                || $user->room->slug !== $room->slug
                || (int) $user->room_id !== (int) $room->id,
                403,
                'Akses Ditolak: Anda hanya diizinkan mengakses ruangan tugas Anda.'
            );
        }

        $request->attributes->set('currentRoom', $room);
        View::share('currentRoom', $room);

        return $next($request);
    }
}
