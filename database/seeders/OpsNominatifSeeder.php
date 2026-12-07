<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Ops\OpsGunkuatRecap;
use App\Models\Ops\OpsNominatifPersonnel;
use App\Models\Room;
use Illuminate\Database\Seeder;

class OpsNominatifSeeder extends Seeder
{
    public function run(): void
    {
        $opsRoom = Room::query()->where('slug', 'ops')->first();
        if ($opsRoom === null) {
            return;
        }

        $csvPath = database_path('seeders/data/nominatif_ops_2026_12_01.csv');
        if (! is_file($csvPath)) {
            return;
        }

        $handle = fopen($csvPath, 'r');
        if ($handle === false) {
            return;
        }

        OpsNominatifPersonnel::query()->where('room_id', $opsRoom->id)->delete();
        OpsGunkuatRecap::query()->where('room_id', $opsRoom->id)->delete();

        $mode = 'nominatif'; // nominatif | gunkuat | tail_detasemen
        $currentGroup = 'PIMPINAN';
        $recapOrder = 1;
        $dateStr = '2026-12-01';

        while (($row = fgetcsv($handle)) !== false) {
            $col0 = trim((string) ($row[0] ?? ''));
            $col1 = trim((string) ($row[1] ?? ''));
            $col2 = trim((string) ($row[2] ?? ''));
            $col3 = trim((string) ($row[3] ?? ''));
            $col4 = trim((string) ($row[4] ?? ''));
            $col5 = trim((string) ($row[5] ?? ''));
            $col6 = trim((string) ($row[6] ?? ''));
            $col7 = trim((string) ($row[7] ?? ''));

            if ($col0 === '' && $col1 === '' && $col2 === '') {
                continue;
            }

            if (str_starts_with(strtoupper($col0), 'REKAP GUNKUAT')) {
                $mode = 'gunkuat';

                continue;
            }

            if ($mode === 'gunkuat') {
                if (strtoupper($col0) === 'NO' && strtoupper($col1) === 'RINCIAN') {
                    continue;
                }
                if (strtoupper($col0) === 'DETASEMEN POH DANPAS GEGANA') {
                    $mode = 'tail_detasemen';

                    continue;
                }

                $isHeader = ($col2 === '' && $col3 === '' && $col4 === '');
                OpsGunkuatRecap::query()->create([
                    'room_id' => $opsRoom->id,
                    'sort_order' => $recapOrder++,
                    'kode' => $col0 !== '' ? $col0 : null,
                    'rincian' => $col1,
                    'jumlah' => (int) preg_replace('/[^0-9]/', '', $col2),
                    'anggota' => (int) preg_replace('/[^0-9]/', '', $col3),
                    'pns' => (int) preg_replace('/[^0-9]/', '', $col4),
                    'is_header' => $isHeader,
                    'tanggal_rekap' => $dateStr,
                ]);

                continue;
            }

            if ($mode === 'tail_detasemen') {
                continue;
            }

            // Skip top title and header rows
            if (
                str_starts_with(strtoupper($col0), 'NOMINATIF PERSONIL')
                || strtoupper($col0) === 'NO'
                || ($col0 === '1' && $col1 === '2' && $col2 === '3')
            ) {
                continue;
            }

            // Group / Sub-group header row (e.g. "STAFF", "LOG", "OPS", "TOC", etc.)
            if (! is_numeric($col0) && $col2 === '' && $col3 === '') {
                $currentGroup = trim($col0);

                continue;
            }

            // Data row: NO, NO_SUB, NAMA, PANGKAT, NRP, JABATAN, PENUGASAN, KETERANGAN
            if (is_numeric($col0) && $col2 !== '') {
                $cleanNrp = ltrim(trim($col4), '`');
                OpsNominatifPersonnel::query()->create([
                    'room_id' => $opsRoom->id,
                    'no_global' => (int) $col0,
                    'no_sub' => (int) ($col1 ?: 1),
                    'kelompok_penugasan' => $currentGroup,
                    'nama' => $col2,
                    'pangkat' => trim($col3),
                    'nrp' => $cleanNrp !== '' ? $cleanNrp : '-',
                    'jabatan_struktural' => $col5 !== '' ? $col5 : null,
                    'penugasan' => $col6 !== '' ? $col6 : null,
                    'keterangan' => $col7 !== '' ? $col7 : null,
                    'tanggal_nominatif' => $dateStr,
                ]);
            }
        }

        fclose($handle);
    }
}
