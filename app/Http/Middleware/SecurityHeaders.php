<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    /**
     * Attach baseline defensive HTTP headers on web responses.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $cameraPolicy = $request->is(
            'ruang/logistik/scan-barcode*',
            'ruang/logistik/kios*',
            'ruang/logistik/wajah*',
            'ruang/logistik/perangkat-kios*'
        ) ? 'camera=(self)' : 'camera=()';

        $response->headers->set('Permissions-Policy', "{$cameraPolicy}, microphone=(), geolocation=()");

        return $response;
    }
}
