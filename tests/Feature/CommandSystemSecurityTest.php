<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Document;
use App\Models\LogFirearm;
use App\Models\LogFirearmPermit;
use App\Models\LogFirearmPiketLog;
use App\Models\OpsMediaDocumentation;
use App\Models\Room;
use App\Models\RoomActivity;
use App\Models\User;
use Database\Seeders\RoomAndUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CommandSystemSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->seed(RoomAndUserSeeder::class);
    }

    public function test_central_login_redirects_superadmin_and_room_admin_to_isolated_destinations(): void
    {
        $superLogin = $this->post('/login', [
            'username' => 'superadmin',
            'password' => 'AdminKantor#2026',
        ]);

        $superLogin->assertRedirect('/super-admin/portal');
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'login',
            'table_name' => 'users',
        ]);

        $this->post('/logout')->assertRedirect('/login');

        $roomLogin = $this->post('/login', [
            'username' => 'admin_logistik',
            'password' => 'password123',
        ]);

        $roomLogin->assertRedirect('/ruang/logistik');
    }

    public function test_admin_logistik_is_forbidden_from_super_admin_portal_and_provost_room(): void
    {
        /** @var User $adminLogistik */
        $adminLogistik = User::query()->where('username', 'admin_logistik')->firstOrFail();

        $this->actingAs($adminLogistik)
            ->get('/super-admin/portal')
            ->assertForbidden();

        $this->actingAs($adminLogistik)
            ->get('/ruang/provost')
            ->assertForbidden();

        $this->actingAs($adminLogistik)
            ->get('/ruang/provost/arsip-abk')
            ->assertForbidden();

        $this->actingAs($adminLogistik)
            ->get('/ruang/perencanaan/dokumen-renja')
            ->assertForbidden();

        $this->actingAs($adminLogistik)
            ->get('/ruang/yanma/kendaraan-dinas')
            ->assertForbidden();
    }

    public function test_admin_logistik_is_forbidden_from_downloading_or_deleting_provost_document_anti_idor(): void
    {
        /** @var User $adminLogistik */
        $adminLogistik = User::query()->where('username', 'admin_logistik')->firstOrFail();
        /** @var User $adminProvost */
        $adminProvost = User::query()->where('username', 'admin_provost')->firstOrFail();
        /** @var Room $provostRoom */
        $provostRoom = Room::query()->where('slug', 'provost')->firstOrFail();

        $privatePath = 'rooms/provost/documents/rahasia-provost.pdf';
        Storage::disk('local')->put($privatePath, '%PDF-1.4 Rahasia Disiplin Provost');

        $provostDocument = Document::query()->create([
            'room_id' => $provostRoom->id,
            'uploaded_by' => $adminProvost->id,
            'title' => 'Berkas Pemeriksaan Internal Provost',
            'category' => 'Rahasia',
            'file_path' => $privatePath,
            'original_name' => 'rahasia-provost.pdf',
            'file_type' => 'pdf',
            'file_size' => 2048,
            'visibility' => 'room_only',
        ]);

        // Vector 1: Direct access to Provost URL prefix -> 403 via EnsureRoomAccess
        $this->actingAs($adminLogistik)
            ->get("/ruang/provost/arsip/{$provostDocument->id}/unduh")
            ->assertForbidden();

        $this->actingAs($adminLogistik)
            ->delete("/ruang/provost/arsip/{$provostDocument->id}")
            ->assertForbidden();

        // Vector 2: Parameter tampering (IDOR) using own /ruang/logistik prefix with Provost document ID -> 403 via controller anti-IDOR check
        $this->actingAs($adminLogistik)
            ->get("/ruang/logistik/arsip/{$provostDocument->id}/unduh")
            ->assertForbidden();

        $this->actingAs($adminLogistik)
            ->delete("/ruang/logistik/arsip/{$provostDocument->id}")
            ->assertForbidden();

        // Confirm file & DB record remain completely intact
        $this->assertDatabaseHas('documents', ['id' => $provostDocument->id]);
        Storage::disk('local')->assertExists($privatePath);
    }

    public function test_superadmin_can_access_portal_and_all_nine_rooms_and_special_modules(): void
    {
        /** @var User $superAdmin */
        $superAdmin = User::query()->where('username', 'superadmin')->firstOrFail();

        $portalResponse = $this->actingAs($superAdmin)->get('/super-admin/portal');
        $portalResponse->assertOk();
        $portalResponse->assertSee('Masuk Ruangan');

        $allSlugs = [
            'logistik',
            'tik',
            'provost',
            'keuangan',
            'taud',
            'ops',
            'sdm',
            'perencanaan',
            'yanma',
        ];

        $this->assertCount(10, Room::all());

        foreach ($allSlugs as $slug) {
            $response = $this->actingAs($superAdmin)->get("/ruang/{$slug}");
            $response->assertOk();
            $response->assertSee('Ganti Ruangan (Portal)');

            $this->actingAs($superAdmin)->get("/ruang/{$slug}/arsip")->assertOk();
            $this->actingAs($superAdmin)->get("/ruang/{$slug}/kegiatan")->assertOk();
        }

        // Verify all 4 final specialized room modules + placeholder routes return 200 OK
        $specialPaths = [
            '/ruang/logistik/senpi-piket',
            '/ruang/logistik/izin-senpi',
            '/ruang/logistik/gudang-senpi',
            '/ruang/logistik/perawatan-senpi',
            '/ruang/perencanaan/dokumen-renja',
            '/ruang/perencanaan/realisasi-sakti',
            '/ruang/perencanaan/rapat-anev',
            '/ruang/perencanaan/usulan-anggaran',
            '/ruang/perencanaan/laporan-pasgegana',
            '/ruang/provost/arsip-abk',
            '/ruang/provost/absen-bulanan',
            '/ruang/provost/pembinaan-disiplin',
            '/ruang/yanma/kendaraan-dinas',
            '/ruang/yanma/gedung-pemondokan',
            '/ruang/yanma/protokoler-korsik',
            '/ruang/yanma/penjagaan-markas',
            '/ruang/yanma/pelayanan-umum',
            '/ruang/tik/modul/jaringan-radio',
            '/ruang/keuangan/modul/perwabkeu',
            '/ruang/taud/modul/surat-menyurat',
            '/ruang/ops/laporan-operasional',
            '/ruang/ops/upload-berkas',
            '/ruang/ops/surat-administrasi',
            '/ruang/ops/dokumentasi-media',
            '/ruang/sdm/modul/personel-ukp',
        ];

        foreach ($specialPaths as $path) {
            $this->actingAs($superAdmin)->get($path)->assertOk();
        }
    }

    public function test_private_document_upload_download_delete_and_automatic_audit_trail(): void
    {
        /** @var User $adminLogistik */
        $adminLogistik = User::query()->where('username', 'admin_logistik')->firstOrFail();

        $upload = UploadedFile::fake()->create('laporan-senpi.pdf', 256, 'application/pdf');

        $this->actingAs($adminLogistik)
            ->post('/ruang/logistik/arsip', [
                'title' => 'Laporan Bulanan Gudang Senpi',
                'category' => 'Laporan',
                'visibility' => 'room_only',
                'notes' => 'Arsip rahasia logistik',
                'file' => $upload,
            ])
            ->assertRedirect('/ruang/logistik/arsip');

        $doc = Document::query()->where('title', 'Laporan Bulanan Gudang Senpi')->firstOrFail();
        Storage::disk('local')->assertExists($doc->file_path);

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $adminLogistik->id,
            'action' => 'create',
            'table_name' => 'documents',
            'record_id' => $doc->id,
        ]);

        $this->actingAs($adminLogistik)
            ->get("/ruang/logistik/arsip/{$doc->id}/unduh")
            ->assertOk();

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $adminLogistik->id,
            'action' => 'download',
            'table_name' => 'documents',
            'record_id' => $doc->id,
        ]);

        $this->actingAs($adminLogistik)
            ->delete("/ruang/logistik/arsip/{$doc->id}")
            ->assertRedirect('/ruang/logistik/arsip');

        Storage::disk('local')->assertMissing($doc->file_path);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $adminLogistik->id,
            'action' => 'delete',
            'table_name' => 'documents',
            'record_id' => $doc->id,
        ]);
    }

    public function test_logistik_firearm_piket_transaction_cleaning_sync_and_simsa_expiry_alerts(): void
    {
        /** @var User $adminLogistik */
        $adminLogistik = User::query()->where('username', 'admin_logistik')->firstOrFail();
        /** @var Room $logRoom */
        $logRoom = Room::query()->where('slug', 'logistik')->firstOrFail();

        // 1. Add master firearm
        $this->actingAs($adminLogistik)
            ->post('/ruang/logistik/gudang-senpi/inventaris', [
                'serial_number' => 'GLOCK17-9901',
                'firearm_type' => 'Glock 17 Gen 5',
                'caliber' => '9x19mm',
                'condition' => 'baik',
                'status' => 'di_gudang',
                'ammo_stock' => 50,
                'rack_location' => 'Rak A-02',
            ])
            ->assertRedirect('/ruang/logistik/gudang-senpi');

        $firearm = LogFirearm::query()->where('serial_number', 'GLOCK17-9901')->firstOrFail();
        $this->assertSame('di_gudang', $firearm->status);

        // 2. Checkout firearm for piket -> status transitions to dipakai_piket & deducts ammo atomically
        $this->actingAs($adminLogistik)
            ->post('/ruang/logistik/senpi-piket', [
                'log_firearm_id' => $firearm->id,
                'borrower_name' => 'Andi Saputra',
                'borrower_nrp' => '92010555',
                'borrower_rank' => 'Bripka',
                'duty_post' => 'Piket Gerbang Utama',
                'ammo_out' => 15,
            ])
            ->assertRedirect('/ruang/logistik/senpi-piket');

        $firearm->refresh();
        $this->assertSame('dipakai_piket', $firearm->status);
        $this->assertSame(35, $firearm->ammo_stock);

        // 3. Return firearm -> status reverts to di_gudang & restores returned ammo
        $piketLog = LogFirearmPiketLog::query()->where('log_firearm_id', $firearm->id)->firstOrFail();
        $this->actingAs($adminLogistik)
            ->post("/ruang/logistik/senpi-piket/{$piketLog->id}/kembalikan", [
                'ammo_returned' => 15,
                'return_condition' => 'baik',
                'notes' => 'Lengkap dan bersih',
            ])
            ->assertRedirect('/ruang/logistik/senpi-piket');

        $firearm->refresh();
        $this->assertSame('di_gudang', $firearm->status);
        $this->assertSame(50, $firearm->ammo_stock);

        // 4. Cleaning log updates last_cleaned_at automatically
        $this->assertNull($firearm->last_cleaned_at);
        $this->actingAs($adminLogistik)
            ->post('/ruang/logistik/perawatan-senpi', [
                'log_firearm_id' => $firearm->id,
                'cleaned_at' => now()->toDateTimeString(),
                'technician_name' => 'Bripka Hendra',
                'maintenance_type' => 'Pembersihan Laras',
                'condition_after' => 'baik',
            ])
            ->assertRedirect('/ruang/logistik/perawatan-senpi');

        $firearm->refresh();
        $this->assertNotNull($firearm->last_cleaned_at);

        // 5. SIMSA expiry warning (< 30 days) and expired badges
        $expiringPermit = LogFirearmPermit::query()->create([
            'room_id' => $logRoom->id,
            'log_firearm_id' => $firearm->id,
            'uploaded_by' => $adminLogistik->id,
            'permit_type' => 'SIMSA',
            'permit_number' => 'SIMSA-SOON-01',
            'holder_name' => 'Budi',
            'holder_nrp' => '90010001',
            'holder_rank' => 'Iptu',
            'issued_date' => today()->subMonths(11)->toDateString(),
            'expired_date' => today()->addDays(12)->toDateString(),
        ]);

        $expiredPermit = LogFirearmPermit::query()->create([
            'room_id' => $logRoom->id,
            'log_firearm_id' => $firearm->id,
            'uploaded_by' => $adminLogistik->id,
            'permit_type' => 'SIMSA',
            'permit_number' => 'SIMSA-EXP-02',
            'holder_name' => 'Candra',
            'holder_nrp' => '90010002',
            'holder_rank' => 'Aipda',
            'issued_date' => today()->subMonths(14)->toDateString(),
            'expired_date' => today()->subDays(2)->toDateString(),
        ]);

        $this->assertTrue($expiringPermit->isExpiringSoon());
        $this->assertFalse($expiringPermit->isExpired());
        $this->assertTrue($expiredPermit->isExpired());

        $permitPage = $this->actingAs($adminLogistik)->get('/ruang/logistik/izin-senpi');
        $permitPage->assertOk();
        $permitPage->assertSee('Segera Habis');
        $permitPage->assertSee('Kedaluwarsa');

        $this->assertGreaterThan(5, ActivityLog::query()->count());
    }

    public function test_perencanaan_provost_and_yanma_modules_persist_data_and_block_cross_room_activity_idor(): void
    {
        /** @var User $adminRen */
        $adminRen = User::query()->where('username', 'admin_perencanaan')->firstOrFail();
        /** @var User $adminProvost */
        $adminProvost = User::query()->where('username', 'admin_provost')->firstOrFail();
        /** @var User $adminYanma */
        $adminYanma = User::query()->where('username', 'admin_yanma')->firstOrFail();
        /** @var User $adminLogistik */
        $adminLogistik = User::query()->where('username', 'admin_logistik')->firstOrFail();
        /** @var Room $provostRoom */
        $provostRoom = Room::query()->where('slug', 'provost')->firstOrFail();

        // Perencanaan CRUD
        $this->actingAs($adminRen)
            ->post('/ruang/perencanaan/dokumen-renja', [
                'fiscal_year' => 2026,
                'category' => 'DIPA',
                'document_number' => 'DIPA-2026-01',
                'title' => 'DIPA Induk Satuan 2026',
                'budget_ceiling' => 2500000000,
                'status' => 'final',
            ])
            ->assertRedirect('/ruang/perencanaan/dokumen-renja');

        $this->assertDatabaseHas('ren_planning_documents', ['title' => 'DIPA Induk Satuan 2026']);

        // Provost ABK Private Upload
        $abkFile = UploadedFile::fake()->create('abk-desember.pdf', 120, 'application/pdf');
        $this->actingAs($adminProvost)
            ->post('/ruang/provost/arsip-abk', [
                'year' => 2026,
                'month' => 12,
                'title' => 'ABK Desember 2026',
                'member_count' => 50,
                'file' => $abkFile,
            ])
            ->assertRedirect('/ruang/provost/arsip-abk');

        $this->assertDatabaseHas('provost_abk_archives', ['title' => 'ABK Desember 2026']);

        // Yanma Vehicle CRUD
        $this->actingAs($adminYanma)
            ->post('/ruang/yanma/kendaraan-dinas', [
                'vehicle_plate' => 'VIII-9900-33',
                'vehicle_name' => 'Toyota Hilux Double Cabin',
                'vehicle_type' => 'Roda 4',
                'service_purpose' => 'Operasional Yanma',
                'driver_name' => 'Bripda Rian',
                'condition_status' => 'siap',
            ])
            ->assertRedirect('/ruang/yanma/kendaraan-dinas');

        $this->assertDatabaseHas('yanma_vehicles', ['vehicle_plate' => 'VIII-9900-33']);

        // Cross-room Activity Anti-IDOR check
        $provostActivity = RoomActivity::query()->create([
            'room_id' => $provostRoom->id,
            'created_by' => $adminProvost->id,
            'title' => 'Razia Gaktibplin Internal',
            'activity_date' => today()->toDateString(),
            'status' => 'ongoing',
        ]);

        $this->actingAs($adminLogistik)
            ->delete("/ruang/logistik/kegiatan/{$provostActivity->id}")
            ->assertForbidden();

        $this->assertDatabaseHas('room_activities', ['id' => $provostActivity->id]);
    }

    public function test_security_headers_and_login_rate_limiting_are_enforced(): void
    {
        $response = $this->get('/login');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'username' => 'admin_logistik',
                'password' => 'wrong-password',
            ])->assertSessionHasErrors('username');
        }

        $throttled = $this->from('/login')->post('/login', [
            'username' => 'admin_logistik',
            'password' => 'wrong-password',
        ]);

        $throttled->assertRedirect('/login');
        $throttled->assertSessionHasErrors('username');
    }

    public function test_ops_modules_crud_file_verification_and_rbac_isolation(): void
    {
        /** @var User $adminOps */
        $adminOps = User::query()->where('username', 'admin_ops')->firstOrFail();
        /** @var User $adminLogistik */
        $adminLogistik = User::query()->where('username', 'admin_logistik')->firstOrFail();

        // Admin Logistik cannot access Ops modules
        $this->actingAs($adminLogistik)
            ->get('/ruang/ops/laporan-operasional')
            ->assertForbidden();

        // 1. Operational Report
        $this->actingAs($adminOps)
            ->post('/ruang/ops/laporan-operasional', [
                'report_type' => 'Situasi & Kondisi',
                'report_date' => today()->toDateString(),
                'title' => 'Laporan Situasi Siaga Natal & Tahun Baru',
                'submitted_by_staff' => 'Briptu Raka',
                'completeness_status' => 'lengkap',
                'content_summary' => 'Situasi markas dan jajaran wilayah aman terkendali.',
            ])
            ->assertRedirect('/ruang/ops/laporan-operasional');

        $this->assertDatabaseHas('ops_operational_reports', [
            'title' => 'Laporan Situasi Siaga Natal & Tahun Baru',
            'completeness_status' => 'lengkap',
        ]);

        // 2. Pusat Upload Berkas Ops (PDF/Word/Excel/JPG)
        $uploadFile = UploadedFile::fake()->create('rekap-tugas-ops.xlsx', 140, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->actingAs($adminOps)
            ->post('/ruang/ops/upload-berkas', [
                'file_category' => 'Hasil Pelaksanaan Tugas',
                'document_date' => today()->toDateString(),
                'title' => 'Rekap Pelaksanaan Tugas Tim Bantek',
                'personnel_source' => 'Tim Bantek 1',
                'file' => $uploadFile,
            ])
            ->assertRedirect('/ruang/ops/upload-berkas');

        $this->assertDatabaseHas('ops_file_uploads', [
            'title' => 'Rekap Pelaksanaan Tugas Tim Bantek',
            'is_verified_stored' => true,
        ]);

        // 3. Surat Perintah & Administrasi
        $this->actingAs($adminOps)
            ->post('/ruang/ops/surat-administrasi', [
                'letter_type' => 'Surat Perintah',
                'letter_number' => 'SPRIN/400/XII/OPS/2026',
                'letter_date' => today()->toDateString(),
                'activity_type' => 'Pam Khusus',
                'counterparty' => 'Unit Operasional',
                'subject' => 'Surat Perintah Pengamanan Khusus',
                'completeness_status' => 'lengkap_terarsip',
            ])
            ->assertRedirect('/ruang/ops/surat-administrasi');

        $this->assertDatabaseHas('ops_admin_letters', [
            'letter_number' => 'SPRIN/400/XII/OPS/2026',
        ]);

        // 4. Pemantauan Foto, Video, PDF, PPT & Kirim ke Pimpinan
        $pptFile = UploadedFile::fake()->create('paparan-ops.pptx', 500, 'application/vnd.openxmlformats-officedocument.presentationml.presentation');
        $this->actingAs($adminOps)
            ->post('/ruang/ops/dokumentasi-media', [
                'activity_date' => today()->toDateString(),
                'media_type' => 'Presentasi PowerPoint',
                'title' => 'Paparan Dokumentasi Kegiatan Terlaksana',
                'location' => 'Aula Komando',
                'dispatch_status' => 'belum_dikirim',
                'file' => $pptFile,
            ])
            ->assertRedirect('/ruang/ops/dokumentasi-media');

        $media = OpsMediaDocumentation::query()->where('title', 'Paparan Dokumentasi Kegiatan Terlaksana')->firstOrFail();
        $this->assertSame('belum_dikirim', $media->dispatch_status);

        $this->actingAs($adminOps)
            ->post("/ruang/ops/dokumentasi-media/{$media->id}/kirim-pimpinan", [
                'leader_recipient' => 'Dansat Bantek',
            ])
            ->assertRedirect('/ruang/ops/dokumentasi-media');

        $media->refresh();
        $this->assertSame('terkirim_pimpinan', $media->dispatch_status);
        $this->assertSame('Dansat Bantek', $media->leader_recipient);
        $this->assertNotNull($media->sent_to_leader_at);
    }
}
