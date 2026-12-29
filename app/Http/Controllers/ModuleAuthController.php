<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ModuleAuthController extends Controller
{
    public function showLogin(Request $request): View|RedirectResponse|JsonResponse
    {
        /** @var User|null $user */
        $user = $request->user();

        if ($user !== null) {
            $redirectResponse = redirect()->route('modules.index');

            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => true,
                    'redirect' => $redirectResponse->getTargetUrl(),
                    'user' => $user->name,
                ]);
            }

            return $redirectResponse;
        }

        return view('auth.module-login');
    }

    public function login(Request $request): RedirectResponse|JsonResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string', 'max:160'],
            'password' => ['required', 'string', 'max:120'],
        ]);

        $normalizedUsername = preg_replace('/\s+/', ' ', trim($credentials['username'])) ?? trim($credentials['username']);
        $normalizedPassword = trim($credentials['password']);

        $throttleKey = 'module-login|'.Str::transliterate(Str::lower($normalizedUsername)).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'username' => sprintf('Terlalu banyak percobaan login modul. Silakan coba lagi dalam %d detik.', $seconds),
            ]);
        }

        /** @var User|null $user */
        $user = User::query()
            ->whereRaw('LOWER(TRIM(username)) = ?', [mb_strtolower($normalizedUsername)])
            ->where('is_active', true)
            ->first();

        if ($user === null || ! Hash::check($normalizedPassword, $user->password)) {
            RateLimiter::hit($throttleKey, 60);

            throw ValidationException::withMessages([
                'username' => 'Nama lengkap (username) atau NRP (kata sandi) tidak valid, atau akun dinonaktifkan.',
            ]);
        }

        if (! $user->isSuperAdmin() && ! $user->isModuleOnly()) {
            $user->load('room');

            if ($user->room === null || ! $user->room->is_active) {
                throw ValidationException::withMessages([
                    'username' => 'Ruangan penugasan akun ini belum aktif atau belum ditetapkan.',
                ]);
            }
        }

        RateLimiter::clear($throttleKey);
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        $user->forceFill(['last_login_at' => now()])->saveQuietly();

        AuditLogger::log(
            action: 'login_modul',
            tableName: 'users',
            recordId: $user->id,
            description: sprintf('Login ke Menu Modul Pembelajaran oleh %s (%s)', $user->name, $user->username),
            roomId: $user->room_id,
            user: $user,
        );

        $redirectResponse = $this->resolvePostLoginRedirect($request, $user);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'redirect' => $redirectResponse->getTargetUrl(),
                'user' => $user->name,
            ]);
        }

        return $redirectResponse;
    }

    private function resolvePostLoginRedirect(Request $request, User $user): RedirectResponse
    {
        $intended = $request->session()->pull('url.intended');

        if (is_string($intended) && $intended !== '') {
            $path = (string) parse_url($intended, PHP_URL_PATH);
            $isModulePath = $path === '/modul' || Str::startsWith($path, '/modul/');
            $isModuleLogin = $path === '/modul/login';
            $isRestrictedManage = $path === '/modul/kelola'
                && ! $user->isSuperAdmin()
                && $user->role !== User::ROLE_ADMIN_RUANG;

            if ($isModulePath && ! $isModuleLogin && ! $isRestrictedManage) {
                return redirect()->to($intended);
            }
        }

        return redirect()->route('modules.index');
    }
}
