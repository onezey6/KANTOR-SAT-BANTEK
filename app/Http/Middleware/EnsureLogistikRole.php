<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Enums\Logistik\LogistikRole;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureLogistikRole
{
    /**
     * Enforce granular Logistik sub-roles inside Ruang Logistik without breaking 9-room isolation.
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        /** @var User|null $user */
        $user = $request->user();

        abort_if($user === null || ! $user->is_active, 403, 'Akses Ditolak: Pengguna tidak aktif.');

        if ($user->isSuperAdmin()) {
            return $next($request);
        }

        $effectiveRole = $user->effectiveLogistikRole();
        $allowedRoles = array_values(array_filter(array_map(
            fn (string $role): ?LogistikRole => LogistikRole::tryFrom($role),
            $roles,
        )));

        abort_if(
            $effectiveRole === null || ($allowedRoles !== [] && ! in_array($effectiveRole, $allowedRoles, true)),
            403,
            'Akses Ditolak: Peran Logistik Anda tidak memiliki izin untuk aksi ini.'
        );

        return $next($request);
    }
}
