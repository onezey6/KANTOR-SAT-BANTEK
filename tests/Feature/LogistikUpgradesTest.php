<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\Logistik\ItemCondition;
use App\Enums\Logistik\ItemStatus;
use App\Enums\Logistik\LogistikRole;
use App\Models\LogFirearm;
use App\Models\LogFirearmPermit;
use App\Models\LogFirearmPiketLog;
use App\Models\LogFirearmStockCheck;
use App\Models\Logistik\LogCategory;
use App\Models\Logistik\LogItem;
use App\Models\Logistik\LogLocation;
use App\Models\Room;
use App\Models\User;
use Database\Seeders\RoomAndUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LogistikUpgradesTest extends TestCase
{
    use RefreshDatabase;

    private Room $logistikRoom;

    private User $adminLogistik;

    private User $stafPeminjam;

    private LogCategory $weaponCategory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoomAndUserSeeder::class);

        $this->logistikRoom = Room::query()->where('slug', 'logistik')->firstOrFail();
        $this->adminLogistik = User::query()->where('username', 'admin_logistik')->firstOrFail();
        $this->stafPeminjam = User::query()->where('username', 'staf_logistik')->firstOrFail();

        $this->weaponCategory = LogCategory::query()->create([
            'room_id' => $this->logistikRoom->id,
            'code' => 'SENJATA',
            'name' => 'Senjata Api',
            'is_serialized' => true,
        ]);

        LogLocation::query()->create([
            'room_id' => $this->logistikRoom->id,
            'code' => 'GDG-SENPI-01',
            'name' => 'Gudang Senpi Utama',
            'type' => 'gudang',
        ]);

        LogLocation::query()->create([
            'room_id' => $this->logistikRoom->id,
            'code' => 'PEMEGANG-OPS',
            'name' => 'Pemegang Operasional / Piket',
            'type' => 'luar',
        ]);
    }

    public function test_two_way_sync_between_piket_warehouse_cleaning_and_scan_barcode(): void
    {
        // 1. Adding firearm in Gudang Senpi creates synchronized SENJATA LogItem
        $this->actingAs($this->adminLogistik)
            ->post('/ruang/logistik/gudang-senpi/inventaris', [
                'serial_number' => 'AUG-323-001',
                'firearm_type' => 'Steyr AUG A3 SF',
                'caliber' => '5.56mm',
                'condition' => 'baik',
                'status' => 'di_gudang',
                'ammo_stock' => 60,
                'rack_location' => 'RAK A-01',
            ])
            ->assertRedirect('/ruang/logistik/gudang-senpi');

        $firearm = LogFirearm::query()->where('serial_number', 'AUG-323-001')->firstOrFail();
        $weaponItem = LogItem::query()->where('serial_number', 'AUG-323-001')->firstOrFail();

        $this->assertSame(ItemStatus::Tersedia, $weaponItem->status);
        $this->assertSame('GUDANG', $weaponItem->deployment_status);

        // 2. Checkout via Senpi Piket updates LogItem holder, status, deployment, and custody log
        $this->actingAs($this->adminLogistik)
            ->post('/ruang/logistik/senpi-piket', [
                'log_firearm_id' => $firearm->id,
                'borrower_name' => 'Rizky Pratama',
                'borrower_nrp' => '94010011',
                'borrower_rank' => 'Briptu',
                'duty_post' => 'Piket Mako',
                'ammo_out' => 20,
            ])
            ->assertRedirect('/ruang/logistik/senpi-piket')
            ->assertSessionHas('simsa_warning');

        $weaponItem->refresh();
        $this->assertSame(ItemStatus::Dipinjam, $weaponItem->status);
        $this->assertSame(0, $weaponItem->quantity);
        $this->assertSame('Rizky Pratama', $weaponItem->holder_name);
        $this->assertSame('PIKET: PIKET MAKO', $weaponItem->deployment_status);
        $this->assertGreaterThan(0, $weaponItem->custodyLogs()->count());

        // 3. Return firearm updates LogItem back to Tersedia / GUDANG and clears holder
        $piketLog = LogFirearmPiketLog::query()->where('log_firearm_id', $firearm->id)->firstOrFail();
        $this->actingAs($this->adminLogistik)
            ->post("/ruang/logistik/senpi-piket/{$piketLog->id}/kembalikan", [
                'ammo_returned' => 20,
                'return_condition' => 'baik',
                'notes' => 'Aman lengkap',
            ])
            ->assertRedirect('/ruang/logistik/senpi-piket');

        $weaponItem->refresh();
        $this->assertSame(ItemStatus::Tersedia, $weaponItem->status);
        $this->assertSame(1, $weaponItem->quantity);
        $this->assertSame('GUDANG', $weaponItem->deployment_status);
        $this->assertNull($weaponItem->holder_name);

        // 4. Cleaning update syncs condition back to LogItem
        $this->actingAs($this->adminLogistik)
            ->post('/ruang/logistik/perawatan-senpi', [
                'log_firearm_id' => $firearm->id,
                'cleaned_at' => now()->toDateTimeString(),
                'technician_name' => 'Aipda Dedi',
                'maintenance_type' => 'Pembersihan & Cek Mekanik',
                'condition_after' => 'rusak_ringan',
            ])
            ->assertRedirect('/ruang/logistik/perawatan-senpi');

        $weaponItem->refresh();
        $this->assertSame(ItemCondition::RusakRingan, $weaponItem->condition);

        // Reset condition for scan out test
        $weaponItem->update(['condition' => ItemCondition::Baik]);
        $firearm->update(['condition' => 'baik', 'status' => 'di_gudang']);

        // 5. Scan Out weapon via ScanBarcodeController creates open LogFirearmPiketLog
        $this->actingAs($this->adminLogistik)
            ->postJson('/ruang/logistik/scan-barcode/process', [
                'barcode' => 'AUG-323-001',
                'movement_type' => 'out',
                'quantity' => 1,
                'partner_name' => 'Bripda Farhan',
                'source_destination' => 'Piket Patroli',
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('log_firearm_piket_logs', [
            'log_firearm_id' => $firearm->id,
            'borrower_name' => 'Bripda Farhan',
            'returned_at' => null,
        ]);
    }

    public function test_simsa_expired_blocks_piket_checkout_unless_overridden_and_ammo_discrepancy_is_validated(): void
    {
        $firearm = LogFirearm::query()->create([
            'room_id' => $this->logistikRoom->id,
            'serial_number' => 'HS9-SIMSA-01',
            'firearm_type' => 'HS-9',
            'caliber' => '9x19mm',
            'condition' => 'baik',
            'status' => 'di_gudang',
            'ammo_stock' => 30,
            'rack_location' => 'RAK B-01',
        ]);

        LogFirearmPermit::query()->create([
            'room_id' => $this->logistikRoom->id,
            'log_firearm_id' => $firearm->id,
            'uploaded_by' => $this->adminLogistik->id,
            'permit_type' => 'SIMSA',
            'permit_number' => 'SIMSA/EXP/001',
            'holder_name' => 'Agus Santoso',
            'holder_nrp' => '88010099',
            'holder_rank' => 'Aipda',
            'issued_date' => today()->subYear()->toDateString(),
            'expired_date' => today()->subDays(5)->toDateString(),
        ]);

        // Blocked when SIMSA expired and no override
        $this->actingAs($this->adminLogistik)
            ->from('/ruang/logistik/senpi-piket')
            ->post('/ruang/logistik/senpi-piket', [
                'log_firearm_id' => $firearm->id,
                'borrower_name' => 'Agus Santoso',
                'borrower_nrp' => '88010099',
                'borrower_rank' => 'Aipda',
                'duty_post' => 'Pos Penjagaan',
                'ammo_out' => 15,
            ])
            ->assertSessionHasErrors('borrower_nrp');

        // Allowed with explicit override flag
        $this->actingAs($this->adminLogistik)
            ->post('/ruang/logistik/senpi-piket', [
                'log_firearm_id' => $firearm->id,
                'borrower_name' => 'Agus Santoso',
                'borrower_nrp' => '88010099',
                'borrower_rank' => 'Aipda',
                'duty_post' => 'Pos Penjagaan',
                'ammo_out' => 15,
                'allow_expired_simsa' => '1',
            ])
            ->assertRedirect('/ruang/logistik/senpi-piket');

        $piketLog = LogFirearmPiketLog::query()->where('log_firearm_id', $firearm->id)->firstOrFail();

        // Ammo returned > ammo_out is rejected
        $this->actingAs($this->adminLogistik)
            ->from('/ruang/logistik/senpi-piket')
            ->post("/ruang/logistik/senpi-piket/{$piketLog->id}/kembalikan", [
                'ammo_returned' => 20,
                'return_condition' => 'baik',
                'notes' => 'Test',
            ])
            ->assertSessionHasErrors('ammo_returned');

        // Ammo returned < ammo_out without notes is rejected
        $this->actingAs($this->adminLogistik)
            ->from('/ruang/logistik/senpi-piket')
            ->post("/ruang/logistik/senpi-piket/{$piketLog->id}/kembalikan", [
                'ammo_returned' => 12,
                'return_condition' => 'baik',
                'notes' => '',
            ])
            ->assertSessionHasErrors('notes');

        // Ammo returned < ammo_out WITH notes succeeds
        $this->actingAs($this->adminLogistik)
            ->post("/ruang/logistik/senpi-piket/{$piketLog->id}/kembalikan", [
                'ammo_returned' => 12,
                'return_condition' => 'baik',
                'notes' => 'Terpakai 3 butir saat latihan menembak darurat',
            ])
            ->assertRedirect('/ruang/logistik/senpi-piket');

        $firearm->refresh();
        $this->assertSame(27, $firearm->ammo_stock);
    }

    public function test_granular_rbac_trash_restore_stock_opname_and_apel_pdf(): void
    {
        // Staf Peminjam cannot access Kendali Senpi or Stock Opname
        $this->actingAs($this->stafPeminjam)
            ->get('/ruang/logistik/gudang-senpi')
            ->assertForbidden();

        $this->actingAs($this->stafPeminjam)
            ->get('/ruang/logistik/stock-opname')
            ->assertForbidden();

        // Petugas Piket can access Stock Opname & Senpi Piket, but cannot delete warehouse firearms
        $piketUser = User::query()->create([
            'name' => 'Petugas Piket Test',
            'username' => 'piket_test_rbac',
            'password' => Hash::make('password123'),
            'role' => User::ROLE_STAF,
            'logistik_role' => LogistikRole::PetugasPiket->value,
            'room_id' => $this->logistikRoom->id,
            'is_active' => true,
        ]);

        $firearm = LogFirearm::query()->create([
            'room_id' => $this->logistikRoom->id,
            'serial_number' => 'G17-OPN-01',
            'firearm_type' => 'Glock 17',
            'caliber' => '9x19mm',
            'condition' => 'baik',
            'status' => 'di_gudang',
            'ammo_stock' => 45,
        ]);

        $item = LogItem::query()->create([
            'room_id' => $this->logistikRoom->id,
            'category_id' => $this->weaponCategory->id,
            'code' => 'SNP-G17OPN01',
            'barcode' => 'G17-OPN-01',
            'name' => 'Glock 17',
            'model' => 'Glock 17',
            'serial_number' => 'G17-OPN-01',
            'deployment_status' => 'GUDANG',
            'condition' => ItemCondition::Baik->value,
            'status' => ItemStatus::Tersedia->value,
            'quantity' => 1,
            'min_quantity' => 1,
        ]);

        $this->actingAs($piketUser)->get('/ruang/logistik/stock-opname')->assertOk();
        $this->actingAs($piketUser)->delete("/ruang/logistik/gudang-senpi/inventaris/{$firearm->id}")->assertForbidden();

        // Admin soft deletes firearm -> appears in Trash -> restore succeeds
        $this->actingAs($this->adminLogistik)
            ->delete("/ruang/logistik/gudang-senpi/inventaris/{$firearm->id}")
            ->assertRedirect('/ruang/logistik/gudang-senpi');

        $this->assertSoftDeleted('log_firearms', ['id' => $firearm->id]);
        $this->actingAs($this->adminLogistik)->get('/ruang/logistik/sampah')->assertOk()->assertSee('G17-OPN-01');

        $this->actingAs($this->adminLogistik)
            ->post("/ruang/logistik/sampah/senpi/{$firearm->id}/pulihkan")
            ->assertRedirect();

        $this->assertNotSoftDeleted('log_firearms', ['id' => $firearm->id]);

        // Stock Opname commit saves LogFirearmStockCheck
        $this->actingAs($piketUser)
            ->post('/ruang/logistik/stock-opname/simpan', [
                'scanned_ids' => [$item->id],
                'ammo_physical_count' => 45,
                'lock_seal_ok' => '1',
                'cctv_alarm_ok' => '1',
                'humidity_ok' => '1',
                'findings' => 'Opname serah terima jaga lengkap',
            ])
            ->assertRedirect('/ruang/logistik/stock-opname');

        $this->assertDatabaseHas('log_firearm_stock_checks', [
            'room_id' => $this->logistikRoom->id,
            'in_vault_count' => 1,
            'ammo_physical_count' => 45,
        ]);
        $this->assertSame(1, LogFirearmStockCheck::query()->where('room_id', $this->logistikRoom->id)->count());

        // Laporan Apel Kekuatan PDF renders successfully
        $pdfResponse = $this->actingAs($this->adminLogistik)->get('/ruang/logistik/laporan-apel-pdf');
        $pdfResponse->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfResponse->headers->get('content-type'));
    }
}
