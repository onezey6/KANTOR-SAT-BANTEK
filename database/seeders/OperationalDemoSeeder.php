<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\Document;
use App\Models\LogFirearm;
use App\Models\LogFirearmCleaning;
use App\Models\LogFirearmPermit;
use App\Models\LogFirearmStockCheck;
use App\Models\OpsAdminLetter;
use App\Models\OpsFileUpload;
use App\Models\OpsMediaDocumentation;
use App\Models\OpsOperationalReport;
use App\Models\ProvostAbkArchive;
use App\Models\ProvostAttendanceRecord;
use App\Models\ProvostDisciplineNote;
use App\Models\RenAnevMeeting;
use App\Models\RenBudgetProposal;
use App\Models\RenBudgetRealization;
use App\Models\RenMonthlyReport;
use App\Models\RenPlanningDocument;
use App\Models\Room;
use App\Models\RoomActivity;
use App\Models\User;
use App\Models\YanmaFacility;
use App\Models\YanmaGeneralService;
use App\Models\YanmaGuardLog;
use App\Models\YanmaProtocolEvent;
use App\Models\YanmaVehicle;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class OperationalDemoSeeder extends Seeder
{
    /**
     * Populate realistic operational baseline records across rooms and private storage.
     */
    public function run(): void
    {
        $rooms = Room::query()->get()->keyBy('slug');
        $superAdmin = User::query()->where('username', 'superadmin')->first();

        if ($rooms->isEmpty() || $superAdmin === null) {
            return;
        }

        foreach ($rooms as $slug => $room) {
            $admin = User::query()->where('username', 'admin_'.$slug)->first() ?? $superAdmin;

            $sampleDocPath = "rooms/{$slug}/documents/sop-{$slug}-2026.pdf";
            Storage::disk('local')->put($sampleDocPath, "%PDF-1.4 Dokumen SOP Internal {$room->name}");

            Document::query()->updateOrCreate(
                ['room_id' => $room->id, 'title' => "SOP Standar Operasional {$room->name} 2026"],
                [
                    'uploaded_by' => $admin->id,
                    'category' => 'SOP',
                    'file_path' => $sampleDocPath,
                    'original_name' => "SOP-{$room->code}-2026.pdf",
                    'file_type' => 'pdf',
                    'file_size' => 45200,
                    'visibility' => 'room_only',
                    'notes' => 'Dokumen pedoman kerja terisolasi per ruangan.',
                ]
            );

            RoomActivity::query()->updateOrCreate(
                ['room_id' => $room->id, 'title' => "Apel Kesiapsiagaan Bidang {$room->code}"],
                [
                    'created_by' => $admin->id,
                    'activity_date' => now()->toDateString(),
                    'location' => 'Mako Satuan Bantek',
                    'status' => 'ongoing',
                    'notes' => 'Pemeriksaan kesiapan personel dan kelengkapan administrasi ruangan.',
                ]
            );
        }

        // A. Ruangan Logistik
        $logRoom = $rooms->get('logistik');
        $logAdmin = User::query()->where('username', 'admin_logistik')->first() ?? $superAdmin;
        if ($logRoom !== null) {
            $hs9 = LogFirearm::query()->updateOrCreate(
                ['serial_number' => 'HS9-BTK-001'],
                [
                    'room_id' => $logRoom->id,
                    'firearm_type' => 'Pistol HS-9',
                    'caliber' => '9x19mm',
                    'condition' => 'baik',
                    'status' => 'di_gudang',
                    'ammo_stock' => 120,
                    'rack_location' => 'Rak Baja A-01',
                    'last_cleaned_at' => now()->subDays(3),
                ]
            );

            $ss2 = LogFirearm::query()->updateOrCreate(
                ['serial_number' => 'SS2V5-BTK-014'],
                [
                    'room_id' => $logRoom->id,
                    'firearm_type' => 'Senapan Serbu SS2-V5 Pindad',
                    'caliber' => '5.56x45mm',
                    'condition' => 'baik',
                    'status' => 'di_gudang',
                    'ammo_stock' => 300,
                    'rack_location' => 'Rak Baja B-04',
                    'last_cleaned_at' => now()->subDays(5),
                ]
            );

            $simsaScan = 'rooms/logistik/permits/simsa-sample.pdf';
            Storage::disk('local')->put($simsaScan, '%PDF-1.4 Scan SIMSA Personel');

            LogFirearmPermit::query()->updateOrCreate(
                ['room_id' => $logRoom->id, 'permit_number' => 'SIMSA/088/I/2026'],
                [
                    'log_firearm_id' => $hs9->id,
                    'uploaded_by' => $logAdmin->id,
                    'permit_type' => 'SIMSA',
                    'holder_name' => 'Rizky Pratama',
                    'holder_nrp' => '91040211',
                    'holder_rank' => 'Iptu',
                    'issued_date' => now()->subMonths(11)->toDateString(),
                    'expired_date' => now()->addDays(14)->toDateString(),
                    'scan_path' => $simsaScan,
                    'notes' => 'Masa berlaku kurang dari 30 hari, segera proses perpanjangan.',
                ]
            );

            LogFirearmPermit::query()->updateOrCreate(
                ['room_id' => $logRoom->id, 'permit_number' => 'SIMSA/019/XI/2025'],
                [
                    'log_firearm_id' => $ss2->id,
                    'uploaded_by' => $logAdmin->id,
                    'permit_type' => 'Pinjam Pakai',
                    'holder_name' => 'Dedi Kurniawan',
                    'holder_nrp' => '88090452',
                    'holder_rank' => 'Aipda',
                    'issued_date' => now()->subMonths(13)->toDateString(),
                    'expired_date' => now()->subDays(5)->toDateString(),
                    'scan_path' => $simsaScan,
                    'notes' => 'Wajib tarik senpi atau perbarui surat izin.',
                ]
            );

            LogFirearmStockCheck::query()->updateOrCreate(
                ['room_id' => $logRoom->id, 'check_date' => now()->toDateString()],
                [
                    'checked_by' => $logAdmin->id,
                    'total_registered' => 2,
                    'in_vault_count' => 2,
                    'on_duty_count' => 0,
                    'damaged_count' => 0,
                    'ammo_physical_count' => 420,
                    'lock_seal_ok' => true,
                    'cctv_alarm_ok' => true,
                    'humidity_ok' => true,
                    'findings' => 'Gembok ganda, CCTV, dan kelembapan gudang senpi normal.',
                ]
            );

            LogFirearmCleaning::query()->updateOrCreate(
                ['room_id' => $logRoom->id, 'log_firearm_id' => $hs9->id, 'maintenance_type' => 'Pembersihan Laras & Pelumasan Mekanis'],
                [
                    'cleaned_by_user_id' => $logAdmin->id,
                    'cleaned_at' => now()->subDays(3),
                    'technician_name' => 'Bripka Hendra Wijaya',
                    'condition_after' => 'baik',
                    'notes' => 'kondisi prima siap piket.',
                ]
            );
        }

        // B. Ruang Perencanaan
        $renRoom = $rooms->get('perencanaan');
        $renAdmin = User::query()->where('username', 'admin_perencanaan')->first() ?? $superAdmin;
        if ($renRoom !== null) {
            RenPlanningDocument::query()->updateOrCreate(
                ['room_id' => $renRoom->id, 'title' => 'DIPA Petikan Satuan Bantek TA 2026'],
                [
                    'created_by' => $renAdmin->id,
                    'fiscal_year' => 2026,
                    'category' => 'DIPA',
                    'document_number' => 'SP DIPA-060.01.2.642010/2026',
                    'budget_ceiling' => 4850000000,
                    'status' => 'final',
                    'notes' => 'Pagu definitif tahun anggaran berjalan.',
                ]
            );

            RenBudgetRealization::query()->updateOrCreate(
                ['room_id' => $renRoom->id, 'fiscal_year' => 2026, 'month' => 11],
                [
                    'created_by' => $renAdmin->id,
                    'title' => 'Laporan Realisasi Anggaran s.d. November 2026',
                    'pagu_amount' => 4850000000,
                    'realization_amount' => 4412000000,
                    'emonev_status' => 'selesai',
                    'pasgegana_submitted' => true,
                    'sakti_revision_code' => 'REV-SAKTI-03/ASTAMARENA',
                    'sakti_revision_notes' => 'Penajaman akun pemeliharaan alsus sesuai arahan Srena Polri.',
                ]
            );

            RenAnevMeeting::query()->updateOrCreate(
                ['room_id' => $renRoom->id, 'title' => 'Rapat Anev Lapgunggar TW-4 Astamarena Polri'],
                [
                    'created_by' => $renAdmin->id,
                    'quarter' => 'TW-4',
                    'meeting_date' => now()->addDays(4)->toDateString(),
                    'organizer' => 'Astamarena / Srena Polri',
                    'document_type' => 'Lapgunggar',
                    'reference_number' => 'SPRIN/214/XII/REN.2.3./2026',
                    'location' => 'Ruang Rapat Utama Pasgegana',
                ]
            );

            RenBudgetProposal::query()->updateOrCreate(
                ['room_id' => $renRoom->id, 'title' => 'Usulan Pengadaan Baterai Taktis Alsus & Belanja ATK TW-1'],
                [
                    'created_by' => $renAdmin->id,
                    'proposal_type' => 'Usulan Alsus',
                    'fiscal_year' => 2027,
                    'proposed_amount' => 185000000,
                    'priority' => 'tinggi',
                    'status' => 'direviu',
                    'notes' => 'Prioritas kesiapan tim operasional lapangan.',
                ]
            );

            RenMonthlyReport::query()->updateOrCreate(
                ['room_id' => $renRoom->id, 'period_label' => 'November 2026'],
                [
                    'created_by' => $renAdmin->id,
                    'report_date' => now()->subDays(6)->toDateString(),
                    'title' => 'Rekap Laporan Bulanan Satuan ke Pasgegana',
                    'status' => 'terkirim_pasgegana',
                    'summary' => 'Serapan anggaran mencapai 90,97% dengan seluruh indikator SAKIP terpenuhi.',
                ]
            );
        }

        // C. Ruangan Provost
        $provRoom = $rooms->get('provost');
        $provAdmin = User::query()->where('username', 'admin_provost')->first() ?? $superAdmin;
        if ($provRoom !== null) {
            $abkPath = 'rooms/provost/abk/2026/rekap-abk-11-2026.pdf';
            Storage::disk('local')->put($abkPath, '%PDF-1.4 Rekap ABK Provost');

            ProvostAbkArchive::query()->updateOrCreate(
                ['room_id' => $provRoom->id, 'year' => 2026, 'month' => 11],
                [
                    'uploaded_by' => $provAdmin->id,
                    'title' => 'Rekapitulasi ABK Personel Bulan November 2026',
                    'member_count' => 54,
                    'file_path' => $abkPath,
                    'notes' => 'Seluruh subsatker telah mengumpulkan tepat waktu.',
                ]
            );

            ProvostAttendanceRecord::query()->updateOrCreate(
                ['room_id' => $provRoom->id, 'year' => 2026, 'month' => 11, 'member_nrp' => '94020188'],
                [
                    'created_by' => $provAdmin->id,
                    'member_name' => 'Bagus Setiawan',
                    'rank' => 'Briptu',
                    'present_days' => 22,
                    'leave_days' => 0,
                    'sick_days' => 0,
                    'absent_days' => 0,
                    'notes' => 'Kehadiran apel pagi dan siang 100%.',
                ]
            );

            ProvostDisciplineNote::query()->updateOrCreate(
                ['room_id' => $provRoom->id, 'member_nrp' => '96070312', 'note_date' => now()->subDays(2)->toDateString()],
                [
                    'created_by' => $provAdmin->id,
                    'member_name' => 'Fajar Nugroho',
                    'rank' => 'Bripda',
                    'category' => 'Kerapihan Sikap Tampang',
                    'summary' => 'Pengingat preventif kelengkapan KTA dan kerapihan gampol pada apel pagi.',
                    'follow_up_status' => 'terpantau_baik',
                ]
            );
        }

        // D. Ruang Yanma Bantek
        $yanmaRoom = $rooms->get('yanma');
        $yanmaAdmin = User::query()->where('username', 'admin_yanma')->first() ?? $superAdmin;
        if ($yanmaRoom !== null) {
            YanmaVehicle::query()->updateOrCreate(
                ['room_id' => $yanmaRoom->id, 'vehicle_plate' => 'VIII-1402-33'],
                [
                    'created_by' => $yanmaAdmin->id,
                    'vehicle_name' => 'Isuzu Elf NPS Taktis Angkutan Personel',
                    'vehicle_type' => 'Bus/Truk Angkutan',
                    'service_purpose' => 'Angkutan Personel',
                    'driver_name' => 'Bripka Surya Darma',
                    'condition_status' => 'siap',
                    'last_maintenance_date' => now()->subDays(10)->toDateString(),
                ]
            );

            YanmaFacility::query()->updateOrCreate(
                ['room_id' => $yanmaRoom->id, 'facility_name' => 'Mess Dinas Perwira & Bintara Blok B'],
                [
                    'created_by' => $yanmaAdmin->id,
                    'category' => 'Pemondokan / Mess Dinas',
                    'location_block' => 'Sektor Timur Mako',
                    'occupant_or_pic' => 'Aiptu Wahyu Hidayat',
                    'status' => 'baik',
                    'notes' => 'Instalasi air bersih dan kelistrikan berfungsi optimal.',
                ]
            );

            YanmaProtocolEvent::query()->updateOrCreate(
                ['room_id' => $yanmaRoom->id, 'title' => 'Latihan Gabungan Korps Musik (Korsik) & Tata Upacara'],
                [
                    'created_by' => $yanmaAdmin->id,
                    'service_type' => 'Pembinaan Korsik',
                    'event_date' => now()->addDays(2)->toDateString(),
                    'location' => 'Aula Utama Mako',
                    'personnel_assigned' => 18,
                    'status' => 'terjadwal',
                ]
            );

            YanmaGuardLog::query()->updateOrCreate(
                ['room_id' => $yanmaRoom->id, 'guard_date' => now()->toDateString(), 'shift' => 'Pagi 08.00-20.00'],
                [
                    'created_by' => $yanmaAdmin->id,
                    'commander_name' => 'Aipda Teguh Santoso',
                    'post_area' => 'Pos Utama Gerbang Mako & Perimeter Gudang',
                    'personnel_strength' => 8,
                    'security_situation' => 'aman_terkendali',
                    'notes' => 'Pemeriksaan keluar-masuk kendaraan tamu berjalan tertib.',
                ]
            );

            YanmaGeneralService::query()->updateOrCreate(
                ['room_id' => $yanmaRoom->id, 'title' => 'Dukungan Kelistrikan Genset Cadangan Ruang Komando'],
                [
                    'created_by' => $yanmaAdmin->id,
                    'request_date' => now()->toDateString(),
                    'category' => 'Kebutuhan Umum Markas',
                    'requester_unit' => 'Ruangan TIK & Posko Ops',
                    'status' => 'selesai',
                ]
            );
        }

        // E. Ruang Ops
        $opsRoom = $rooms->get('ops');
        $opsAdmin = User::query()->where('username', 'admin_ops')->first() ?? $superAdmin;
        if ($opsRoom !== null) {
            OpsOperationalReport::query()->updateOrCreate(
                ['room_id' => $opsRoom->id, 'title' => 'Laporan Situasi & Kondisi Harian Mako Bantek'],
                [
                    'created_by' => $opsAdmin->id,
                    'report_type' => 'Situasi & Kondisi',
                    'report_date' => now()->toDateString(),
                    'submitted_by_staff' => 'Bripka Yudha Pratama (Staf Ops)',
                    'completeness_status' => 'lengkap',
                    'content_summary' => 'Seluruh personel siaga lengkap, alkom dan kendaraan taktis dalam kondisi siap operasional.',
                ]
            );

            $opsSampleUpload = 'rooms/ops/uploads/'.now()->toDateString().'/data-personel-ops.pdf';
            Storage::disk('local')->put($opsSampleUpload, '%PDF-1.4 Data Personel BKO Ruang Ops');

            OpsFileUpload::query()->updateOrCreate(
                ['room_id' => $opsRoom->id, 'title' => 'Rekap Data Personel BKO & Surat Tugas'],
                [
                    'uploaded_by' => $opsAdmin->id,
                    'file_category' => 'Data Personel',
                    'document_date' => now()->toDateString(),
                    'personnel_source' => 'Staf Administrasi Ops',
                    'file_path' => $opsSampleUpload,
                    'original_name' => 'data-personel-ops.pdf',
                    'file_type' => 'pdf',
                    'file_size' => 28400,
                    'is_verified_stored' => true,
                    'notes' => 'Terverifikasi tersimpan di private disk.',
                ]
            );

            OpsAdminLetter::query()->updateOrCreate(
                ['room_id' => $opsRoom->id, 'letter_number' => 'SPRIN/305/XII/OPS.1.1./2026'],
                [
                    'created_by' => $opsAdmin->id,
                    'letter_type' => 'Surat Perintah',
                    'letter_date' => now()->toDateString(),
                    'activity_type' => 'BKO Bantuan Teknis',
                    'counterparty' => 'Tim Bantek Lapangan',
                    'subject' => 'Surat Perintah Pelaksanaan Dukungan Teknis Lapangan',
                    'completeness_status' => 'lengkap_terarsip',
                    'summary' => 'Penugasan tim dukungan teknis beserta kelengkapan dokumentasi.',
                ]
            );

            $opsSampleMedia = 'rooms/ops/media/'.now()->toDateString().'/dokumentasi-giat-ops.pdf';
            Storage::disk('local')->put($opsSampleMedia, '%PDF-1.4 Paket Dokumentasi Kegiatan Ops');

            OpsMediaDocumentation::query()->updateOrCreate(
                ['room_id' => $opsRoom->id, 'title' => 'Kompilasi Dokumentasi PDF Pelaksanaan Tugas Ops'],
                [
                    'created_by' => $opsAdmin->id,
                    'activity_date' => now()->toDateString(),
                    'media_type' => 'Paket Dokumentasi PDF',
                    'location' => 'Mako Satuan Bantek',
                    'file_path' => $opsSampleMedia,
                    'original_name' => 'dokumentasi-giat-ops.pdf',
                    'file_type' => 'pdf',
                    'file_size' => 64500,
                    'dispatch_status' => 'terkirim_pimpinan',
                    'leader_recipient' => 'Dansat / Pimpinan',
                    'sent_to_leader_at' => now(),
                ]
            );
        }

        if (ActivityLog::query()->count() === 0) {
            ActivityLog::query()->create([
                'user_id' => $superAdmin->id,
                'room_id' => null,
                'action' => 'init',
                'table_name' => 'rooms',
                'record_id' => 1,
                'description' => 'Inisialisasi awal Sistem Komando Kantor (9 Ruangan) selesai.',
                'ip_address' => '127.0.0.1',
                'created_at' => now(),
            ]);
        }
    }
}
