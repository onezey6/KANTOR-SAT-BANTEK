<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\Logistik\ItemCondition;
use App\Enums\Logistik\ItemStatus;
use App\Enums\Logistik\LogistikRole;
use App\Models\Logistik\LogCategory;
use App\Models\Logistik\LogItem;
use App\Models\Logistik\LogStockMovement;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LogistikScanningAndTrashTest extends TestCase
{
    use RefreshDatabase;

    private Room $logistikRoom;

    private Room $opsRoom;

    private User $gudangUser;

    private User $opsUser;

    private LogItem $item;

    protected function setUp(): void
    {
        parent::setUp();

        $this->logistikRoom = Room::query()->create([
            'code' => 'LOG',
            'name' => 'Ruang Logistik',
            'slug' => 'logistik',
            'icon' => 'shield',
            'is_active' => true,
        ]);

        $this->opsRoom = Room::query()->create([
            'code' => 'OPS',
            'name' => 'Ruang Ops',
            'slug' => 'ops',
            'icon' => 'radar',
            'is_active' => true,
        ]);

        $this->gudangUser = User::query()->create([
            'name' => 'Petugas Gudang',
            'username' => 'gudang_test',
            'password' => Hash::make('password123'),
            'role' => 'admin_ruang',
            'logistik_role' => LogistikRole::PetugasGudang->value,
            'room_id' => $this->logistikRoom->id,
            'is_active' => true,
        ]);

        $this->opsUser = User::query()->create([
            'name' => 'Admin Ops',
            'username' => 'admin_ops_test',
            'password' => Hash::make('password123'),
            'role' => 'admin_ruang',
            'room_id' => $this->opsRoom->id,
            'is_active' => true,
        ]);

        $cat = LogCategory::query()->create([
            'room_id' => $this->logistikRoom->id,
            'code' => 'ATK',
            'name' => 'Alat Tulis & Perlengkapan',
            'is_serialized' => false,
        ]);

        $this->item = LogItem::query()->create([
            'room_id' => $this->logistikRoom->id,
            'category_id' => $cat->id,
            'code' => 'ATK-001',
            'barcode' => 'BC-ATK-001',
            'name' => 'Kertas A4 Rim',
            'condition' => ItemCondition::Baik->value,
            'status' => ItemStatus::Tersedia->value,
            'quantity' => 10,
            'min_quantity' => 2,
        ]);
    }

    public function test_terminal_scan_in_and_out_updates_stock_and_reports_csv(): void
    {
        $this->actingAs($this->gudangUser)
            ->get(route('rooms.logistik.scan.index'))
            ->assertOk()
            ->assertHeader('Permissions-Policy', 'camera=(self), microphone=(), geolocation=()')
            ->assertSee('Pemindai Barcode Kamera');

        $this->actingAs($this->gudangUser)
            ->getJson(route('rooms.logistik.scan.lookup', ['barcode' => 'BC-ATK-001']))
            ->assertOk()
            ->assertJsonPath('found', true)
            ->assertJsonPath('item.quantity', 10);

        $this->actingAs($this->gudangUser)
            ->postJson(route('rooms.logistik.scan.process'), [
                'barcode' => 'BC-ATK-001',
                'movement_type' => 'in',
                'quantity' => 5,
                'source_destination' => 'Pengadaan',
                'partner_name' => 'Vendor A',
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('item_quantity', 15);

        $this->actingAs($this->gudangUser)
            ->postJson(route('rooms.logistik.scan.process'), [
                'barcode' => 'BC-ATK-001',
                'movement_type' => 'out',
                'quantity' => 4,
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('item_quantity', 11);

        $this->assertDatabaseHas('log_items', [
            'id' => $this->item->id,
            'quantity' => 11,
        ]);

        $this->assertSame(2, LogStockMovement::query()->where('log_item_id', $this->item->id)->count());

        $this->actingAs($this->gudangUser)
            ->get(route('rooms.logistik.reports.index'))
            ->assertOk()
            ->assertSee('Kertas A4 Rim');

        $this->actingAs($this->gudangUser)
            ->get(route('rooms.logistik.reports.export-csv'))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $this->actingAs($this->gudangUser)
            ->get(route('rooms.logistik.items.stock-card', $this->item))
            ->assertOk()
            ->assertSee('Kartu Stok');
    }

    public function test_recycle_bin_can_restore_soft_deleted_item(): void
    {
        $this->item->delete();

        $this->actingAs($this->gudangUser)
            ->get(route('rooms.logistik.trash.index'))
            ->assertOk()
            ->assertSee('Kertas A4 Rim');

        $this->actingAs($this->gudangUser)
            ->post(route('rooms.logistik.trash.items.restore', $this->item->id))
            ->assertRedirect();

        $this->assertDatabaseHas('log_items', [
            'id' => $this->item->id,
            'deleted_at' => null,
        ]);
    }

    public function test_other_room_user_cannot_access_logistik_scanning_or_trash(): void
    {
        $this->actingAs($this->opsUser)
            ->get(route('rooms.logistik.scan.index'))
            ->assertForbidden();

        $this->actingAs($this->opsUser)
            ->get(route('rooms.logistik.reports.index'))
            ->assertForbidden();

        $this->actingAs($this->opsUser)
            ->get(route('rooms.logistik.trash.index'))
            ->assertForbidden();
    }
}
