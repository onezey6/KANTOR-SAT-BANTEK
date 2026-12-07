<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Pid\PidContent;
use App\Models\Pid\PidSocialAccount;
use App\Models\Pid\PidSocialPost;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PidRoomFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_pid_admin_can_store_and_download_documentation_and_other_rooms_are_blocked(): void
    {
        Storage::fake('local');

        $pidRoom = Room::query()->create([
            'code' => 'PID',
            'name' => 'Ruangan PID',
            'slug' => 'pid',
            'icon' => 'megaphone',
            'is_active' => true,
        ]);

        $opsRoom = Room::query()->create([
            'code' => 'OPS',
            'name' => 'Ruang Ops',
            'slug' => 'ops',
            'icon' => 'compass',
            'is_active' => true,
        ]);

        $pidAdmin = User::query()->create([
            'name' => 'Admin PID',
            'username' => 'admin_pid',
            'password' => Hash::make('password123'),
            'role' => User::ROLE_ADMIN_RUANG,
            'room_id' => $pidRoom->id,
            'is_active' => true,
        ]);

        $opsAdmin = User::query()->create([
            'name' => 'Admin Ops',
            'username' => 'admin_ops',
            'password' => Hash::make('password123'),
            'role' => User::ROLE_ADMIN_RUANG,
            'room_id' => $opsRoom->id,
            'is_active' => true,
        ]);

        $file = UploadedFile::fake()->image('kegiatan-pid.jpg', 800, 600);

        $this->actingAs($pidAdmin)
            ->post(route('rooms.pid.store'), [
                'category' => 'dokumentasi',
                'activity_type' => 'Apel & Upacara',
                'title' => 'Dokumentasi Apel Satbantek',
                'media_type' => 'foto',
                'status' => 'publik',
                'files' => [$file],
            ])
            ->assertRedirect();

        $content = PidContent::query()->firstOrFail();
        $this->assertSame($pidRoom->id, $content->room_id);
        $this->assertSame('Apel & Upacara', $content->activity_type);
        Storage::disk('local')->assertExists($content->file_path);

        $this->actingAs($pidAdmin)
            ->get(route('rooms.pid.index', ['activity_type' => 'Apel & Upacara']))
            ->assertOk()
            ->assertSee('Dokumentasi Apel Satbantek');

        $this->actingAs($pidAdmin)
            ->get(route('rooms.pid.download', $content))
            ->assertOk();

        // Isolasi: admin ruangan lain tidak boleh mengakses Ruangan PID
        $this->actingAs($opsAdmin)
            ->get(route('rooms.pid.index'))
            ->assertForbidden();
    }

    public function test_pid_social_accounts_and_posts_work_and_block_other_rooms(): void
    {
        $pidRoom = Room::query()->create([
            'code' => 'PID',
            'name' => 'Ruangan PID',
            'slug' => 'pid',
            'icon' => 'megaphone',
            'is_active' => true,
        ]);

        $opsRoom = Room::query()->create([
            'code' => 'OPS',
            'name' => 'Ruang Ops',
            'slug' => 'ops',
            'icon' => 'compass',
            'is_active' => true,
        ]);

        $pidAdmin = User::query()->create([
            'name' => 'Admin PID',
            'username' => 'admin_pid_social',
            'password' => Hash::make('password123'),
            'role' => User::ROLE_ADMIN_RUANG,
            'room_id' => $pidRoom->id,
            'is_active' => true,
        ]);

        $opsAdmin = User::query()->create([
            'name' => 'Admin Ops',
            'username' => 'admin_ops_social',
            'password' => Hash::make('password123'),
            'role' => User::ROLE_ADMIN_RUANG,
            'room_id' => $opsRoom->id,
            'is_active' => true,
        ]);

        $this->actingAs($pidAdmin)
            ->get(route('rooms.pid.social.index'))
            ->assertOk();

        $this->actingAs($pidAdmin)
            ->post(route('rooms.pid.social.accounts.store'), [
                'platform' => 'instagram',
                'account_name' => 'Instagram Resmi Satbantek',
                'handle' => '@satbantek.pid',
                'status' => 'siap',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('pid_social_accounts', [
            'room_id' => $pidRoom->id,
            'platform' => 'instagram',
            'account_name' => 'Instagram Resmi Satbantek',
            'handle' => '@satbantek.pid',
            'status' => 'siap',
        ]);

        $account = PidSocialAccount::query()
            ->where('room_id', $pidRoom->id)
            ->firstOrFail();

        $content = PidContent::query()->create([
            'room_id' => $pidRoom->id,
            'user_id' => $pidAdmin->id,
            'category' => 'dokumentasi',
            'activity_type' => 'Latihan DI',
            'title' => 'Latihan DI Aktif Arion',
            'event_date' => '2026-10-25',
            'media_type' => 'foto',
            'status' => 'publik',
        ]);

        $this->actingAs($pidAdmin)
            ->post(route('rooms.pid.social.posts.store'), [
                'platform' => 'instagram',
                'social_account_id' => $account->id,
                'pid_content_id' => $content->id,
                'caption' => 'Dokumentasi latihan DI Satbantek.',
                'hashtags' => '#Satbantek #PID',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('pid_social_posts', [
            'room_id' => $pidRoom->id,
            'platform' => 'instagram',
            'social_account_id' => $account->id,
            'pid_content_id' => $content->id,
            'caption' => 'Dokumentasi latihan DI Satbantek.',
            'status' => 'siap_upload',
        ]);

        $post = PidSocialPost::query()
            ->where('room_id', $pidRoom->id)
            ->firstOrFail();

        $this->actingAs($pidAdmin)
            ->patch(route('rooms.pid.social.posts.publish', $post))
            ->assertRedirect();

        $this->assertDatabaseHas('pid_social_posts', [
            'id' => $post->id,
            'status' => 'terpublikasi',
        ]);

        $this->actingAs($opsAdmin)
            ->get(route('rooms.pid.social.index'))
            ->assertForbidden();
    }
}
