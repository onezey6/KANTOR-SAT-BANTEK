<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSuperAdmin
{
    /**
     * Allow access exclusively to active super_admin accounts.
     */
    public function handle(Request $request, Closure $next): Response
    {
        /** @var User|null $user */
        $user = $request->user();

        abort_if(
            $user === null || ! $user->is_active || ! $user->isSuperAdmin(),
            403,
            'Akses Ditolak: Halaman ini khusus Super Admin Komando.'
        );

        return $next($request);
    }
}
