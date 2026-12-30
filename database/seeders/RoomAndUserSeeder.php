<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Room;
use App\Models\User;
use App\Services\RoomStorageQuotaService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class RoomAndUserSeeder extends Seeder
{
    /**
     * Seed the 9 isolated command rooms, 1 Super Admin, and 1 Admin per room.
     */
    public function run(): void
    {
        $roomsData = [
            [
                'code' => 'LOG',
                'name' => 'Ruangan Logistik',
                'slug' => 'logistik',
                'icon' => 'crosshair',
                'description' => 'Kendali gudang senjata api, amunisi piket, SIMSA, dan perawatan senpi.',
            ],
            [
                'code' => 'TIK',
                'name' => 'Ruangan TIK',
                'slug' => 'tik',
                'icon' => 'cpu',
                'description' => 'Pengelolaan jaringan komunikasi taktis, radio komando, dan infrastruktur IT.',
            ],
            [
                'code' => 'PROV',
                'name' => 'Ruangan Provost',
                'slug' => 'provost',
                'icon' => 'folder-lock',
                'description' => 'Penegakan ketertiban, arsip ABK bulanan, rekap absen, dan pembinaan disiplin.',
            ],
            [
                'code' => 'KEU',
                'name' => 'Ruang Keuangan',
                'slug' => 'keuangan',
                'icon' => 'wallet',
                'description' => 'Administrasi perwabkeu, pencairan anggaran operasional, dan buku kas satuan.',
            ],
            [
                'code' => 'TAUD',
                'name' => 'Ruang TAUD',
                'slug' => 'taud',
                'icon' => 'mail',
                'description' => 'Tata usaha urusan dalam, surat-menyurat kedinasan, dan disposisi pimpinan.',
            ],
            [
                'code' => 'OPS',
                'name' => 'Ruang Ops',
                'slug' => 'ops',
                'icon' => 'compass',
                'description' => 'Pengendalian operasi bantuan teknis, Sprin penugasan, dan posko siaga.',
            ],
            [
                'code' => 'SDM',
                'name' => 'Ruang SDM',
                'slug' => 'sdm',
                'icon' => 'users',
                'description' => 'Pembinaan personel, UKP/KGB, pendidikan pengembangan, dan perawatan anggota.',
            ],
            [
                'code' => 'REN',
                'name' => 'Ruang Perencanaan',
                'slug' => 'perencanaan',
                'icon' => 'chart-bar',
                'description' => 'Penyusunan Renja, DIPA, SAKIP, e-Monev, revisi SAKTI, dan laporan Pasgegana.',
            ],
            [
                'code' => 'YANMA',
                'name' => 'Ruang Yanma Bantek',
                'slug' => 'yanma',
                'icon' => 'building',
                'description' => 'Pelayanan markas, angkutan dinas, pemondokan, protokoler/Korsik, dan Pam Mako.',
            ],
            [
                'code' => 'PID',
                'name' => 'Ruangan PID',
                'slug' => 'pid',
                'icon' => 'megaphone',
                'description' => 'Penyimpanan dokumentasi satuan, rilis media, layanan informasi publik, dan fungsi umum PID.',
            ],
        ];

        User::query()->updateOrCreate(
            ['username' => 'superadmin'],
            [
                'room_id' => null,
                'name' => 'Komandan Pusat (Super Admin)',
                'email' => 'superadmin@komando.internal',
                'password' => Hash::make('AdminKantor#2026'),
                'role' => User::ROLE_SUPER_ADMIN,
                'is_active' => true,
            ]
        );

        foreach ($roomsData as $roomItem) {
            $defaultQuota = RoomStorageQuotaService::DEFAULT_QUOTAS_GB[$roomItem['slug']] ?? 25;
            $room = Room::query()->updateOrCreate(
                ['slug' => $roomItem['slug']],
                [
                    'code' => $roomItem['code'],
                    'name' => $roomItem['name'],
                    'icon' => $roomItem['icon'],
                    'description' => $roomItem['description'],
                    'storage_quota_gb' => $defaultQuota,
                    'is_active' => true,
                ]
            );

            User::query()->updateOrCreate(
                ['username' => 'admin_'.$room->slug],
                [
                    'room_id' => $room->id,
                    'name' => 'Admin '.$room->name,
                    'email' => 'admin.'.$room->slug.'@komando.internal',
                    'password' => Hash::make('password123'),
                    'role' => User::ROLE_ADMIN_RUANG,
                    'is_active' => true,
                ]
            );

            User::query()->updateOrCreate(
                ['username' => 'staf_'.$room->slug],
                [
                    'room_id' => $room->id,
                    'name' => 'Staf '.$room->name,
                    'email' => 'staf.'.$room->slug.'@komando.internal',
                    'password' => Hash::make('password123'),
                    'role' => User::ROLE_STAF,
                    'is_active' => true,
                ]
            );
        }
    }
}
