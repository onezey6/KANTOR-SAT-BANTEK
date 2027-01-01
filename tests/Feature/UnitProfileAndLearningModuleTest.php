<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\LearningModule;
use App\Models\Room;
use App\Models\Sdm\SdmPersonnel;
use App\Models\User;
use App\Services\SdmModuleAccountSyncService;
use Database\Seeders\RoomAndUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UnitProfileAndLearningModuleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->seed(RoomAndUserSeeder::class);
    }

    public function test_public_profile_portal_shows_official_overview_and_hides_room_only_modules_from_guests(): void
    {
        /** @var User $superAdmin */
        $superAdmin = User::query()->where('username', 'superadmin')->firstOrFail();
        /** @var Room $logistikRoom */
        $logistikRoom = Room::query()->where('slug', 'logistik')->firstOrFail();

        Storage::disk('local')->put('learning-modules/umum.pdf', '%PDF-1.4 Materi Umum Bantek');
        Storage::disk('local')->put('learning-modules/khusus.pdf', '%PDF-1.4 Materi Khusus Logistik');

        LearningModule::query()->create([
            'room_id' => null,
            'uploaded_by' => $superAdmin->id,
            'title' => 'Materi Dasar Satuan Bantek',
            'slug' => 'materi-dasar-satuan-bantek',
            'category' => 'Teknis Bantek',
            'summary' => 'Ringkasan dasar satuan.',
            'file_path' => 'learning-modules/umum.pdf',
            'original_name' => 'umum.pdf',
            'file_type' => 'pdf',
            'file_size' => 1024,
            'visibility' => LearningModule::VISIBILITY_ALL_PERSONNEL,
            'is_published' => true,
        ]);

        LearningModule::query()->create([
            'room_id' => $logistikRoom->id,
            'uploaded_by' => $superAdmin->id,
            'title' => 'Prosedur Internal Khusus Logistik',
            'slug' => 'prosedur-internal-khusus-logistik',
            'category' => 'Senpi & Logistik',
            'summary' => 'Hanya untuk ruang logistik.',
            'file_path' => 'learning-modules/khusus.pdf',
            'original_name' => 'khusus.pdf',
            'file_type' => 'pdf',
            'file_size' => 1024,
            'visibility' => LearningModule::VISIBILITY_ROOM_ONLY,
            'is_published' => true,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('SATUAN BANTUAN TEKNIS')
            ->assertSee('Kombes Pol. Imam Suhadi, S.I.K.')
            ->assertSee('assets/images/dansatbantek.jpg')
            ->assertSee('assets/images/tunggul-satbantek.jpg')
            ->assertSee('assets/images/tunggul-den-bantis.jpg')
            ->assertSee('assets/images/tunggul-den-bang.jpg')
            ->assertSee('SATYA - ACITYA - LOKATARA')
            ->assertSee('TANGGAP - TANGGUH - TRENGGINAS')
            ->assertSee('CEPAT - TERAMPIL - CENDIKIA')
            ->assertSee('Den Bantis')
            ->assertSee('Den Bang')
            ->assertSee('Pasal 705')
            ->assertSee('Pasal 706')
            ->assertSee('Visi Satuan Bantek Pasgegana')
            ->assertSee('Misi Satuan Bantek Pasgegana')
            ->assertSee('https://www.instagram.com/satbantek_pasgegana')
            ->assertSee('https://www.tiktok.com/@satbantek_pasgegana')
            ->assertSee('https://x.com/SatbantekPasgegana')
            ->assertSee('https://www.threads.com/@satbantek_pasgegana')
            ->assertSee('https://whatsapp.com/channel/0029Vb7iy3W4dTnDXR6kUl1g')
            ->assertSee('https://maps.app.goo.gl/JGFkPEpPwge3ukc57')
            ->assertSee('Materi Dasar Satuan Bantek')
            ->assertSee('Login untuk Baca &amp; Unduh', false)
            ->assertDontSee('Prosedur Internal Khusus Logistik');
    }

    public function test_guest_must_login_to_view_preview_or_download_learning_modules_and_returns_to_module_after_login(): void
    {
        /** @var User $superAdmin */
        $superAdmin = User::query()->where('username', 'superadmin')->firstOrFail();
        Storage::disk('local')->put('learning-modules/sop-bantek.pdf', '%PDF-1.4 SOP Bantek');

        $module = LearningModule::query()->create([
            'room_id' => null,
            'uploaded_by' => $superAdmin->id,
            'title' => 'SOP Bantuan Teknis Lapangan',
            'slug' => 'sop-bantuan-teknis-lapangan',
            'category' => 'SOP & Prosedur',
            'summary' => 'Ringkasan SOP lapangan.',
            'file_path' => 'learning-modules/sop-bantek.pdf',
            'original_name' => 'sop-bantek.pdf',
            'file_type' => 'pdf',
            'file_size' => 512,
            'visibility' => LearningModule::VISIBILITY_ALL_PERSONNEL,
            'is_published' => true,
        ]);

        $this->get(route('modules.index'))->assertRedirect(route('modules.login'));
        $this->get(route('modules.preview', $module))->assertRedirect(route('modules.login'));
        $this->get(route('modules.download', $module))->assertRedirect(route('modules.login'));
        $this->get(route('modules.manage'))->assertRedirect(route('modules.login'));

        // Guest clicks module detail -> redirected to /modul/login -> after login redirected back to that module
        $this->get(route('modules.show', $module))->assertRedirect(route('modules.login'));

        $this->post(route('modules.login.attempt'), [
            'username' => 'admin_logistik',
            'password' => 'password123',
        ])->assertRedirect(route('modules.show', $module));
    }

    public function test_authenticated_personnel_can_read_and_download_module_with_audit_and_room_isolation(): void
    {
        /** @var User $adminLogistik */
        $adminLogistik = User::query()->where('username', 'admin_logistik')->firstOrFail();
        /** @var User $adminProvost */
        $adminProvost = User::query()->where('username', 'admin_provost')->firstOrFail();
        /** @var User $superAdmin */
        $superAdmin = User::query()->where('username', 'superadmin')->firstOrFail();
        /** @var Room $logistikRoom */
        $logistikRoom = Room::query()->where('slug', 'logistik')->firstOrFail();

        Storage::disk('local')->put('learning-modules/publik-personel.pdf', '%PDF-1.4 Materi Semua Personel');
        Storage::disk('local')->put('learning-modules/logistik-only.pdf', '%PDF-1.4 Materi Khusus Logistik');

        $allModule = LearningModule::query()->create([
            'room_id' => null,
            'uploaded_by' => $superAdmin->id,
            'title' => 'Panduan Umum Gegana',
            'slug' => 'panduan-umum-gegana',
            'category' => 'Teknis Bantek',
            'file_path' => 'learning-modules/publik-personel.pdf',
            'original_name' => 'panduan-umum-gegana.pdf',
            'file_type' => 'pdf',
            'file_size' => 1024,
            'visibility' => LearningModule::VISIBILITY_ALL_PERSONNEL,
            'is_published' => true,
        ]);

        $logistikOnly = LearningModule::query()->create([
            'room_id' => $logistikRoom->id,
            'uploaded_by' => $adminLogistik->id,
            'title' => 'SOP Internal Gudang Logistik',
            'slug' => 'sop-internal-gudang-logistik',
            'category' => 'Senpi & Logistik',
            'file_path' => 'learning-modules/logistik-only.pdf',
            'original_name' => 'sop-internal-gudang-logistik.pdf',
            'file_type' => 'pdf',
            'file_size' => 1024,
            'visibility' => LearningModule::VISIBILITY_ROOM_ONLY,
            'is_published' => true,
        ]);

        // Provost can view & download all_personnel module
        $this->actingAs($adminProvost)
            ->get(route('modules.show', $allModule))
            ->assertOk()
            ->assertSee('Panduan Umum Gegana');

        $this->actingAs($adminProvost)
            ->get(route('modules.download', $allModule))
            ->assertOk()
            ->assertDownload('panduan-umum-gegana.pdf');

        $this->assertSame(1, $allModule->fresh()->download_count);
        $this->assertDatabaseHas('learning_module_downloads', [
            'learning_module_id' => $allModule->id,
            'user_id' => $adminProvost->id,
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'download_learning_module',
            'table_name' => 'learning_modules',
            'record_id' => $allModule->id,
        ]);

        // Anti-IDOR: Provost cannot view, preview, or download Logistik room_only module
        $this->actingAs($adminProvost)->get(route('modules.show', $logistikOnly))->assertForbidden();
        $this->actingAs($adminProvost)->get(route('modules.preview', $logistikOnly))->assertForbidden();
        $this->actingAs($adminProvost)->get(route('modules.download', $logistikOnly))->assertForbidden();

        // Logistik Admin & Super Admin CAN download Logistik room_only module
        $this->actingAs($adminLogistik)->get(route('modules.download', $logistikOnly))->assertOk();
        $this->actingAs($superAdmin)->get(route('modules.download', $logistikOnly))->assertOk();
    }

    public function test_superadmin_and_room_admin_can_manage_modules_while_staf_is_forbidden(): void
    {
        /** @var Room $opsRoom */
        $opsRoom = Room::query()->where('slug', 'ops')->firstOrFail();
        /** @var User $adminOps */
        $adminOps = User::query()->where('username', 'admin_ops')->firstOrFail();

        $stafOps = User::query()->create([
            'room_id' => $opsRoom->id,
            'name' => 'Bripda Staf Ops',
            'username' => 'staf_ops_test',
            'email' => 'staf.ops.modul@komando.internal',
            'password' => Hash::make('password123'),
            'role' => User::ROLE_STAF,
            'is_active' => true,
        ]);

        $pdfFile = UploadedFile::fake()->create('materi-ops.pdf', 120, 'application/pdf');

        // Staf is forbidden from manage & store
        $this->actingAs($stafOps)->get(route('modules.manage'))->assertForbidden();
        $this->actingAs($stafOps)->post(route('modules.store'), [
            'title' => 'Coba Upload Staf',
            'category' => 'Operasional',
            'visibility' => LearningModule::VISIBILITY_ALL_PERSONNEL,
            'file' => $pdfFile,
        ])->assertForbidden();

        // Room Admin can upload & delete own room module
        $this->actingAs($adminOps)
            ->post(route('modules.store'), [
                'title' => 'Modul Posko Taktis Ops',
                'category' => 'Operasional',
                'summary' => 'Panduan posko siaga 24 jam.',
                'visibility' => LearningModule::VISIBILITY_ALL_PERSONNEL,
                'file' => UploadedFile::fake()->create('posko-taktis.pdf', 250, 'application/pdf'),
            ])
            ->assertRedirect(route('modules.manage'));

        /** @var LearningModule $created */
        $created = LearningModule::query()->where('title', 'Modul Posko Taktis Ops')->firstOrFail();
        $this->assertSame($opsRoom->id, $created->room_id);
        Storage::disk('local')->assertExists($created->file_path);

        // Staf can still read & download all_personnel module uploaded by admin
        $this->actingAs($stafOps)
            ->get(route('modules.download', $created))
            ->assertOk()
            ->assertDownload('posko-taktis.pdf');

        // Admin Ops can soft-delete the module
        $this->actingAs($adminOps)
            ->delete(route('modules.destroy', $created))
            ->assertRedirect(route('modules.manage'));

        $this->assertSoftDeleted('learning_modules', ['id' => $created->id]);
    }

    public function test_sdm_personnel_module_account_can_only_login_and_download_in_module_menu_and_is_blocked_everywhere_else(): void
    {
        /** @var Room $sdmRoom */
        $sdmRoom = Room::query()->where('slug', 'sdm')->firstOrFail();
        /** @var Room $logistikRoom */
        $logistikRoom = Room::query()->where('slug', 'logistik')->firstOrFail();
        /** @var User $superAdmin */
        $superAdmin = User::query()->where('username', 'superadmin')->firstOrFail();

        $personnel = SdmPersonnel::query()->create([
            'room_id' => $sdmRoom->id,
            'sort_order' => 1,
            'name' => 'IMAM SUHADI, S.I.K.',
            'rank' => 'KOMBES POL',
            'nrp' => '75030459',
            'position' => 'DANSATBANTEK PASGEGANA KORBRIMOB POLRI',
            'base_position' => 'DANSATBANTEK PASGEGANA KORBRIMOB POLRI',
        ]);

        $summary = app(SdmModuleAccountSyncService::class)->syncAll();
        $this->assertSame(1, $summary['created']);

        /** @var User $moduleUser */
        $moduleUser = User::query()->where('sdm_personnel_id', $personnel->id)->firstOrFail();
        $this->assertSame(User::ROLE_MODUL, $moduleUser->role);
        $this->assertSame('IMAM SUHADI, S.I.K.', $moduleUser->username);
        $this->assertNull($moduleUser->room_id);

        Storage::disk('local')->put('learning-modules/materi-sdm.pdf', '%PDF-1.4 Materi Umum');
        Storage::disk('local')->put('learning-modules/rahasia-logistik.pdf', '%PDF-1.4 Rahasia Logistik');

        $publicModule = LearningModule::query()->create([
            'room_id' => null,
            'uploaded_by' => $superAdmin->id,
            'title' => 'Modul Umum Personel Bantek',
            'slug' => 'modul-umum-personel-bantek',
            'category' => 'Teknis Bantek',
            'file_path' => 'learning-modules/materi-sdm.pdf',
            'original_name' => 'materi-sdm.pdf',
            'file_type' => 'pdf',
            'file_size' => 1024,
            'visibility' => LearningModule::VISIBILITY_ALL_PERSONNEL,
            'is_published' => true,
        ]);

        $roomOnlyModule = LearningModule::query()->create([
            'room_id' => $logistikRoom->id,
            'uploaded_by' => $superAdmin->id,
            'title' => 'Modul Rahasia Gudang',
            'slug' => 'modul-rahasia-gudang',
            'category' => 'Senpi & Logistik',
            'file_path' => 'learning-modules/rahasia-logistik.pdf',
            'original_name' => 'rahasia-logistik.pdf',
            'file_type' => 'pdf',
            'file_size' => 1024,
            'visibility' => LearningModule::VISIBILITY_ROOM_ONLY,
            'is_published' => true,
        ]);

        // 1. Module-only account CANNOT log in on the main room login (/login)
        $this->from('/login')
            ->post('/login', [
                'username' => 'IMAM SUHADI, S.I.K.',
                'password' => '75030459',
            ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('username');
        $this->assertGuest();

        // 2. Module-only account CAN log in at /modul/login using full name (case-insensitive) + NRP
        $this->post(route('modules.login.attempt'), [
            'username' => 'imam suhadi, s.i.k.',
            'password' => '75030459',
        ])->assertRedirect(route('modules.index'));
        $this->assertAuthenticatedAs($moduleUser);

        // 3. Can browse, preview, and download published all_personnel modules
        $this->get(route('modules.index'))->assertOk()->assertSee('AKUN KHUSUS MODUL');
        $this->get(route('modules.show', $publicModule))->assertOk()->assertSee('Modul Umum Personel Bantek');
        $this->get(route('modules.preview', $publicModule))->assertOk();
        $this->get(route('modules.download', $publicModule))
            ->assertOk()
            ->assertDownload('materi-sdm.pdf');

        // 4. Strictly blocked (403) from Super Admin, all rooms, room-only modules, and module management
        $this->get('/super-admin/portal')->assertForbidden();
        $this->get('/super-admin/users')->assertForbidden();
        $this->get('/ruang/logistik')->assertForbidden();
        $this->get('/ruang/sdm')->assertForbidden();
        $this->get('/ruang/sdm/modul/personel-ukp')->assertForbidden();
        $this->get('/ruang/ops')->assertForbidden();
        $this->get('/ruang/provost')->assertForbidden();
        $this->get('/ruang/perencanaan')->assertForbidden();
        $this->get('/ruang/yanma')->assertForbidden();
        $this->get('/ruang/pid/dokumentasi')->assertForbidden();
        $this->get(route('modules.manage'))->assertForbidden();
        $this->post(route('modules.store'), [
            'title' => 'Coba Upload Modul',
            'category' => 'Teknis Bantek',
            'visibility' => LearningModule::VISIBILITY_ALL_PERSONNEL,
            'file' => UploadedFile::fake()->create('test.pdf', 50, 'application/pdf'),
        ])->assertForbidden();
        $this->get(route('modules.show', $roomOnlyModule))->assertForbidden();
        $this->get(route('modules.download', $roomOnlyModule))->assertForbidden();

        // 5. Logout redirects cleanly to /modul/login
        $this->post('/logout')->assertRedirect(route('modules.login'));
        $this->assertGuest();

        // 6. Super Admin can download the shareable SDM module accounts PDF
        $this->actingAs($superAdmin)
            ->get(route('super-admin.users.module-pdf'))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_adding_and_deleting_sdm_personnel_automatically_syncs_and_deactivates_module_account(): void
    {
        /** @var User $adminSdm */
        $adminSdm = User::query()->where('username', 'admin_sdm')->firstOrFail();

        $this->actingAs($adminSdm)
            ->post(route('rooms.sdm.personnel.store'), [
                'name' => 'BUDI SANTOSO, S.H.',
                'rank' => 'BRIPKA',
                'nrp' => '91020304',
                'position' => 'BA SATBANTEK',
            ])
            ->assertRedirect();

        /** @var SdmPersonnel $personnel */
        $personnel = SdmPersonnel::query()->where('nrp', '91020304')->firstOrFail();
        /** @var User $moduleAccount */
        $moduleAccount = User::query()->where('sdm_personnel_id', $personnel->id)->firstOrFail();

        $this->assertSame('BUDI SANTOSO, S.H.', $moduleAccount->username);
        $this->assertSame(User::ROLE_MODUL, $moduleAccount->role);
        $this->assertTrue($moduleAccount->is_active);

        // New personnel can immediately login on /modul/login
        auth()->logout();
        $this->post(route('modules.login.attempt'), [
            'username' => 'BUDI SANTOSO, S.H.',
            'password' => '91020304',
        ])->assertRedirect(route('modules.index'));

        // Deleting personnel in SDM deactivates the module account
        $this->actingAs($adminSdm)
            ->delete(route('rooms.sdm.personnel.destroy', $personnel))
            ->assertRedirect();

        $this->assertFalse($moduleAccount->fresh()->is_active);

        auth()->logout();
        $this->from(route('modules.login'))
            ->post(route('modules.login.attempt'), [
                'username' => 'BUDI SANTOSO, S.H.',
                'password' => '91020304',
            ])
            ->assertRedirect(route('modules.login'))
            ->assertSessionHasErrors('username');
    }

    public function test_superadmin_can_batch_upload_folder_and_browse_by_bidang_and_folder(): void
    {
        /** @var User $superAdmin */
        $superAdmin = User::query()->where('username', 'superadmin')->firstOrFail();

        $file1 = UploadedFile::fake()->create('Materi_DF_Aktif_01.pdf', 120, 'application/pdf');
        $file2 = UploadedFile::fake()->create('Panduan_GAXG.pdf', 80, 'application/pdf');

        $this->actingAs($superAdmin)
            ->post(route('modules.store'), [
                'bidang' => LearningModule::BIDANG_DEN_BANG,
                'category' => 'Teknis Bantek',
                'visibility' => LearningModule::VISIBILITY_ALL_PERSONNEL,
                'files' => [$file1, $file2],
                'relative_paths' => [
                    '2. DF AKTIF GAXG/Materi_DF_Aktif_01.pdf',
                    '2. DF AKTIF GAXG/Panduan_GAXG.pdf',
                ],
            ])
            ->assertRedirect(route('modules.manage', ['bidang' => LearningModule::BIDANG_DEN_BANG]));

        $this->assertDatabaseHas('learning_modules', [
            'bidang' => 'Den Bang',
            'folder_name' => '2. DF AKTIF GAXG',
            'title' => 'Materi DF Aktif 01',
        ]);

        // Selecting Den Bang shows the folder
        $this->actingAs($superAdmin)
            ->get(route('modules.index', ['bidang' => 'Den Bang']))
            ->assertOk()
            ->assertSee('2. DF AKTIF GAXG')
            ->assertSee('2 file');

        // Clicking the folder shows the files inside it
        $this->actingAs($superAdmin)
            ->get(route('modules.index', ['bidang' => 'Den Bang', 'folder' => '2. DF AKTIF GAXG']))
            ->assertOk()
            ->assertSee('Materi DF Aktif 01')
            ->assertSee('Panduan GAXG');
    }

    public function test_public_portal_exposes_security_headers_seo_tags_and_markdown_negotiation(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Cross-Origin-Opener-Policy', 'same-origin')
            ->assertHeader('Vary', 'Accept')
            ->assertSee('application/ld+json', false)
            ->assertSee('rel="canonical"', false)
            ->assertSee('property="og:title"', false);

        $this->assertNotEmpty($response->headers->get('Content-Security-Policy'));
        $this->assertStringContainsString('/llms.txt', (string) $response->headers->get('Link'));

        $mdResponse = $this->withHeaders(['Accept' => 'text/markdown'])->get('/');
        $mdResponse->assertOk()
            ->assertHeader('Vary', 'Accept');
        $this->assertStringStartsWith('text/markdown', (string) $mdResponse->headers->get('Content-Type'));
        $mdResponse->assertSee('# Satuan Bantuan Teknis Pasukan Gegana');
    }

    public function test_module_show_renders_inline_csv_preview_before_download(): void
    {
        /** @var User $superAdmin */
        $superAdmin = User::query()->where('username', 'superadmin')->firstOrFail();

        Storage::disk('local')->put('learning-modules/sample-sales.csv', "Produk,Qty\nRadio Taktis,12\n");

        $module = LearningModule::query()->create([
            'uploaded_by' => $superAdmin->id,
            'title' => 'Data Penjualan Sample',
            'slug' => 'data-penjualan-sample-test',
            'bidang' => LearningModule::BIDANG_DEN_BANG,
            'folder_name' => '19. TOC DATA ANALYS',
            'category' => 'Operasional',
            'file_path' => 'learning-modules/sample-sales.csv',
            'original_name' => 'sample-sales.csv',
            'file_type' => 'csv',
            'file_size' => 32,
            'visibility' => LearningModule::VISIBILITY_ALL_PERSONNEL,
            'is_published' => true,
        ]);

        $this->actingAs($superAdmin)
            ->get(route('modules.show', $module))
            ->assertOk()
            ->assertSee('Radio Taktis')
            ->assertSee('Produk');

        // Filter by format=excel shows the CSV/Excel module
        $this->actingAs($superAdmin)
            ->get(route('modules.index', ['format' => 'excel']))
            ->assertOk()
            ->assertSee('Data Penjualan Sample');

        // Filter by format=video hides the CSV module
        $this->actingAs($superAdmin)
            ->get(route('modules.index', ['format' => 'video']))
            ->assertOk()
            ->assertDontSee('Data Penjualan Sample');
    }

    public function test_module_show_renders_inline_previews_for_legacy_doc_ppt_and_xls_files(): void
    {
        /** @var User $superAdmin */
        $superAdmin = User::query()->where('username', 'superadmin')->firstOrFail();

        // 1. Legacy .doc (OLE2-like binary with UTF-16LE & ASCII text)
        $docBinary = "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1".str_repeat("\x00", 32)
            .mb_convert_encoding("SILABUS ALSUS OCULUS KAMERA MINI SURVEILLANCE\r\n", 'UTF-16LE', 'UTF-8')
            ."Materi Pengintaian Taktis Satuan Bantek\r\n";
        Storage::disk('local')->put('learning-modules/silabus-alsus.doc', $docBinary);

        $docModule = LearningModule::query()->create([
            'uploaded_by' => $superAdmin->id,
            'title' => 'Silabus Alsus Kamera Mini',
            'slug' => 'silabus-alsus-kamera-mini',
            'bidang' => LearningModule::BIDANG_DEN_BANG,
            'folder_name' => '1.1. DIKBANGPES SAT BANTEK 2025',
            'category' => 'Pembinaan & Disiplin',
            'file_path' => 'learning-modules/silabus-alsus.doc',
            'original_name' => 'silabus-alsus.doc',
            'file_type' => 'doc',
            'file_size' => strlen($docBinary),
            'visibility' => LearningModule::VISIBILITY_ALL_PERSONNEL,
            'is_published' => true,
        ]);

        // 2. RTF-disguised .doc
        $rtfContent = '{\\rtf1\\ansi{\\fonttbl{\\f0 Arial;}}Panduan Operasi RTF Bantek\\par Baris Kedua Materi\\par}';
        Storage::disk('local')->put('learning-modules/panduan-rtf.doc', $rtfContent);

        $rtfModule = LearningModule::query()->create([
            'uploaded_by' => $superAdmin->id,
            'title' => 'Panduan Operasi RTF',
            'slug' => 'panduan-operasi-rtf',
            'bidang' => LearningModule::BIDANG_DEN_BANG,
            'category' => 'SOP & Prosedur',
            'file_path' => 'learning-modules/panduan-rtf.doc',
            'original_name' => 'panduan-rtf.doc',
            'file_type' => 'doc',
            'file_size' => strlen($rtfContent),
            'visibility' => LearningModule::VISIBILITY_ALL_PERSONNEL,
            'is_published' => true,
        ]);

        // 3. Legacy .ppt with TextCharsAtom (0x0FA0) + Slide boundary (0x03EE)
        $slide1Text = mb_convert_encoding("Paparan Kamera Mini Oculus\rPengenalan Perangkat", 'UTF-16LE', 'UTF-8');
        $pptBinary = pack('vvV', 0x0000, 0x0FA0, strlen($slide1Text)).$slide1Text
            .pack('vvV', 0x000F, 0x03EE, 0);
        Storage::disk('local')->put('learning-modules/paparan-alsus.ppt', $pptBinary);

        $pptModule = LearningModule::query()->create([
            'uploaded_by' => $superAdmin->id,
            'title' => 'Paparan Alsus PPT',
            'slug' => 'paparan-alsus-ppt',
            'bidang' => LearningModule::BIDANG_DEN_BANG,
            'category' => 'Teknis Bantek',
            'file_path' => 'learning-modules/paparan-alsus.ppt',
            'original_name' => 'paparan-alsus.ppt',
            'file_type' => 'ppt',
            'file_size' => strlen($pptBinary),
            'visibility' => LearningModule::VISIBILITY_ALL_PERSONNEL,
            'is_published' => true,
        ]);

        // 4. Legacy .xls (binary with readable text)
        $xlsBinary = "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1".str_repeat("\x00", 32)
            ."Daftar Inventaris Kamera Mini\nUnit Den Bang";
        Storage::disk('local')->put('learning-modules/rekap-alsus.xls', $xlsBinary);

        $xlsModule = LearningModule::query()->create([
            'uploaded_by' => $superAdmin->id,
            'title' => 'Rekap Alsus XLS',
            'slug' => 'rekap-alsus-xls',
            'bidang' => LearningModule::BIDANG_DEN_BANG,
            'category' => 'Senpi & Logistik',
            'file_path' => 'learning-modules/rekap-alsus.xls',
            'original_name' => 'rekap-alsus.xls',
            'file_type' => 'xls',
            'file_size' => strlen($xlsBinary),
            'visibility' => LearningModule::VISIBILITY_ALL_PERSONNEL,
            'is_published' => true,
        ]);

        $this->actingAs($superAdmin)
            ->get(route('modules.show', $docModule))
            ->assertOk()
            ->assertSee('SILABUS ALSUS OCULUS KAMERA MINI SURVEILLANCE')
            ->assertSee('Materi Pengintaian Taktis Satuan Bantek');

        $this->actingAs($superAdmin)
            ->get(route('modules.show', $rtfModule))
            ->assertOk()
            ->assertSee('Panduan Operasi RTF Bantek')
            ->assertSee('Baris Kedua Materi');

        $this->actingAs($superAdmin)
            ->get(route('modules.show', $pptModule))
            ->assertOk()
            ->assertSee('SLIDE 1')
            ->assertSee('Paparan Kamera Mini Oculus')
            ->assertSee('Pengenalan Perangkat');

        $this->actingAs($superAdmin)
            ->get(route('modules.show', $xlsModule))
            ->assertOk()
            ->assertSee('Daftar Inventaris Kamera Mini')
            ->assertSee('Unit Den Bang');
    }

    public function test_folder_with_prefixed_titles_displays_subfolders_and_filters_subfolder_contents(): void
    {
        /** @var User $superAdmin */
        $superAdmin = User::query()->where('username', 'superadmin')->firstOrFail();

        Storage::disk('local')->put('learning-modules/dikbangpes-root.pdf', '%PDF-1.4 Root');
        Storage::disk('local')->put('learning-modules/cellebrite-ufed.pdf', '%PDF-1.4 UFED');
        Storage::disk('local')->put('learning-modules/df-hanjar.pdf', '%PDF-1.4 DF');

        LearningModule::query()->create([
            'uploaded_by' => $superAdmin->id,
            'title' => 'JADWAL DIKBANGPES 2025',
            'slug' => 'jadwal-dikbangpes-2025',
            'bidang' => LearningModule::BIDANG_DEN_BANG,
            'folder_name' => '1.1. DIKBANGPES SAT BANTEK 2025',
            'category' => 'Teknis Bantek',
            'file_path' => 'learning-modules/dikbangpes-root.pdf',
            'original_name' => 'jadwal.pdf',
            'file_type' => 'pdf',
            'file_size' => 1024,
            'visibility' => LearningModule::VISIBILITY_ALL_PERSONNEL,
            'is_published' => true,
        ]);

        LearningModule::query()->create([
            'uploaded_by' => $superAdmin->id,
            'title' => '[MATERI CELLEBRITE] SILABUS CELLEBRITE UFED 4PC',
            'slug' => 'silabus-cellebrite-ufed-4pc',
            'bidang' => LearningModule::BIDANG_DEN_BANG,
            'folder_name' => '1.1. DIKBANGPES SAT BANTEK 2025',
            'category' => 'Teknis Bantek',
            'file_path' => 'learning-modules/cellebrite-ufed.pdf',
            'original_name' => 'silabus-cellebrite.pdf',
            'file_type' => 'pdf',
            'file_size' => 2048,
            'visibility' => LearningModule::VISIBILITY_ALL_PERSONNEL,
            'is_published' => true,
        ]);

        LearningModule::query()->create([
            'uploaded_by' => $superAdmin->id,
            'title' => '[MATERI DIRECTION FINDER] MODUL HANJAR DF',
            'slug' => 'modul-hanjar-df',
            'bidang' => LearningModule::BIDANG_DEN_BANG,
            'folder_name' => '1.1. DIKBANGPES SAT BANTEK 2025',
            'category' => 'Teknis Bantek',
            'file_path' => 'learning-modules/df-hanjar.pdf',
            'original_name' => 'modul-df.pdf',
            'file_type' => 'pdf',
            'file_size' => 3072,
            'visibility' => LearningModule::VISIBILITY_ALL_PERSONNEL,
            'is_published' => true,
        ]);

        // Opening the parent folder shows subfolder cards and only root file, not subfolder files mixed in
        $this->actingAs($superAdmin)
            ->get(route('modules.index', ['bidang' => 'Den Bang', 'folder' => '1.1. DIKBANGPES SAT BANTEK 2025']))
            ->assertOk()
            ->assertSee('MATERI CELLEBRITE')
            ->assertSee('MATERI DIRECTION FINDER')
            ->assertSee('JADWAL DIKBANGPES 2025')
            ->assertDontSee('SILABUS CELLEBRITE UFED 4PC')
            ->assertDontSee('MODUL HANJAR DF');

        // Opening a specific subfolder shows only its files with clean title
        $this->actingAs($superAdmin)
            ->get(route('modules.index', [
                'bidang' => 'Den Bang',
                'folder' => '1.1. DIKBANGPES SAT BANTEK 2025',
                'subfolder' => 'MATERI CELLEBRITE',
            ]))
            ->assertOk()
            ->assertSee('Isi Sub-Folder: MATERI CELLEBRITE')
            ->assertSee('SILABUS CELLEBRITE UFED 4PC')
            ->assertDontSee('MODUL HANJAR DF')
            ->assertDontSee('JADWAL DIKBANGPES 2025');
    }
}
