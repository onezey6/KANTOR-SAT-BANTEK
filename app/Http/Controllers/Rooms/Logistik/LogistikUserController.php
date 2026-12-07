<?php

declare(strict_types=1);

namespace App\Http\Controllers\Rooms\Logistik;

use App\Enums\Logistik\LogistikRole;
use App\Http\Controllers\Concerns\ResolvesCurrentRoom;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LogistikUserController extends Controller
{
    use ResolvesCurrentRoom;

    public function index(Request $request): View
    {
        $room = $this->resolveRoom($request, 'logistik');

        $users = User::query()
            ->where(function ($query) use ($room): void {
                $query->where('room_id', $room->id)
                    ->orWhereNotNull('badge_code');
            })
            ->orderBy('name')
            ->paginate(15);

        return view('rooms.logistik.users.index', [
            'room' => $room,
            'users' => $users,
            'logistikRoles' => LogistikRole::options(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'logistik');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'username' => ['required', 'string', 'max:60', 'unique:users,username'],
            'password' => ['required', 'string', 'min:6'],
            'logistik_role' => ['required', Rule::enum(LogistikRole::class)],
            'badge_code' => ['nullable', 'string', 'max:30', 'unique:users,badge_code'],
            'rank_name' => ['nullable', 'string', 'max:50'],
            'position' => ['nullable', 'string', 'max:80'],
            'unit' => ['nullable', 'string', 'max:80'],
            'nip' => ['nullable', 'string', 'max:30', 'unique:users,nip'],
        ]);

        $user = User::query()->create([
            'room_id' => $room->id,
            'name' => $validated['name'],
            'username' => strtolower(trim($validated['username'])),
            'password' => Hash::make($validated['password']),
            'role' => $validated['logistik_role'] === LogistikRole::Admin->value ? User::ROLE_ADMIN_RUANG : User::ROLE_STAF,
            'logistik_role' => $validated['logistik_role'],
            'badge_code' => $validated['badge_code'] ? strtoupper(trim($validated['badge_code'])) : null,
            'rank_name' => $validated['rank_name'] ?? null,
            'position' => $validated['position'] ?? null,
            'unit' => $validated['unit'] ?? null,
            'nip' => $validated['nip'] ?? null,
            'is_active' => true,
        ]);

        AuditLogger::log(
            action: 'create',
            tableName: 'users',
            recordId: $user->id,
            description: sprintf('Menambahkan personel Logistik %s (%s) sebagai %s', $user->name, $user->username, $validated['logistik_role']),
            roomId: $room->id,
        );

        return redirect()
            ->route('rooms.logistik.users.index')
            ->with('status', 'Personel Logistik baru berhasil ditambahkan.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'logistik');
        abort_if($user->isSuperAdmin(), 403, 'Akun Super Admin tidak dapat diubah dari panel ruangan.');
        abort_if((int) $user->room_id !== (int) $room->id, 403, 'Hanya personel Ruang Logistik yang dapat dikelola di sini.');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'logistik_role' => ['required', Rule::enum(LogistikRole::class)],
            'badge_code' => ['nullable', 'string', 'max:30', Rule::unique('users', 'badge_code')->ignore($user->id)],
            'rank_name' => ['nullable', 'string', 'max:50'],
            'position' => ['nullable', 'string', 'max:80'],
            'unit' => ['nullable', 'string', 'max:80'],
            'nip' => ['nullable', 'string', 'max:30', Rule::unique('users', 'nip')->ignore($user->id)],
            'is_active' => ['nullable', 'boolean'],
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        $payload = [
            'name' => $validated['name'],
            'role' => $validated['logistik_role'] === LogistikRole::Admin->value ? User::ROLE_ADMIN_RUANG : User::ROLE_STAF,
            'logistik_role' => $validated['logistik_role'],
            'badge_code' => $validated['badge_code'] ? strtoupper(trim($validated['badge_code'])) : null,
            'rank_name' => $validated['rank_name'] ?? null,
            'position' => $validated['position'] ?? null,
            'unit' => $validated['unit'] ?? null,
            'nip' => $validated['nip'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ];

        if (! empty($validated['password'])) {
            $payload['password'] = Hash::make($validated['password']);
        }

        $user->update($payload);

        AuditLogger::log(
            action: 'update',
            tableName: 'users',
            recordId: $user->id,
            description: sprintf('Memperbarui profil & peran Logistik untuk %s (%s)', $user->name, $user->username),
            roomId: $room->id,
        );

        return redirect()
            ->route('rooms.logistik.users.index')
            ->with('status', 'Data personel Logistik berhasil diperbarui.');
    }
}
