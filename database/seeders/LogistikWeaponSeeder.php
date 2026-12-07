<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\Logistik\ItemCondition;
use App\Enums\Logistik\ItemStatus;
use App\Enums\Logistik\LocationType;
use App\Models\Logistik\LogCategory;
use App\Models\Logistik\LogItem;
use App\Models\Logistik\LogLocation;
use App\Models\Room;
use App\Services\Logistik\InventoryService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;

class LogistikWeaponSeeder extends Seeder
{
    /**
     * Empty sample inventory items and import Satbantek weapons data into Logistik Inventory.
     */
    public function run(): void
    {
        $logRoom = Room::query()->where('slug', 'logistik')->first();

        if ($logRoom === null) {
            return;
        }

        $csvPath = database_path('data/senjata_satbantek_2026.csv');
        if (! File::exists($csvPath)) {
            throw new RuntimeException('File data senjata tidak ditemukan: '.$csvPath);
        }

        $records = $this->parseCsv($csvPath);

        DB::transaction(function () use ($logRoom, $records): void {
            // Kosongkan data inventaris barang contoh yang tidak memiliki riwayat peminjaman aktif
            LogItem::withTrashed()
                ->where('room_id', $logRoom->id)
                ->whereIn('code', ['LOG-HT-001', 'LOG-DRN-001', 'LOG-BAT-001', 'LOG-KBL-001'])
                ->whereDoesntHave('loanItems')
                ->forceDelete();

            $weaponCategory = LogCategory::query()->updateOrCreate(
                ['room_id' => $logRoom->id, 'code' => 'SENJATA'],
                [
                    'name' => 'Senjata',
                    'is_serialized' => true,
                    'needs_maintenance' => true,
                    'description' => 'Inventaris senjata api Satbantek beserta pemegang, nomor senpi, dan status kegiatan/lokasi.',
                ]
            );

            $gudangSenpi = LogLocation::query()->updateOrCreate(
                ['room_id' => $logRoom->id, 'code' => 'GDG-SENPI-01'],
                [
                    'name' => 'Gudang Senjata Satbantek',
                    'type' => LocationType::Gudang,
                    'is_restricted' => true,
                    'notes' => 'Gudang penyimpanan dan kendali senjata api Satbantek.',
                ]
            );

            $lapanganLocation = LogLocation::query()->updateOrCreate(
                ['room_id' => $logRoom->id, 'code' => 'PEMEGANG-OPS'],
                [
                    'name' => 'Di Pemegang / Penugasan',
                    'type' => LocationType::Luar,
                    'is_restricted' => false,
                    'notes' => 'Senjata berada pada personel organik atau penugasan/kegiatan operasi.',
                ]
            );

            $existingBarcodes = LogItem::withTrashed()
                ->where('room_id', $logRoom->id)
                ->where('category_id', '!=', $weaponCategory->id)
                ->pluck('barcode')
                ->all();
            $usedBarcodes = array_fill_keys($existingBarcodes, true);

            $now = now();
            $rows = [];

            foreach ($records as $index => $record) {
                $seq = $index + 1;
                $code = sprintf('SENPI-%04d', $seq);
                $rawSerial = $record['serial_number'];
                $barcodeBase = strtoupper(preg_replace('/\s+/', '-', trim($rawSerial)) ?: $code);
                $barcode = $barcodeBase;

                if (isset($usedBarcodes[$barcode])) {
                    $barcode = $barcodeBase.'-'.$seq;
                }
                $usedBarcodes[$barcode] = true;

                [$condition, $status, $locationId] = $this->resolveState(
                    $record['deployment_status'],
                    $gudangSenpi->id,
                    $lapanganLocation->id
                );

                $noteParts = array_filter([
                    $record['inspection_note'],
                    $record['holder_name'] ? 'Pemegang: '.trim(($record['holder_rank'] ? $record['holder_rank'].' ' : '').$record['holder_name']) : null,
                    $record['holder_nrp'] ? 'NRP: '.$record['holder_nrp'] : null,
                    $record['holder_unit'] ? 'Den: '.$record['holder_unit'] : null,
                    $record['deployment_status'] ? 'Keterangan: '.$record['deployment_status'] : null,
                ]);

                $rows[] = [
                    'room_id' => $logRoom->id,
                    'category_id' => $weaponCategory->id,
                    'location_id' => $locationId,
                    'code' => $code,
                    'barcode' => $barcode,
                    'name' => $record['model'],
                    'brand' => $record['brand'],
                    'model' => $record['model'],
                    'weapon_group' => $record['weapon_group'],
                    'serial_number' => $rawSerial,
                    'registration_number' => null,
                    'holder_name' => $record['holder_name'],
                    'holder_rank' => $record['holder_rank'],
                    'holder_nrp' => $record['holder_nrp'],
                    'holder_unit' => $record['holder_unit'],
                    'deployment_status' => $record['deployment_status'],
                    'inspection_note' => $record['inspection_note'],
                    'year' => 2026,
                    'acquisition_date' => null,
                    'acquisition_price' => 0,
                    'condition' => $condition->value,
                    'status' => $status->value,
                    'quantity' => 1,
                    'min_quantity' => 1,
                    'image_path' => null,
                    'metadata' => null,
                    'notes' => implode(' | ', $noteParts),
                    'created_at' => $now,
                    'updated_at' => $now,
                    'deleted_at' => null,
                ];
            }

            foreach (array_chunk($rows, 200) as $chunk) {
                LogItem::query()->upsert(
                    $chunk,
                    ['room_id', 'code'],
                    [
                        'category_id',
                        'location_id',
                        'barcode',
                        'name',
                        'brand',
                        'model',
                        'weapon_group',
                        'serial_number',
                        'holder_name',
                        'holder_rank',
                        'holder_nrp',
                        'holder_unit',
                        'deployment_status',
                        'inspection_note',
                        'year',
                        'condition',
                        'status',
                        'quantity',
                        'min_quantity',
                        'notes',
                        'deleted_at',
                        'updated_at',
                    ]
                );
            }
        });

        app(InventoryService::class)->syncAllWeaponsToFirearms($logRoom->id);
    }

    /**
     * @return list<array{
     *     weapon_group: string,
     *     brand: string,
     *     model: string,
     *     serial_number: string,
     *     holder_name: ?string,
     *     holder_rank: ?string,
     *     holder_nrp: ?string,
     *     holder_unit: ?string,
     *     deployment_status: ?string,
     *     inspection_note: ?string
     * }>
     */
    private function parseCsv(string $csvPath): array
    {
        $handle = fopen($csvPath, 'rb');
        if ($handle === false) {
            throw new RuntimeException('Gagal membuka file CSV senjata.');
        }

        $records = [];
        $currentGroup = 'Senpi Laras Panjang';
        $currentBrand = 'Steyr';
        $currentModel = 'STEYR AUG A3 SF';
        $currentInspection = null;
        $cols = ['serial' => 2, 'name' => 3, 'rank' => 4, 'nrp' => 5, 'den' => null, 'ket' => 6];

        while (($row = fgetcsv($handle)) !== false) {
            $trimmed = array_map(static fn (?string $val): string => preg_replace('/\s+/', ' ', trim((string) $val)) ?? '', $row);
            $nonEmpty = array_values(array_filter($trimmed, static fn (string $v): bool => $v !== ''));

            if ($nonEmpty === []) {
                continue;
            }

            $joined = strtoupper(implode(' | ', $nonEmpty));

            // Abaikan baris rekap TOTAL / DI ANGGOTA / GUDANG / PRATAMA / RUSAK / HILANG
            if (str_contains($joined, 'KETERANGAN :')
                || str_contains($joined, 'KETERANGAN SENJATA')
                || str_contains($joined, 'TOTAL :')
                || str_starts_with($joined, 'DI ANGGOTA')
                || str_starts_with($joined, 'GUDANG :')
                || str_starts_with($joined, 'PRATAMA :')
                || str_starts_with($joined, 'PIKET :')
                || str_starts_with($joined, 'HILANG :')
                || str_starts_with($joined, 'RUSAK :')
            ) {
                continue;
            }

            // Deteksi judul section utama & tanggal pengecekan
            foreach ($trimmed as $cell) {
                if (stripos($cell, 'PENGECEKAN') !== false) {
                    $currentInspection = strtoupper($cell);
                }
            }

            if (str_contains($joined, 'SENJATA STEYR AUG A3SF')) {
                $currentGroup = 'Senpi Laras Panjang';
                $currentBrand = 'Steyr';
                $currentModel = 'STEYR AUG A3 SF';

                continue;
            }

            if (str_contains($joined, 'SENJATA SNIPER')) {
                $currentGroup = 'Senpi Sniper';

                continue;
            }

            if ($trimmed[0] === 'SIG SAUER MCX') {
                $currentGroup = 'Senpi MCX / MPX';
                $currentBrand = 'Sig Sauer';
                $currentModel = 'SIG SAUER MCX KAL 5.56';
                $currentInspection = null;

                continue;
            }

            if (str_contains($joined, 'DAFTAR SENPI PENDEK SAT BANTEK 2026')) {
                $currentGroup = 'Senpi Pendek';

                continue;
            }

            if (str_contains($joined, 'SENJATA SAGL')) {
                $currentGroup = 'SAGL';
                $currentBrand = 'SAGL';
                $currentModel = 'SENJATA SAGL';
                $currentInspection = null;

                continue;
            }

            if (str_contains($joined, 'SENJATA SIG SAUER-MPX')) {
                $currentGroup = 'Senpi MCX / MPX';
                $currentBrand = 'Sig Sauer';
                $currentModel = 'SIG SAUER MPX';

                continue;
            }

            if (str_contains($joined, 'SENJATA MESIN RINGAN')) {
                $currentGroup = 'Senjata Mesin Ringan';

                continue;
            }

            if (str_contains($joined, 'SENPI SERBU AR-M5T BULGARIA')) {
                $currentGroup = 'Senpi Serbu';
                $currentBrand = 'Arsenal Bulgaria';
                $currentModel = 'AR-M5T BULGARIA';
                $currentInspection = null;

                continue;
            }

            // Deteksi baris header kolom
            if (in_array('NO SENPI', array_map('strtoupper', $trimmed), true)) {
                $upperCols = array_map('strtoupper', $trimmed);
                $serialIdx = array_search('NO SENPI', $upperCols, true);
                $nameIdx = array_search('NAMA', $upperCols, true);
                $rankIdx = array_search('PANGKAT', $upperCols, true);
                $nrpIdx = array_search('NRP', $upperCols, true);
                $denIdx = array_search('DEN', $upperCols, true);
                $ketIdx = array_search('KETERANGAN', $upperCols, true);

                $cols = [
                    'serial' => is_int($serialIdx) ? $serialIdx : 2,
                    'name' => is_int($nameIdx) ? $nameIdx : 3,
                    'rank' => is_int($rankIdx) ? $rankIdx : 4,
                    'nrp' => is_int($nrpIdx) ? $nrpIdx : 5,
                    'den' => is_int($denIdx) ? $denIdx : null,
                    'ket' => is_int($ketIdx) ? $ketIdx : 6,
                ];

                continue;
            }

            // Abaikan baris penomoran kolom "1,,2,3,4,5,6"
            if (in_array($trimmed[0] ?? '', ['1', ''], true) && in_array('2', $trimmed, true) && in_array('3', $trimmed, true) && in_array('4', $trimmed, true)) {
                continue;
            }

            // Deteksi sub-header jenis senjata
            $firstCell = strtoupper($trimmed[0] ?? '');
            if ($firstCell !== '' && ! ctype_digit($firstCell)) {
                $weaponMeta = $this->matchWeaponHeader($firstCell);
                if ($weaponMeta !== null) {
                    [$currentBrand, $currentModel] = $weaponMeta;

                    continue;
                }

                if (in_array($firstCell, ['SNIPER', 'SMR'], true)) {
                    continue;
                }
            }

            // Hanya proses baris data yang kolom NO-nya angka
            if (! ctype_digit($firstCell)) {
                continue;
            }

            $serial = $trimmed[$cols['serial']] ?? '';
            if ($serial === '') {
                continue;
            }

            $holderName = $trimmed[$cols['name']] ?? '';
            $holderRank = $trimmed[$cols['rank']] ?? '';
            $holderNrp = $trimmed[$cols['nrp']] ?? '';
            $holderUnit = $cols['den'] !== null ? ($trimmed[$cols['den']] ?? '') : '';
            $ket = $trimmed[$cols['ket']] ?? '';

            // Kasus khusus ARSENAL pada CSV: nama model "Arsenal Kal 7.62 X 51 mm" ada di kolom NAMA
            if ($currentModel === 'ARSENAL KAL 7.62 X 51 MM' && stripos($holderName, 'Arsenal Kal') !== false) {
                $holderName = '';
            }

            $deployment = $this->normalizeDeployment($ket);

            $records[] = [
                'weapon_group' => $currentGroup,
                'brand' => $currentBrand,
                'model' => $currentModel,
                'serial_number' => $serial,
                'holder_name' => $holderName !== '' ? $holderName : null,
                'holder_rank' => $holderRank !== '' ? $holderRank : null,
                'holder_nrp' => $holderNrp !== '' ? $holderNrp : null,
                'holder_unit' => $holderUnit !== '' ? $holderUnit : null,
                'deployment_status' => $deployment,
                'inspection_note' => $currentInspection,
            ];
        }

        fclose($handle);

        return $records;
    }

    /**
     * @return ?array{0: string, 1: string}
     */
    private function matchWeaponHeader(string $header): ?array
    {
        return match (true) {
            str_contains($header, 'STEYR AUG A3 SF') => ['Steyr', 'STEYR AUG A3 SF'],
            str_contains($header, 'SSG 08') => ['Steyr', 'STEYR SSG 08 KAL 7.62'],
            str_contains($header, 'BERRET') => ['Barrett', 'BERRET KAL 338'],
            str_contains($header, 'STEEL CORE') => ['Steel Core', 'STEEL CORE KAL 7.62'],
            str_contains($header, 'SIG SAUER 716') => ['Sig Sauer', 'SIG SAUER 716 KAL 7.62'],
            str_contains($header, 'SIG SAUER LPR M400') => ['Sig Sauer', 'SIG SAUER LPR M400 KAL 5.56'],
            str_contains($header, 'KNIGHTS ARMAMENT') => ['Knights Armament', 'KAC (KNIGHTS ARMAMENT) KAL 7,62'],
            str_contains($header, 'SIG SAUER MCX KAL') => ['Sig Sauer', 'SIG SAUER MCX KAL 5.56'],
            str_contains($header, 'CZ 99') => ['CZ', 'CZ 99 KAL 9MM'],
            str_contains($header, 'SIG SAUER P226') => ['Sig Sauer', 'SIG SAUER P226 KAL 9MM'],
            str_contains($header, 'SIG SAUER P320') => ['Sig Sauer', 'SIG SAUER P320 KAL 9MM'],
            str_contains($header, 'GLOCK 17C') => ['Glock', 'GLOCK 17C KAL 9MM'],
            str_contains($header, 'GLOCK 17') => ['Glock', 'GLOCK 17 KAL 9MM'],
            str_contains($header, 'CHEROKEE') => ['Cherokee', 'CHEROKEE BLACK KAL 9MM'],
            str_contains($header, 'HS-9') => ['HS Produkt', 'HS-9 KAL 9MM'],
            str_contains($header, 'MINIMI MK3') => ['FN Herstal', 'MINIMI MK3 KAL 5.56'],
            $header === 'ARSENAL' => ['Arsenal', 'ARSENAL KAL 7.62 X 51 MM'],
            str_contains($header, 'OOW KAL 5.56') => ['OOW', 'OOW KAL 5.56'],
            str_contains($header, 'AR-M5T BULGARIA') => ['Arsenal Bulgaria', 'AR-M5T BULGARIA'],
            default => null,
        };
    }

    private function normalizeDeployment(string $raw): ?string
    {
        $clean = strtoupper(preg_replace('/\s+/', ' ', trim($raw)) ?? '');
        if ($clean === '') {
            return null;
        }

        if ($clean === '19/3/25LARAS KEMBUNG') {
            return '19/3/25 LARAS KEMBUNG';
        }

        return $clean;
    }

    /**
     * @return array{0: ItemCondition, 1: ItemStatus, 2: int}
     */
    private function resolveState(?string $deployment, int $gudangId, int $lapanganId): array
    {
        if ($deployment === 'HILANG') {
            return [ItemCondition::Hilang, ItemStatus::Dihapuskan, $lapanganId];
        }

        if ($deployment !== null && (str_contains($deployment, 'LARAS KEMBUNG') || $deployment === 'RUSAK')) {
            return [ItemCondition::RusakBerat, ItemStatus::Diservis, $gudangId];
        }

        if ($deployment === 'GUDANG') {
            return [ItemCondition::Baik, ItemStatus::Tersedia, $gudangId];
        }

        return [ItemCondition::Baik, ItemStatus::Dipinjam, $lapanganId];
    }
}
