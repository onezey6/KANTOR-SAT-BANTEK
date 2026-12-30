<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Room;
use App\Models\User;
use App\Services\RoomStorageQuotaService;
use Database\Seeders\RoomAndUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class RoomStorageQuotaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoomAndUserSeeder::class);
    }

    public function test_default_one_terabyte_quotas_prioritize_pid_logistik_ops_perencanaan_and_sdm(): void
    {
        $this->assertSame(450, Room::query()->where('slug', 'pid')->value('storage_quota_gb'));
        $this->assertSame(150, Room::query()->where('slug', 'logistik')->value('storage_quota_gb'));
        $this->assertSame(100, Room::query()->where('slug', 'ops')->value('storage_quota_gb'));
        $this->assertSame(80, Room::query()->where('slug', 'perencanaan')->value('storage_quota_gb'));
        $this->assertSame(70, Room::query()->where('slug', 'sdm')->value('storage_quota_gb'));
        $this->assertSame(35, Room::query()->where('slug', 'provost')->value('storage_quota_gb'));
        $this->assertSame(25, Room::query()->where('slug', 'keuangan')->value('storage_quota_gb'));
    }

    public function test_superadmin_can_update_room_quota_and_quota_enforces_upload_limit(): void
    {
        /** @var User $superAdmin */
        $superAdmin = User::query()->where('username', 'superadmin')->firstOrFail();
        /** @var User $adminLogistik */
        $adminLogistik = User::query()->where('username', 'admin_logistik')->firstOrFail();
        /** @var Room $logistik */
        $logistik = Room::query()->where('slug', 'logistik')->firstOrFail();

        $this->actingAs($adminLogistik)
            ->patch('/super-admin/ruangan/logistik/kuota', ['storage_quota_gb' => 200])
            ->assertForbidden();

        $this->actingAs($superAdmin)
            ->patch('/super-admin/ruangan/logistik/kuota', ['storage_quota_gb' => 200])
            ->assertRedirect('/super-admin/portal');

        $this->assertSame(200, $logistik->fresh()?->storage_quota_gb);

        $this->actingAs($superAdmin)
            ->get('/super-admin/portal')
            ->assertOk()
            ->assertSee('Alokasi Server 1 TB');

        $this->actingAs($adminLogistik)
            ->get('/ruang/logistik')
            ->assertOk()
            ->assertSee('STORAGE LOG');

        /** @var RoomStorageQuotaService $service */
        $service = app(RoomStorageQuotaService::class);
        $this->expectException(ValidationException::class);
        $service->ensureCanStore($logistik->fresh(), 250 * 1024 * 1024 * 1024);
    }
}
