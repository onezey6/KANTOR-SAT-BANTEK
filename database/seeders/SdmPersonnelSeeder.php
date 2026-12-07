<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Room;
use App\Models\Sdm\SdmPersonnel;
use Illuminate\Database\Seeder;

class SdmPersonnelSeeder extends Seeder
{
    public function run(): void
    {
        $sdmRoom = Room::query()->where('slug', 'sdm')->first();
        if ($sdmRoom === null) {
            return;
        }

        $csvPath = database_path('seeders/data/personel_satbantek.csv');
        if (! is_file($csvPath)) {
            return;
        }

        $handle = fopen($csvPath, 'r');
        if ($handle === false) {
            return;
        }

        // Skip header
        fgetcsv($handle);

        $referenceToday = now('Asia/Jakarta')->startOfDay();
        $order = 1;

        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) < 5) {
                continue;
            }

            $name = trim((string) $row[1]);
            $rank = trim((string) $row[2]);
            $nrp = preg_replace('/\.0$/', '', trim((string) $row[3])) ?? trim((string) $row[3]);
            $position = trim((string) $row[4]);

            if ($name === '' || $nrp === '') {
                continue;
            }

            $tmtJabatan = null;
            $basePosition = $position;

            if (preg_match('/\((\d+)\s+Tahun\s+(\d+)\s+Bulan\s+(\d+)\s+Hari\)\s*$/i', $position, $matches) === 1) {
                $years = (int) $matches[1];
                $months = (int) $matches[2];
                $days = (int) $matches[3];
                $tmtJabatan = $referenceToday->copy()
                    ->subYears($years)
                    ->subMonths($months)
                    ->subDays($days)
                    ->toDateString();
                $basePosition = trim(substr($position, 0, -strlen($matches[0])));
            }

            SdmPersonnel::query()->updateOrCreate(
                ['room_id' => $sdmRoom->id, 'nrp' => $nrp],
                [
                    'sort_order' => $order,
                    'name' => $name,
                    'rank' => $rank,
                    'position' => $position,
                    'base_position' => $basePosition,
                    'tmt_jabatan' => $tmtJabatan,
                ]
            );
            $order++;
        }

        fclose($handle);
    }
}
