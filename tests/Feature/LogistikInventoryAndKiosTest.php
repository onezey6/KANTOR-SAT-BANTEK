<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\Logistik\FaceResult;
use App\Enums\Logistik\ItemCondition;
use App\Enums\Logistik\ItemStatus;
use App\Enums\Logistik\LoanStatus;
use App\Models\LogFirearm;
use App\Models\Logistik\LogBaDocument;
use App\Models\Logistik\LogItem;
use App\Models\Logistik\LogKiosDevice;
use App\Models\Logistik\LogLoan;
use App\Models\Logistik\LogPiketShift;
use App\Models\Logistik\LogStockMovement;
use App\Models\User;
use App\Services\Logistik\InventoryService;
use Database\Seeders\LogistikInventorySeeder;
use Database\Seeders\LogistikWeaponSeeder;
use Database\Seeders\RoomAndUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LogistikInventoryAndKiosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');
        $this->seed([
            RoomAndUserSeeder::class,
            LogistikInventorySeeder::class,
        ]);
    }

    public function test_logistik_rbac_isolates_roles_and_blocks_other_rooms(): void
    {
        /** @var User $adminProvost */
        $adminProvost = User::query()->where('username', 'admin_provost')->firstOrFail();
        /** @var User $peminjam */
        $peminjam = User::query()->where('username', 'peminjam_logistik')->firstOrFail();
        /** @var User $petugasPiket */
        $petugasPiket = User::query()->where('username', 'piket_logistik')->firstOrFail();
        /** @var User $pimpinan */
        $pimpinan = User::query()->where('username', 'pimpinan_logistik')->firstOrFail();

        // Ruang lain tidak boleh mengakses Ruang Logistik
        $this->actingAs($adminProvost)->get('/ruang/logistik/barang')->assertForbidden();
        $this->actingAs($adminProvost)->get('/ruang/logistik/kios')->assertForbidden();

        // Peminjam tidak boleh ke ruang lain, tidak boleh ke kategori/pengaturan/kios, boleh ke daftar peminjaman sendiri
        $this->actingAs($peminjam)->get('/ruang/provost')->assertForbidden();
        $this->actingAs($peminjam)->get('/ruang/logistik/kategori')->assertForbidden();
        $this->actingAs($peminjam)->get('/ruang/logistik/kios')->assertForbidden();
        $this->actingAs($peminjam)->get('/ruang/logistik/peminjaman')->assertOk();

        // Petugas piket boleh akses kios & pendaftaran wajah, tapi tidak boleh ke pengaturan/master kategori
        $this->actingAs($petugasPiket)->get('/ruang/logistik/kios')->assertOk();
        $this->actingAs($petugasPiket)->get('/ruang/logistik/wajah')->assertOk();
        $this->actingAs($petugasPiket)->get('/ruang/logistik/pengaturan')->assertForbidden();

        // Pimpinan boleh lihat riwayat shift & daftar barang, tidak boleh ubah pengaturan
        $this->actingAs($pimpinan)->get('/ruang/logistik/riwayat-shift')->assertOk();
        $this->actingAs($pimpinan)->get('/ruang/logistik/barang')->assertOk();
        $this->actingAs($pimpinan)->get('/ruang/logistik/pengaturan')->assertForbidden();
    }

    public function test_loan_approval_issues_ba_pinjam_pakai_pdf_and_hides_borrowed_serialized_item(): void
    {
        /** @var User $adminLogistik */
        $adminLogistik = User::query()->where('username', 'admin_logistik')->firstOrFail();
        /** @var User $peminjam */
        $peminjam = User::query()->where('username', 'peminjam_logistik')->firstOrFail();
        /** @var LogItem $ht */
        $ht = LogItem::query()->where('code', 'LOG-HT-001')->firstOrFail();

        // Peminjam mengajukan peminjaman
        $this->actingAs($peminjam)
            ->post('/ruang/logistik/peminjaman', [
                'loan_type' => 'pinjam_pakai',
                'purpose' => 'Dukungan komunikasi posko lapangan',
                'destination' => 'Sektor Timur',
                'start_date' => today()->toDateString(),
                'due_date' => today()->addDays(5)->toDateString(),
                'item_ids' => [$ht->id],
                'accessory_name' => [$ht->id => 'Charger Meja'],
                'accessory_qty' => [$ht->id => 1],
            ])
            ->assertRedirect();

        /** @var LogLoan $loan */
        $loan = LogLoan::query()->latest('id')->firstOrFail();
        $this->assertSame(LoanStatus::Diajukan, $loan->status);

        // Barang yang sedang dalam pengajuan aktif tidak boleh muncul sebagai pilihan baru
        $this->actingAs($peminjam)
            ->get('/ruang/logistik/peminjaman/ajukan')
            ->assertOk()
            ->assertDontSee('LOG-HT-001');

        // Admin menyetujui -> status Disetujui + BA Pinjam Pakai PDF + halaman verifikasi QR publik 200 OK
        $this->actingAs($adminLogistik)
            ->post("/ruang/logistik/peminjaman/{$loan->id}/setujui")
            ->assertRedirect("/ruang/logistik/peminjaman/{$loan->id}");

        $loan->refresh();
        $this->assertSame(LoanStatus::Disetujui, $loan->status);

        /** @var LogBaDocument $ba */
        $ba = LogBaDocument::query()->where('loan_id', $loan->id)->firstOrFail();
        $this->assertMatchesRegularExpression('/^\d{3}\/BA-PP\/[IVX]+\/\d{4}$/', $ba->number);
        Storage::disk('local')->assertExists($ba->pdf_path);

        // PDF download route works
        $this->actingAs($adminLogistik)
            ->get("/ruang/logistik/berita-acara/{$ba->id}")
            ->assertOk();

        // Public QR verification route works without auth
        $this->post('/logout');
        $this->get("/verifikasi/{$ba->verification_code}")
            ->assertOk()
            ->assertSee($ba->number)
            ->assertSee('TERVERIFIKASI SAH');
    }

    public function test_kios_keluar_and_masuk_flow_with_face_mismatch_block_override_and_ba_issuance(): void
    {
        /** @var User $piket */
        $piket = User::query()->where('username', 'piket_logistik')->firstOrFail();
        /** @var User $peminjam */
        $peminjam = User::query()->where('username', 'peminjam_logistik')->firstOrFail();
        /** @var LogItem $drone */
        $drone = LogItem::query()->where('code', 'LOG-DRN-001')->firstOrFail();
        /** @var LogKiosDevice $kiosOut */
        $kiosOut = LogKiosDevice::query()->where('direction', 'keluar')->firstOrFail();
        /** @var LogKiosDevice $kiosIn */
        $kiosIn = LogKiosDevice::query()->where('direction', 'masuk')->firstOrFail();

        // Daftarkan descriptor wajah referensi (128 angka = 0.1) untuk peminjam
        $referenceDescriptor = array_fill(0, 128, 0.1);
        $peminjam->update([
            'face_descriptor' => $referenceDescriptor,
            'face_enrolled_at' => now(),
        ]);

        // Fake 1x1 PNG base64 data URL
        $samplePhoto = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

        // 1. Scan kartu dengan wajah BERBEDA (descriptor 0.9) -> DIBLOKIR
        $mismatchDescriptor = array_fill(0, 128, 0.9);
        $this->actingAs($piket)
            ->post("/ruang/logistik/kios/{$kiosOut->token}/scan", [
                'code' => 'CARD-BTK-001',
                'photo_data' => $samplePhoto,
                'face_descriptor' => json_encode($mismatchDescriptor),
            ])
            ->assertRedirect("/ruang/logistik/kios/{$kiosOut->token}");

        $this->assertDatabaseHas('log_gate_scans', [
            'user_id' => $peminjam->id,
            'face_result' => FaceResult::Mismatch->value,
        ]);

        // 2. Operator melakukan override dengan alasan -> scan ulang kartu berhasil
        $this->actingAs($piket)
            ->post("/ruang/logistik/kios/{$kiosOut->token}/face-override", [
                'reason' => 'Pencahayaan lorong gudang redup, identitas KTA cocok.',
            ])
            ->assertRedirect("/ruang/logistik/kios/{$kiosOut->token}");

        $this->actingAs($piket)
            ->post("/ruang/logistik/kios/{$kiosOut->token}/scan", [
                'code' => 'CARD-BTK-001',
                'photo_data' => $samplePhoto,
                'face_descriptor' => json_encode($mismatchDescriptor),
            ])
            ->assertRedirect("/ruang/logistik/kios/{$kiosOut->token}");

        // 3. Scan barang di Kios Keluar -> buat peminjaman piket_shift otomatis -> Selesaikan -> BA Serah Terima terbit
        $this->actingAs($piket)
            ->post("/ruang/logistik/kios/{$kiosOut->token}/scan", [
                'code' => 'LOG-DRN-001',
                'photo_data' => $samplePhoto,
            ])
            ->assertRedirect("/ruang/logistik/kios/{$kiosOut->token}");

        $this->actingAs($piket)
            ->post("/ruang/logistik/kios/{$kiosOut->token}/finish")
            ->assertRedirect("/ruang/logistik/kios/{$kiosOut->token}");

        $drone->refresh();
        $this->assertSame(ItemStatus::Dipinjam, $drone->status);
        $this->assertDatabaseHas('log_ba_documents', [
            'type' => 'serah_terima',
            'subject_user_id' => $peminjam->id,
        ]);

        // 4. Kios Masuk: scan kartu (wajah COCOK 0.1) -> pilih pinjaman otomatis -> scan barang -> ubah kondisi -> Selesaikan -> BA Pengembalian terbit
        $this->actingAs($piket)
            ->post("/ruang/logistik/kios/{$kiosIn->token}/scan", [
                'code' => 'CARD-BTK-001',
                'photo_data' => $samplePhoto,
                'face_descriptor' => json_encode($referenceDescriptor),
            ])
            ->assertRedirect("/ruang/logistik/kios/{$kiosIn->token}");

        $this->actingAs($piket)
            ->post("/ruang/logistik/kios/{$kiosIn->token}/scan", [
                'code' => 'LOG-DRN-001',
                'photo_data' => $samplePhoto,
            ])
            ->assertRedirect("/ruang/logistik/kios/{$kiosIn->token}");

        $this->actingAs($piket)
            ->post("/ruang/logistik/kios/{$kiosIn->token}/finish")
            ->assertRedirect("/ruang/logistik/kios/{$kiosIn->token}");

        $drone->refresh();
        $this->assertSame(ItemStatus::Tersedia, $drone->status);
        $this->assertSame(ItemCondition::Baik, $drone->condition);
        $this->assertDatabaseHas('log_ba_documents', [
            'type' => 'pengembalian',
            'subject_user_id' => $peminjam->id,
        ]);

        // 5. Tutup shift dari kios
        $this->actingAs($piket)
            ->post("/ruang/logistik/kios/{$kiosIn->token}/shift/close")
            ->assertRedirect('/ruang/logistik/kios');

        $shift = LogPiketShift::query()->where('user_id', $piket->id)->firstOrFail();
        $this->assertSame('tutup', $shift->status->value);
    }

    public function test_barcode_label_printing_and_private_face_enrollment_endpoints(): void
    {
        /** @var User $adminLogistik */
        $adminLogistik = User::query()->where('username', 'admin_logistik')->firstOrFail();
        /** @var User $peminjam */
        $peminjam = User::query()->where('username', 'peminjam_logistik')->firstOrFail();
        /** @var LogItem $ht */
        $ht = LogItem::query()->where('code', 'LOG-HT-001')->firstOrFail();

        $this->actingAs($adminLogistik)
            ->post('/ruang/logistik/label-barcode/cetak', [
                'item_ids' => [$ht->id],
                'copies' => 2,
            ])
            ->assertOk()
            ->assertSee('LOG-HT-001')
            ->assertSee('Total Label:');

        $samplePhoto = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';
        $descriptor = array_fill(0, 128, 0.25);

        $this->actingAs($adminLogistik)
            ->post("/ruang/logistik/wajah/{$peminjam->id}", [
                'descriptor' => json_encode($descriptor),
                'photo_data' => $samplePhoto,
            ])
            ->assertRedirect('/ruang/logistik/wajah');

        $peminjam->refresh();
        $this->assertTrue($peminjam->hasFace());
        Storage::disk('local')->assertExists($peminjam->face_photo_path);

        // Private face photo endpoint accessible by authorized Logistik officer, blocked for guest
        $this->actingAs($adminLogistik)
            ->get("/ruang/logistik/wajah/{$peminjam->id}/foto")
            ->assertOk();

        $this->post('/logout');
        $this->get("/ruang/logistik/wajah/{$peminjam->id}/foto")
            ->assertRedirect('/login');
    }

    public function test_weapon_seeder_imports_weapons_and_inventory_filters_work(): void
    {
        $this->seed(LogistikWeaponSeeder::class);

        $this->assertDatabaseMissing('log_items', ['code' => 'LOG-HT-001']);
        $this->assertDatabaseMissing('log_items', ['code' => 'LOG-DRN-001']);
        $this->assertSame(767, LogItem::query()->count());

        $this->assertDatabaseHas('log_categories', [
            'code' => 'SENJATA',
            'name' => 'Senjata',
        ]);

        /** @var User $adminLogistik */
        $adminLogistik = User::query()->where('username', 'admin_logistik')->firstOrFail();

        $this->actingAs($adminLogistik)
            ->get(route('rooms.logistik.items.index', ['weapon_type' => 'GLOCK 17 KAL 9MM']))
            ->assertOk()
            ->assertSee('HPL 349')
            ->assertSee('MIMBARANTO')
            ->assertDontSee('323 4757');

        $this->actingAs($adminLogistik)
            ->get(route('rooms.logistik.items.index', ['deployment_status' => 'PAPUA']))
            ->assertOk()
            ->assertSee('MELIA ROZA')
            ->assertSee('XM 574242')
            ->assertDontSee('FRANS HEZKIEL');

        $this->actingAs($adminLogistik)
            ->get(route('rooms.logistik.items.index', ['q' => 'FRANS HEZKIEL']))
            ->assertOk()
            ->assertSee('323 4757')
            ->assertSee('ORGANIK');

        $this->actingAs($adminLogistik)
            ->get(route('rooms.logistik.labels.index', ['weapon_type' => 'GLOCK 17 KAL 9MM', 'deployment_status' => 'DI ANGGOTA']))
            ->assertOk()
            ->assertSee('HPL 349')
            ->assertSee('MIMBARANTO')
            ->assertDontSee('323 4757');

        // 1. Sinkronisasi ke Kendali Senpi (log_firearms) + filter di Gudang Senpi
        $this->assertGreaterThanOrEqual(767, LogFirearm::query()->count());
        $this->actingAs($adminLogistik)
            ->get(route('rooms.logistik.warehouse.index', ['firearm_type' => 'STEYR SSG 08 KAL 7.62']))
            ->assertOk()
            ->assertSee('3115 277');

        // 2. Export CSV & Cetak Rekap A4 sesuai filter
        $csvResponse = $this->actingAs($adminLogistik)
            ->get(route('rooms.logistik.items.export-csv', ['weapon_type' => 'STEYR SSG 08 KAL 7.62']))
            ->assertOk();
        $this->assertStringContainsString('3115 277', $csvResponse->streamedContent());

        $this->actingAs($adminLogistik)
            ->get(route('rooms.logistik.items.print', ['attention' => '1']))
            ->assertOk()
            ->assertSee('3115 277')
            ->assertSee('95893')
            ->assertDontSee('323 4757');

        // 3. Rekap Senpi per Personel (menampilkan laras panjang + senpi pendek di 1 personel)
        $this->actingAs($adminLogistik)
            ->get(route('rooms.logistik.personnel-weapons.index', ['q' => 'MIMBARANTO']))
            ->assertOk()
            ->assertSee('3120 096')
            ->assertSee('HPL 349');

        // 4. Riwayat Perpindahan Pemegang (Custody Log) tercatat saat item diubah
        /** @var LogItem $sampleWeapon */
        $sampleWeapon = LogItem::query()->where('serial_number', '323 4757')->firstOrFail();

        $this->actingAs($adminLogistik)
            ->put(route('rooms.logistik.items.update', $sampleWeapon), [
                'category_id' => $sampleWeapon->category_id,
                'location_id' => $sampleWeapon->location_id,
                'code' => $sampleWeapon->code,
                'barcode' => $sampleWeapon->barcode,
                'name' => $sampleWeapon->name,
                'brand' => $sampleWeapon->brand,
                'model' => $sampleWeapon->model,
                'weapon_group' => $sampleWeapon->weapon_group,
                'serial_number' => $sampleWeapon->serial_number,
                'holder_name' => null,
                'holder_rank' => null,
                'holder_nrp' => null,
                'deployment_status' => 'GUDANG',
                'condition' => ItemCondition::Baik->value,
                'status' => ItemStatus::Tersedia->value,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('log_item_custody_logs', [
            'item_id' => $sampleWeapon->id,
            'previous_deployment' => 'ORGANIK',
            'new_deployment' => 'GUDANG',
        ]);

        // 5. Dashboard Ruangan Logistik menampilkan rekapitulasi senpi & keterangan tersinkron live (Opsi 10 + Opsi 7)
        $this->actingAs($adminLogistik)
            ->get(route('rooms.dashboard', 'logistik'))
            ->assertOk()
            ->assertSee('LIVE GATE SCANNER')
            ->assertSee('Sedang Keluar / Piket (0)')
            ->assertSee('Riwayat Keluar–Masuk (0)')
            ->assertSee('RAK A')
            ->assertSee('STEYR AUG A3 SF')
            ->assertSee('ORGANIK')
            ->assertSee('GUDANG')
            ->assertSee('PAPUA')
            ->assertSee('19/3/25 LARAS KEMBUNG');

        // 6. Scan Keluar & Masuk Senjata tersinkron ke Inventaris, Custody Log, Kendali Senpi, dan Monitor Dashboard
        $this->actingAs($adminLogistik)
            ->postJson(route('rooms.logistik.scan.process'), [
                'barcode' => '323 4777',
                'movement_type' => 'out',
                'quantity' => 1,
                'source_destination' => 'PAPUA',
                'partner_name' => 'BRIPDA TEST SCAN',
                'scan_method' => 'scanner_device',
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('log_items', [
            'serial_number' => '323 4777',
            'deployment_status' => 'PAPUA',
            'holder_name' => 'BRIPDA TEST SCAN',
            'status' => ItemStatus::Dipinjam->value,
        ]);

        // Tidak boleh di-scan KELUAR lagi sebelum dikembalikan
        $this->actingAs($adminLogistik)
            ->postJson(route('rooms.logistik.scan.process'), [
                'barcode' => '323 4777',
                'movement_type' => 'out',
                'quantity' => 1,
            ])
            ->assertStatus(422)
            ->assertJsonPath('success', false);

        $this->actingAs($adminLogistik)
            ->get(route('rooms.dashboard', 'logistik'))
            ->assertOk()
            ->assertSee('Sedang Keluar / Piket (1)')
            ->assertSee('323 4777')
            ->assertSee('BRIPDA TEST SCAN');

        // Scan MASUK menandakan senjata sudah DIKEMBALIKAN ke Gudang & pemegang dibersihkan
        $this->actingAs($adminLogistik)
            ->postJson(route('rooms.logistik.scan.process'), [
                'barcode' => '323 4777',
                'movement_type' => 'in',
                'quantity' => 1,
                'scan_method' => 'scanner_device',
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('log_items', [
            'serial_number' => '323 4777',
            'deployment_status' => 'GUDANG',
            'holder_name' => null,
            'status' => ItemStatus::Tersedia->value,
            'quantity' => 1,
        ]);

        // Setelah scan masuk, daftar Sedang Keluar / Piket kembali 0 (kosong), namun riwayat tetap tersimpan
        $this->actingAs($adminLogistik)
            ->get(route('rooms.dashboard', 'logistik'))
            ->assertOk()
            ->assertSee('Sedang Keluar / Piket (0)')
            ->assertSee('Riwayat Keluar–Masuk (2)');

        // Uji peringatan 15 menit pertama & 15-30 menit setelah lepas piket 12 jam (08:00 / 20:00)
        /** @var InventoryService $inv */
        $inv = app(InventoryService::class);
        $morningWindow = $inv->resolvePiketShiftWindow(Carbon::parse('2026-12-06 08:15:00', 'Asia/Jakarta'));
        $this->assertSame('Piket Pagi (08:00–20:00)', $morningWindow['label']);
        $this->assertSame('2026-12-06 20:00:00', $morningWindow['due_at']->format('Y-m-d H:i:s'));

        $nightWindow = $inv->resolvePiketShiftWindow(Carbon::parse('2026-12-06 20:30:00', 'Asia/Jakarta'));
        $this->assertSame('Piket Malam (20:00–08:00)', $nightWindow['label']);
        $this->assertSame('2026-12-07 08:00:00', $nightWindow['due_at']->format('Y-m-d H:i:s'));

        // Ambil 2 senjata sekaligus oleh 1 orang piket (tanpa batasan jumlah senjata)
        $this->actingAs($adminLogistik)->postJson(route('rooms.logistik.scan.process'), [
            'barcode' => '323 4777',
            'movement_type' => 'out',
            'quantity' => 1,
            'source_destination' => 'Piket Pos 1',
            'partner_name' => 'BRIPDA MULTI',
        ])->assertOk();

        $this->actingAs($adminLogistik)->postJson(route('rooms.logistik.scan.process'), [
            'barcode' => 'H184 088',
            'movement_type' => 'out',
            'quantity' => 1,
            'source_destination' => 'Piket Pos 1',
            'partner_name' => 'BRIPDA MULTI',
        ])->assertOk();

        // Simulasikan lewat 10 menit (15 menit pertama) dan lewat 22 menit (15-30 menit)
        $mv1 = LogStockMovement::query()->where('movement_type', 'out')->latest('id')->firstOrFail();
        $mv1->update(['shift_due_at' => now('Asia/Jakarta')->subMinutes(10)]);
        $this->assertSame('warn_15', $inv->evaluateShiftAlert($mv1->fresh())['level']);

        $mv1->update(['shift_due_at' => now('Asia/Jakarta')->subMinutes(22)]);
        $this->assertSame('warn_30', $inv->evaluateShiftAlert($mv1->fresh())['level']);

        $this->actingAs($adminLogistik)
            ->get(route('rooms.dashboard', 'logistik'))
            ->assertOk()
            ->assertSee('PERINGATAN LEPAS PIKET 12 JAM')
            ->assertSee('PERINGATAN 15–30 MNT');

        // Scan MASUK kembali untuk mereset status senjata ke GUDANG (siap untuk piket 12 jam berikutnya)
        $this->actingAs($adminLogistik)
            ->postJson(route('rooms.logistik.scan.process'), [
                'barcode' => '323 4777',
                'movement_type' => 'in',
                'quantity' => 1,
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        // Tidak boleh di-scan MASUK lagi jika sudah berada di GUDANG
        $this->actingAs($adminLogistik)
            ->postJson(route('rooms.logistik.scan.process'), [
                'barcode' => '323 4777',
                'movement_type' => 'in',
                'quantity' => 1,
            ])
            ->assertStatus(422)
            ->assertJsonPath('success', false);

        // Live monitor JSON endpoint (tanpa refresh halaman) mendukung filter mode=in / mode=out
        $this->actingAs($adminLogistik)
            ->getJson(route('rooms.logistik.scan.monitor', ['mode' => 'in']))
            ->assertOk()
            ->assertJsonPath('recent_scans.0.movement_type', 'in');

        $this->actingAs($adminLogistik)
            ->getJson(route('rooms.logistik.scan.monitor', ['mode' => 'out']))
            ->assertOk()
            ->assertJsonPath('recent_scans.0.movement_type', 'out');
    }
}
