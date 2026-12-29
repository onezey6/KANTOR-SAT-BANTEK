<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Sdm\SdmPersonnel;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class SdmModuleAccountSyncService
{
    /**
     * Synchronize all SDM personnel records into module-only login accounts.
     *
     * @return array{created: int, updated: int, skipped: int, total: int}
     */
    public function syncAll(bool $resetPasswords = false): array
    {
        $created = 0;
        $updated = 0;
        $skipped = 0;

        $personnels = SdmPersonnel::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        foreach ($personnels as $personnel) {
            $result = $this->syncPersonnel($personnel, $resetPasswords);

            if ($result['status'] === 'created') {
                $created++;
            } elseif ($result['status'] === 'updated') {
                $updated++;
            } else {
                $skipped++;
            }
        }

        return [
            'created' => $created,
            'updated' => $updated,
            'skipped' => $skipped,
            'total' => $personnels->count(),
        ];
    }

    /**
     * Create or update a module-only user account from a single SDM personnel record.
     * Username = Full Name from SDM; Password = NRP from SDM.
     *
     * @return array{status: string, user: ?User}
     */
    public function syncPersonnel(SdmPersonnel $personnel, bool $resetPassword = false): array
    {
        $fullName = $this->normalizeName((string) $personnel->name);
        $nrp = $this->normalizeNrp((string) $personnel->nrp);

        if ($fullName === '' || $nrp === '') {
            return ['status' => 'skipped', 'user' => null];
        }

        $existing = User::query()
            ->where('sdm_personnel_id', $personnel->id)
            ->first();

        if ($existing === null) {
            $existing = User::query()
                ->where('role', User::ROLE_MODUL)
                ->whereRaw('LOWER(TRIM(username)) = ?', [mb_strtolower($fullName)])
                ->first();
        }

        $username = $this->resolveUniqueUsername($fullName, $nrp, $existing?->id);
        $safeNip = $this->resolveSafeNip($nrp, $existing?->id);

        if ($existing === null) {
            $user = User::query()->create([
                'room_id' => null,
                'sdm_personnel_id' => $personnel->id,
                'name' => Str::limit($fullName, 120, ''),
                'username' => $username,
                'email' => null,
                'password' => Hash::make($nrp),
                'role' => User::ROLE_MODUL,
                'logistik_role' => null,
                'rank_name' => Str::limit(trim((string) $personnel->rank), 50, ''),
                'position' => Str::limit($personnel->cleanPosition(), 80, ''),
                'unit' => 'Satuan Bantek',
                'nip' => $safeNip,
                'is_active' => true,
            ]);

            return ['status' => 'created', 'user' => $user];
        }

        // Never overwrite an admin or room account if somehow linked.
        if (! $existing->isModuleOnly()) {
            return ['status' => 'skipped', 'user' => $existing];
        }

        $payload = [
            'room_id' => null,
            'sdm_personnel_id' => $personnel->id,
            'name' => Str::limit($fullName, 120, ''),
            'username' => $username,
            'rank_name' => Str::limit(trim((string) $personnel->rank), 50, ''),
            'position' => Str::limit($personnel->cleanPosition(), 80, ''),
            'unit' => 'Satuan Bantek',
            'nip' => $safeNip,
        ];

        if ($resetPassword || ($existing->nip !== null && $existing->nip !== $nrp)) {
            $payload['password'] = Hash::make($nrp);
        }

        $existing->update($payload);

        return ['status' => 'updated', 'user' => $existing];
    }

    /**
     * Deactivate the module-only account when a personnel record is removed from SDM.
     */
    public function deactivateForPersonnel(SdmPersonnel $personnel): void
    {
        User::query()
            ->where('sdm_personnel_id', $personnel->id)
            ->where('role', User::ROLE_MODUL)
            ->update(['is_active' => false]);
    }

    public function normalizeName(string $name): string
    {
        return preg_replace('/\s+/', ' ', trim($name)) ?? trim($name);
    }

    public function normalizeNrp(string $nrp): string
    {
        return preg_replace('/\.0$/', '', trim($nrp)) ?? trim($nrp);
    }

    private function resolveUniqueUsername(string $fullName, string $nrp, ?int $ignoreUserId = null): string
    {
        $candidate = Str::limit($fullName, 160, '');

        $exists = User::query()
            ->whereRaw('LOWER(TRIM(username)) = ?', [mb_strtolower($candidate)])
            ->when($ignoreUserId !== null, fn ($q) => $q->where('id', '!=', $ignoreUserId))
            ->exists();

        if (! $exists) {
            return $candidate;
        }

        $withNrp = Str::limit($fullName.' ('.$nrp.')', 160, '');

        return $withNrp;
    }

    private function resolveSafeNip(string $nrp, ?int $ignoreUserId = null): ?string
    {
        $clean = Str::limit($nrp, 30, '');

        $taken = User::query()
            ->where('nip', $clean)
            ->when($ignoreUserId !== null, fn ($q) => $q->where('id', '!=', $ignoreUserId))
            ->exists();

        return $taken ? null : $clean;
    }
}
