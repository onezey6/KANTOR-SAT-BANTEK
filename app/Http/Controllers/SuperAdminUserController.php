<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\Logistik\LogistikRole;
use App\Models\Room;
use App\Models\User;
use App\Services\AuditLogger;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SuperAdminUserController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('q')->trim()->toString();
        $roomId = $request->integer('room_id');
        $role = $request->string('role')->trim()->toString();

        $users = User::query()
            ->with('room')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($sub) use ($search): void {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('username', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('rank', 'like', "%{$search}%")
                        ->orWhere('nrp', 'like', "%{$search}%");
                });
            })
            ->when($roomId > 0, fn ($q) => $q->where('room_id', $roomId))
            ->when($role !== '', fn ($q) => $q->where('role', $role))
            ->orderByRaw("CASE WHEN role = 'super_admin' THEN 0 WHEN role = 'admin_ruang' THEN 1 ELSE 2 END")
            ->orderBy('room_id')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $rooms = Room::query()->orderBy('id')->get();

        return view('super-admin.users.index', [
            'users' => $users,
            'rooms' => $rooms,
            'logistikRoles' => LogistikRole::options(),
            'search' => $search,
            'selectedRoom' => $roomId,
            'selectedRole' => $role,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'username' => ['required', 'string', 'max:60', 'alpha_dash', Rule::unique('users', 'username')],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:1'],
            'role' => ['required', Rule::in([User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN_RUANG, User::ROLE_STAF])],
            'room_id' => [
                Rule::requiredIf(fn () => $request->input('role') !== User::ROLE_SUPER_ADMIN),
                'nullable',
                'integer',
                Rule::exists('rooms', 'id'),
            ],
            'logistik_role' => ['nullable', Rule::enum(LogistikRole::class)],
            'rank' => ['nullable', 'string', 'max:60'],
            'nrp' => ['nullable', 'string', 'max:40'],
            'unit' => ['nullable', 'string', 'max:120'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $isSuperAdmin = $validated['role'] === User::ROLE_SUPER_ADMIN;
        $room = $isSuperAdmin ? null : Room::query()->find($validated['room_id']);
        $logistikRole = ($room?->slug === 'logistik')
            ? ($validated['logistik_role'] ?? null)
            : null;

        $created = User::query()->create([
            'name' => trim($validated['name']),
            'username' => strtolower(trim($validated['username'])),
            'email' => ! empty($validated['email']) ? strtolower(trim($validated['email'])) : null,
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
            'room_id' => $isSuperAdmin ? null : $room?->id,
            'logistik_role' => $logistikRole,
            'rank' => $validated['rank'] ?? null,
            'nrp' => $validated['nrp'] ?? null,
            'unit' => $validated['unit'] ?? null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        AuditLogger::log(
            action: 'create',
            tableName: 'users',
            recordId: $created->id,
            description: sprintf('Super Admin membuat akun %s (%s) untuk %s', $created->name, $created->username, $room?->name ?? 'Pusat'),
            roomId: $created->room_id,
        );

        return redirect()
            ->route('super-admin.users.index')
            ->with('status', "Akun {$created->username} berhasil dibuat.");
    }

    public function edit(User $user): View
    {
        $user->load('room');

        return view('super-admin.users.edit', [
            'targetUser' => $user,
            'rooms' => Room::query()->orderBy('id')->get(),
            'logistikRoles' => LogistikRole::options(),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'username' => ['required', 'string', 'max:60', 'alpha_dash', Rule::unique('users', 'username')->ignore($user->id)],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:1'],
            'role' => ['required', Rule::in([User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN_RUANG, User::ROLE_STAF])],
            'room_id' => [
                Rule::requiredIf(fn () => $request->input('role') !== User::ROLE_SUPER_ADMIN),
                'nullable',
                'integer',
                Rule::exists('rooms', 'id'),
            ],
            'logistik_role' => ['nullable', Rule::enum(LogistikRole::class)],
            'rank' => ['nullable', 'string', 'max:60'],
            'nrp' => ['nullable', 'string', 'max:40'],
            'unit' => ['nullable', 'string', 'max:120'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $isSelf = $request->user()?->id === $user->id;
        $willBeActive = $request->boolean('is_active');
        $isSuperAdmin = $validated['role'] === User::ROLE_SUPER_ADMIN;

        abort_if(
            $isSelf && (! $willBeActive || ! $isSuperAdmin),
            422,
            'Anda tidak dapat menonaktifkan atau menurunkan peran akun Super Admin yang sedang Anda gunakan.'
        );

        $room = $isSuperAdmin ? null : Room::query()->find($validated['room_id']);
        $logistikRole = ($room?->slug === 'logistik')
            ? ($validated['logistik_role'] ?? null)
            : null;

        $payload = [
            'name' => trim($validated['name']),
            'username' => strtolower(trim($validated['username'])),
            'email' => ! empty($validated['email']) ? strtolower(trim($validated['email'])) : null,
            'role' => $validated['role'],
            'room_id' => $isSuperAdmin ? null : $room?->id,
            'logistik_role' => $logistikRole,
            'rank' => $validated['rank'] ?? null,
            'nrp' => $validated['nrp'] ?? null,
            'unit' => $validated['unit'] ?? null,
            'is_active' => $willBeActive,
        ];

        if (! empty($validated['password'])) {
            $payload['password'] = Hash::make($validated['password']);
        }

        $user->update($payload);

        AuditLogger::log(
            action: 'update',
            tableName: 'users',
            recordId: $user->id,
            description: sprintf('Super Admin memperbarui akun %s (%s) -> %s', $user->name, $user->username, $room?->name ?? 'Pusat'),
            roomId: $user->room_id,
        );

        return redirect()
            ->route('super-admin.users.index')
            ->with('status', "Data akun {$user->username} berhasil diperbarui.");
    }

    public function toggle(Request $request, User $user): RedirectResponse
    {
        abort_if($request->user()?->id === $user->id, 422, 'Tidak dapat menonaktifkan akun Super Admin sendiri.');

        $user->update(['is_active' => ! $user->is_active]);

        AuditLogger::log(
            action: 'update',
            tableName: 'users',
            recordId: $user->id,
            description: sprintf('Super Admin mengubah status akun %s menjadi %s', $user->username, $user->is_active ? 'Aktif' : 'Nonaktif'),
            roomId: $user->room_id,
        );

        return back()->with('status', "Status akun {$user->username} kini ".($user->is_active ? 'Aktif' : 'Nonaktif').'.');
    }

    public function exportPdf(): Response
    {
        $rooms = Room::query()->orderBy('id')->get();

        $pdf = Pdf::loadView('super-admin.users.pdf', [
            'rooms' => $rooms,
        ])->setPaper('a4', 'portrait');

        return $pdf->download('daftar-akun-9-ruangan.pdf');
    }
}
