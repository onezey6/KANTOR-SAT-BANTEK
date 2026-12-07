<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(Request $request): View|RedirectResponse
    {
        /** @var User|null $user */
        $user = $request->user();
        if ($user !== null) {
            $redirectResponse = $this->redirectAuthenticatedUser($user);

            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => true,
                    'redirect' => $redirectResponse->getTargetUrl(),
                    'user' => $user->name,
                ]);
            }

            return $redirectResponse;
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse|JsonResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string', 'max:60'],
            'password' => ['required', 'string'],
        ]);

        $throttleKey = Str::transliterate(Str::lower($credentials['username']).'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'username' => sprintf('Terlalu banyak percobaan login. Silakan coba lagi dalam %d detik.', $seconds),
            ]);
        }

        if (! Auth::attempt([
            'username' => $credentials['username'],
            'password' => $credentials['password'],
            'is_active' => true,
        ], $request->boolean('remember'))) {
            RateLimiter::hit($throttleKey, 60);

            throw ValidationException::withMessages([
                'username' => 'Username atau kata sandi tidak valid, atau akun dinonaktifkan.',
            ]);
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();

        /** @var User $user */
        $user = Auth::user();
        $user->load('room');

        if (! $user->isSuperAdmin() && ($user->room === null || ! $user->room->is_active)) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            throw ValidationException::withMessages([
                'username' => 'Ruangan penugasan akun ini belum aktif atau belum ditetapkan.',
            ]);
        }

        $user->forceFill(['last_login_at' => now()])->saveQuietly();

        AuditLogger::log(
            action: 'login',
            tableName: 'users',
            recordId: $user->id,
            description: sprintf('Login berhasil ke Sistem Komando oleh %s (%s)', $user->name, $user->username),
            roomId: $user->room_id,
            user: $user,
        );

        $redirectResponse = $this->redirectAuthenticatedUser($user);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'redirect' => $redirectResponse->getTargetUrl(),
                'user' => $user->name,
            ]);
        }

        return $redirectResponse;
    }

    public function logout(Request $request): RedirectResponse
    {
        /** @var User|null $user */
        $user = $request->user();

        if ($user !== null) {
            AuditLogger::log(
                action: 'logout',
                tableName: 'users',
                recordId: $user->id,
                description: sprintf('Logout dari Sistem Komando oleh %s (%s)', $user->name, $user->username),
                roomId: $user->room_id,
                user: $user,
            );
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function homeRedirect(Request $request): RedirectResponse
    {
        /** @var User|null $user */
        $user = $request->user();
        if ($user === null) {
            return redirect()->route('login');
        }

        $redirectResponse = $this->redirectAuthenticatedUser($user);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'redirect' => $redirectResponse->getTargetUrl(),
                'user' => $user->name,
            ]);
        }

        return $redirectResponse;
    }

    private function redirectAuthenticatedUser(User $user): RedirectResponse
    {
        if ($user->isSuperAdmin()) {
            return redirect()->route('super-admin.portal');
        }

        $user->loadMissing('room');
        abort_if($user->room === null, 403, 'Akun staf/admin ruangan belum terhubung ke ruangan aktif.');

        return redirect()->route('rooms.dashboard', ['room' => $user->room->slug]);
    }
}
