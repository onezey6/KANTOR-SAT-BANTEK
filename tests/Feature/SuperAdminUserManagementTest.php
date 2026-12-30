<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SuperAdminUserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_superadmin_can_create_edit_toggle_users_and_room_user_redirects_to_own_room(): void
    {
        $keuangan = Room::query()->create([
            'code' => 'KEU',
            'name' => 'Ruang Keuangan',
            'slug' => 'keuangan',
            'icon' => 'wallet',
            'is_active' => true,
        ]);

        $ops = Room::query()->create([
            'code' => 'OPS',
            'name' => 'Ruang Ops',
            'slug' => 'ops',
            'icon' => 'compass',
            'is_active' => true,
        ]);

        $superAdmin = User::query()->create([
            'name' => 'Komandan Pusat',
            'username' => 'superadmin',
            'password' => Hash::make('AdminKantor#2026'),
            'role' => User::ROLE_SUPER_ADMIN,
            'room_id' => null,
            'is_active' => true,
        ]);

        $this->actingAs($superAdmin)
            ->get(route('super-admin.users.index'))
            ->assertOk()
            ->assertSee('Buat Akun Personel Baru');

        $this->actingAs($superAdmin)
            ->post(route('super-admin.users.store'), [
                'name' => 'Bripda Sari',
                'username' => 'staf_keu_2',
                'password' => 'Password#123',
                'role' => User::ROLE_STAF,
                'room_id' => $keuangan->id,
                'is_active' => '1',
            ])
            ->assertRedirect(route('super-admin.users.index'));

        $created = User::query()->where('username', 'staf_keu_2')->firstOrFail();
        $this->assertSame($keuangan->id, $created->room_id);

        // Edit user -> pindahkan ke Ruang Ops & ganti nama
        $this->actingAs($superAdmin)
            ->put(route('super-admin.users.update', $created), [
                'name' => 'Briptu Sari Ops',
                'username' => 'staf_keu_2',
                'role' => User::ROLE_ADMIN_RUANG,
                'room_id' => $ops->id,
                'is_active' => '1',
            ])
            ->assertRedirect(route('super-admin.users.index'));

        $created->refresh();
        $this->assertSame('Briptu Sari Ops', $created->name);
        $this->assertSame($ops->id, $created->room_id);

        // Non-superadmin tidak boleh mengakses manajemen user
        $this->actingAs($created)
            ->get(route('super-admin.users.index'))
            ->assertForbidden();

        // Logout lalu login sebagai user ruangan -> langsung diarahkan ke ruangannya (/ruang/ops)
        auth()->logout();
        $this->post(route('login.attempt'), [
            'username' => 'staf_keu_2',
            'password' => 'Password#123',
        ])->assertRedirect(route('rooms.dashboard', ['room' => 'ops']));

        // Edit superadmin dengan NRP yang sama dengan akun modul tidak error 500
        User::query()->create([
            'name' => 'Zey Modul',
            'username' => 'ZEY MODUL',
            'password' => Hash::make('03041275'),
            'role' => User::ROLE_MODUL,
            'nip' => '03041275',
            'is_active' => true,
        ]);

        $this->actingAs($superAdmin)
            ->put(route('super-admin.users.update', $superAdmin), [
                'name' => 'zey',
                'username' => 'superadmin',
                'role' => User::ROLE_SUPER_ADMIN,
                'rank' => 'Mayor',
                'nrp' => '03041275',
                'is_active' => '1',
            ])
            ->assertRedirect(route('super-admin.users.index'));

        $this->assertSame('03041275', $superAdmin->fresh()?->nip);

        // Super Admin dapat menghapus user lain, tetapi tidak dapat menghapus diri sendiri
        $this->actingAs($superAdmin)
            ->delete(route('super-admin.users.destroy', $superAdmin))
            ->assertStatus(422);

        $this->actingAs($superAdmin)
            ->delete(route('super-admin.users.destroy', $created))
            ->assertRedirect(route('super-admin.users.index'));

        $this->assertDatabaseMissing('users', ['id' => $created->id]);
    }
}
