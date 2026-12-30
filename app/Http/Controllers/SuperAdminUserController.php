<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\Logistik\LogistikRole;
use App\Models\Room;
use App\Models\Sdm\SdmPersonnel;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\SdmModuleAccountSyncService;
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
                        ->orWhere('rank_name', 'like', "%{$search}%")
                        ->orWhere('nip', 'like', "%{$search}%");
                });
            })
            ->when($roomId > 0, fn ($q) => $q->where('room_id', $roomId))
            ->when($role !== '', fn ($q) => $q->where('role', $role))
            ->orderByRaw("CASE WHEN role = 'super_admin' THEN 0 WHEN role = 'admin_ruang' THEN 1 WHEN role = 'staf' THEN 2 ELSE 3 END")
            ->orderBy('room_id')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $rooms = Room::query()->orderBy('id')->get();
        $moduleAccountsCount = User::query()->where('role', User::ROLE_MODUL)->count();

        return view('super-admin.users.index', [
            'users' => $users,
            'rooms' => $rooms,
            'logistikRoles' => LogistikRole::options(),
            'search' => $search,
            'selectedRoom' => $roomId,
            'selectedRole' => $role,
            'moduleAccountsCount' => $moduleAccountsCount,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $isModuleRole = $request->input('role') === User::ROLE_MODUL;
        $usernameRules = ['required', 'string', 'max:160', Rule::unique('users', 'username')];
        if (! $isModuleRole) {
            $usernameRules[] = 'alpha_dash';
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'username' => $usernameRules,
            'email' => ['nullable', 'email', 'max:150', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:1'],
            'role' => ['required', Rule::in([User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN_RUANG, User::ROLE_STAF, User::ROLE_MODUL])],
            'room_id' => [
                Rule::requiredIf(fn () => ! in_array($request->input('role'), [User::ROLE_SUPER_ADMIN, User::ROLE_MODUL], true)),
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

        $noRoomRole = in_array($validated['role'], [User::ROLE_SUPER_ADMIN, User::ROLE_MODUL], true);
        $room = $noRoomRole ? null : Room::query()->find($validated['room_id']);
        $logistikRole = ($room?->slug === 'logistik')
            ? ($validated['logistik_role'] ?? null)
            : null;
        $usernameValue = $validated['role'] === User::ROLE_MODUL
            ? trim($validated['username'])
            : strtolower(trim($validated['username']));

        $created = User::query()->create([
            'name' => trim($validated['name']),
            'username' => $usernameValue,
            'email' => ! empty($validated['email']) ? strtolower(trim($validated['email'])) : null,
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
            'room_id' => $noRoomRole ? null : $room?->id,
            'logistik_role' => $logistikRole,
            'rank_name' => $validated['rank'] ?? null,
            'nip' => ! empty($validated['nrp']) ? trim($validated['nrp']) : null,
            'unit' => $validated['unit'] ?? null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        $scopeLabel = $validated['role'] === User::ROLE_MODUL
            ? 'Khusus Modul'
            : ($room?->name ?? 'Pusat');

        AuditLogger::log(
            action: 'create',
            tableName: 'users',
            recordId: $created->id,
            description: sprintf('Super Admin membuat akun %s (%s) untuk %s', $created->name, $created->username, $scopeLabel),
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
        $isModuleRole = $request->input('role') === User::ROLE_MODUL;
        $usernameRules = ['required', 'string', 'max:160', Rule::unique('users', 'username')->ignore($user->id)];
        if (! $isModuleRole) {
            $usernameRules[] = 'alpha_dash';
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'username' => $usernameRules,
            'email' => ['nullable', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:1'],
            'role' => ['required', Rule::in([User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN_RUANG, User::ROLE_STAF, User::ROLE_MODUL])],
            'room_id' => [
                Rule::requiredIf(fn () => ! in_array($request->input('role'), [User::ROLE_SUPER_ADMIN, User::ROLE_MODUL], true)),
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
        $noRoomRole = in_array($validated['role'], [User::ROLE_SUPER_ADMIN, User::ROLE_MODUL], true);

        abort_if(
            $isSelf && (! $willBeActive || ! $isSuperAdmin),
            422,
            'Anda tidak dapat menonaktifkan atau menurunkan peran akun Super Admin yang sedang Anda gunakan.'
        );

        $room = $noRoomRole ? null : Room::query()->find($validated['room_id']);
        $logistikRole = ($room?->slug === 'logistik')
            ? ($validated['logistik_role'] ?? null)
            : null;
        $usernameValue = $validated['role'] === User::ROLE_MODUL
            ? trim($validated['username'])
            : strtolower(trim($validated['username']));

        $payload = [
            'name' => trim($validated['name']),
            'username' => $usernameValue,
            'email' => ! empty($validated['email']) ? strtolower(trim($validated['email'])) : null,
            'role' => $validated['role'],
            'room_id' => $noRoomRole ? null : $room?->id,
            'logistik_role' => $logistikRole,
            'rank_name' => $validated['rank'] ?? null,
            'nip' => ! empty($validated['nrp']) ? trim($validated['nrp']) : null,
            'unit' => $validated['unit'] ?? null,
            'is_active' => $willBeActive,
        ];

        if (! empty($validated['password'])) {
            $payload['password'] = Hash::make($validated['password']);
        }

        $user->update($payload);

        $scopeLabel = $validated['role'] === User::ROLE_MODUL
            ? 'Khusus Modul'
            : ($room?->name ?? 'Pusat');

        AuditLogger::log(
            action: 'update',
            tableName: 'users',
            recordId: $user->id,
            description: sprintf('Super Admin memperbarui akun %s (%s) -> %s', $user->name, $user->username, $scopeLabel),
            roomId: $user->room_id,
        );

        return redirect()
            ->route('super-admin.users.index')
            ->with('status', "Data akun {$user->username} berhasil diperbarui.");
    }

    public function syncSdmModuleAccounts(SdmModuleAccountSyncService $syncService): RedirectResponse
    {
        $summary = $syncService->syncAll();

        AuditLogger::log(
            action: 'sync_sdm_module_accounts',
            tableName: 'users',
            recordId: null,
            description: sprintf(
                'Sinkronisasi akun khusus modul dari data personel SDM: %d dibuat, %d diperbarui (total %d personel)',
                $summary['created'],
                $summary['updated'],
                $summary['total'],
            ),
            roomId: null,
        );

        return redirect()
            ->route('super-admin.users.index', ['role' => User::ROLE_MODUL])
            ->with('status', sprintf(
                'Sinkronisasi akun modul SDM selesai: %d akun baru dibuat, %d diperbarui (total %d personel SDM).',
                $summary['created'],
                $summary['updated'],
                $summary['total'],
            ));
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

    public function destroy(Request $request, User $user): RedirectResponse
    {
        abort_if($request->user()?->id === $user->id, 422, 'Tidak dapat menghapus akun yang sedang Anda gunakan.');

        $username = $user->username;
        $name = $user->name;
        $roomId = $user->room_id;
        $userId = $user->id;

        $user->delete();

        AuditLogger::log(
            action: 'delete',
            tableName: 'users',
            recordId: $userId,
            description: sprintf('Super Admin menghapus akun %s (%s)', $name, $username),
            roomId: $roomId,
        );

        return redirect()
            ->route('super-admin.users.index')
            ->with('status', "Akun {$username} berhasil dihapus.");
    }

    public function exportPdf(): Response
    {
        $rooms = Room::query()->orderBy('id')->get();

        $pdf = Pdf::loadView('super-admin.users.pdf', [
            'rooms' => $rooms,
        ])->setPaper('a4', 'portrait');

        return $pdf->download('daftar-akun-9-ruangan.pdf');
    }

    public function exportModulePdf(): Response
    {
        $usersBySdmId = User::query()
            ->where('role', User::ROLE_MODUL)
            ->whereNotNull('sdm_personnel_id')
            ->pluck('username', 'sdm_personnel_id');

        $personnels = SdmPersonnel::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(function (SdmPersonnel $p) use ($usersBySdmId): object {
                $nrp = preg_replace('/\.0$/', '', trim((string) $p->nrp)) ?? trim((string) $p->nrp);

                return (object) [
                    'rank' => $p->rank,
                    'username' => $usersBySdmId->get($p->id) ?? trim((string) $p->name),
                    'nrp' => $nrp,
                    'position_clean' => $p->cleanPosition(),
                ];
            });

        $pdf = Pdf::loadView('super-admin.users.module-pdf', [
            'personnels' => $personnels,
            'loginUrl' => route('modules.login'),
        ])->setPaper('a4', 'portrait');

        return $pdf->download('DAFTAR-AKUN-MODUL-SDM-SATBANTEK.pdf');
    }
}
