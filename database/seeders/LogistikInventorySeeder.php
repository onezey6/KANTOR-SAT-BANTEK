<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\Logistik\ItemCondition;
use App\Enums\Logistik\ItemStatus;
use App\Enums\Logistik\LocationType;
use App\Enums\Logistik\LogistikRole;
use App\Enums\Logistik\ScanDirection;
use App\Models\Logistik\LogCategory;
use App\Models\Logistik\LogItem;
use App\Models\Logistik\LogKiosDevice;
use App\Models\Logistik\LogLocation;
use App\Models\Logistik\LogSetting;
use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class LogistikInventorySeeder extends Seeder
{
    /**
     * Seed isolated Logistik inventory, locations, categories, roles, settings, and kios devices.
     */
    public function run(): void
    {
        $logRoom = Room::query()->where('slug', 'logistik')->first();

        if ($logRoom === null) {
            return;
        }

        // Pastikan admin_logistik memiliki peran logistik penuh & badge
        User::query()->where('username', 'admin_logistik')->update([
            'logistik_role' => LogistikRole::Admin->value,
            'badge_code' => 'CARD-LOG-ADMIN',
            'rank_name' => 'AKP',
            'position' => 'Kaur Logistik',
            'unit' => 'Ruangan Logistik',
            'nip' => '82040100',
        ]);

        // Seed 4 peran tambahan khusus Ruang Logistik
        $logistikAccounts = [
            [
                'username' => 'gudang_logistik',
                'name' => 'Bripka Dani Setiawan',
                'role' => User::ROLE_STAF,
                'logistik_role' => LogistikRole::PetugasGudang->value,
                'badge_code' => 'CARD-LOG-GDG',
                'rank_name' => 'Bripka',
                'position' => 'Petugas Gudang Logistik',
                'unit' => 'Gudang Logistik',
                'nip' => '90010201',
            ],
            [
                'username' => 'piket_logistik',
                'name' => 'Brigadir Eko Prasetyo',
                'role' => User::ROLE_STAF,
                'logistik_role' => LogistikRole::PetugasPiket->value,
                'badge_code' => 'CARD-LOG-PKT',
                'rank_name' => 'Brigadir',
                'position' => 'Petugas Kios Piket Logistik',
                'unit' => 'Pos Piket Logistik',
                'nip' => '92030302',
            ],
            [
                'username' => 'pimpinan_logistik',
                'name' => 'Kompol Hadi Wijaya',
                'role' => User::ROLE_STAF,
                'logistik_role' => LogistikRole::Pimpinan->value,
                'badge_code' => 'CARD-LOG-PMP',
                'rank_name' => 'Kompol',
                'position' => 'Pimpinan Pengawas Logistik',
                'unit' => 'Pimpinan Satuan',
                'nip' => '79080403',
            ],
            [
                'username' => 'peminjam_logistik',
                'name' => 'Briptu Arya Nugraha',
                'role' => User::ROLE_STAF,
                'logistik_role' => LogistikRole::Peminjam->value,
                'badge_code' => 'CARD-BTK-001',
                'rank_name' => 'Briptu',
                'position' => 'Personel Lapangan',
                'unit' => 'Tim Bantek 1',
                'nip' => '95050504',
            ],
        ];

        foreach ($logistikAccounts as $acc) {
            User::query()->updateOrCreate(
                ['username' => $acc['username']],
                [
                    'room_id' => $logRoom->id,
                    'name' => $acc['name'],
                    'email' => $acc['username'].'@komando.internal',
                    'password' => Hash::make('password123'),
                    'role' => $acc['role'],
                    'logistik_role' => $acc['logistik_role'],
                    'badge_code' => $acc['badge_code'],
                    'rank_name' => $acc['rank_name'],
                    'position' => $acc['position'],
                    'unit' => $acc['unit'],
                    'nip' => $acc['nip'],
                    'is_active' => true,
                ]
            );
        }

        // Settings khusus Ruang Logistik
        $defaults = [
            'instansi_nama' => 'SATUAN BANTUAN TEKNIS — RUANGAN LOGISTIK',
            'instansi_alamat' => 'Jl. Markas Komando Bantek No. 1',
            'instansi_kota' => 'Jakarta',
            'document_place' => 'Jakarta',
            'pejabat_nama' => 'Hendra Kusuma, S.I.K.',
            'pejabat_pangkat' => 'AKP',
            'pejabat_jabatan' => 'Kepala Urusan Logistik',
            'pejabat_nip' => '82040100',
            'document_number_format' => '{seq}/{prefix}/{month_roman}/{year}',
            'document_copies' => '3',
            'face_match_threshold' => '0.60',
        ];

        foreach ($defaults as $key => $value) {
            LogSetting::setValue($logRoom->id, $key, $value);
        }

        // Kategori Barang
        $alkom = LogCategory::query()->updateOrCreate(
            ['room_id' => $logRoom->id, 'code' => 'ALKOM'],
            [
                'name' => 'Alat Komunikasi Taktis',
                'is_serialized' => true,
                'needs_maintenance' => true,
                'description' => 'Handy Talky, Repeater, dan perangkat komunikasi berseri.',
            ]
        );

        $alsus = LogCategory::query()->updateOrCreate(
            ['room_id' => $logRoom->id, 'code' => 'ALSUS'],
            [
                'name' => 'Alat Khusus & Deteksi',
                'is_serialized' => true,
                'needs_maintenance' => true,
                'description' => 'Drone taktis, kamera thermal, dan perlengkapan deteksi.',
            ]
        );

        $bekal = LogCategory::query()->updateOrCreate(
            ['room_id' => $logRoom->id, 'code' => 'BEKAL'],
            [
                'name' => 'Perbekalan & Konsumabel',
                'is_serialized' => false,
                'needs_maintenance' => false,
                'description' => 'Baterai cadangan, kabel taktis, dan perlengkapan non-serial berbasis jumlah.',
            ]
        );

        // Lokasi
        $gudang = LogLocation::query()->updateOrCreate(
            ['room_id' => $logRoom->id, 'code' => 'GDG-LOG-01'],
            [
                'name' => 'Gudang Utama Logistik',
                'type' => LocationType::Gudang,
                'pic_user_id' => User::query()->where('username', 'gudang_logistik')->value('id'),
                'is_restricted' => true,
                'notes' => 'Penyimpanan alkom, alsus, dan perlengkapan lapangan.',
            ]
        );

        $posPiket = LogLocation::query()->updateOrCreate(
            ['room_id' => $logRoom->id, 'code' => 'POS-PKT-01'],
            [
                'name' => 'Pos Kios Piket Logistik',
                'type' => LocationType::Ruang,
                'pic_user_id' => User::query()->where('username', 'piket_logistik')->value('id'),
                'is_restricted' => false,
                'notes' => 'Area serah terima keluar/masuk barang piket.',
            ]
        );

        // Master Barang Inventaris
        $items = [
            [
                'code' => 'LOG-HT-001',
                'barcode' => 'LOG-HT-001',
                'category_id' => $alkom->id,
                'location_id' => $gudang->id,
                'name' => 'Handy Talky Motorola XiR P8668i',
                'brand' => 'Motorola',
                'model' => 'XiR P8668i',
                'serial_number' => 'SN-MOT-8668-01',
                'registration_number' => 'REG-ALK-2026-001',
                'year' => 2026,
                'acquisition_price' => 12500000,
                'condition' => ItemCondition::Baik,
                'status' => ItemStatus::Tersedia,
                'quantity' => 1,
                'min_quantity' => 1,
            ],
            [
                'code' => 'LOG-DRN-001',
                'barcode' => 'LOG-DRN-001',
                'category_id' => $alsus->id,
                'location_id' => $gudang->id,
                'name' => 'Drone Thermal Matrice 30T',
                'brand' => 'DJI',
                'model' => 'Matrice 30T',
                'serial_number' => 'SN-DJI-M30T-09',
                'registration_number' => 'REG-ALS-2026-004',
                'year' => 2026,
                'acquisition_price' => 165000000,
                'condition' => ItemCondition::Baik,
                'status' => ItemStatus::Tersedia,
                'quantity' => 1,
                'min_quantity' => 1,
            ],
            [
                'code' => 'LOG-BAT-001',
                'barcode' => 'LOG-BAT-001',
                'category_id' => $bekal->id,
                'location_id' => $gudang->id,
                'name' => 'Baterai Cadangan HT Li-Ion',
                'brand' => 'Motorola',
                'model' => 'PMNN4493',
                'serial_number' => null,
                'registration_number' => null,
                'year' => 2026,
                'acquisition_price' => 950000,
                'condition' => ItemCondition::Baik,
                'status' => ItemStatus::Tersedia,
                'quantity' => 24,
                'min_quantity' => 5,
            ],
            [
                'code' => 'LOG-KBL-001',
                'barcode' => 'LOG-KBL-001',
                'category_id' => $bekal->id,
                'location_id' => $gudang->id,
                'name' => 'Kabel Roll Taktis 50 Meter',
                'brand' => 'Bantek Supply',
                'model' => 'KR-50M',
                'serial_number' => null,
                'registration_number' => null,
                'year' => 2026,
                'acquisition_price' => 1200000,
                'condition' => ItemCondition::Baik,
                'status' => ItemStatus::Tersedia,
                'quantity' => 2,
                'min_quantity' => 5,
            ],
        ];

        foreach ($items as $itemData) {
            LogItem::query()->updateOrCreate(
                ['room_id' => $logRoom->id, 'code' => $itemData['code']],
                $itemData
            );
        }

        // Perangkat Kios Keluar & Kios Masuk
        LogKiosDevice::query()->updateOrCreate(
            ['room_id' => $logRoom->id, 'name' => 'Kios Pintu Keluar Logistik'],
            [
                'direction' => ScanDirection::Keluar,
                'token' => LogKiosDevice::query()->where('room_id', $logRoom->id)->where('direction', ScanDirection::Keluar->value)->value('token') ?? Str::random(32),
                'location_id' => $posPiket->id,
                'is_active' => true,
                'notes' => 'Terminal scan keluar barang & verifikasi wajah.',
            ]
        );

        LogKiosDevice::query()->updateOrCreate(
            ['room_id' => $logRoom->id, 'name' => 'Kios Pintu Masuk Logistik'],
            [
                'direction' => ScanDirection::Masuk,
                'token' => LogKiosDevice::query()->where('room_id', $logRoom->id)->where('direction', ScanDirection::Masuk->value)->value('token') ?? Str::random(32),
                'location_id' => $posPiket->id,
                'is_active' => true,
                'notes' => 'Terminal scan pengembalian barang & cek kondisi.',
            ]
        );
    }
}
