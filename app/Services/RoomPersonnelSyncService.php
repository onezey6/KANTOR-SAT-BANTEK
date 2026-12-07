<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Ops\OpsNominatifPersonnel;
use App\Models\Room;
use App\Models\RoomPersonnel;
use App\Models\Sdm\SdmPersonnel;
use Illuminate\Support\Str;

class RoomPersonnelSyncService
{
    /**
     * Map Ops Nominatif group names to room slugs.
     *
     * @var array<string, string>
     */
    private const GROUP_TO_SLUG = [
        'LOG' => 'logistik',
        'SDM' => 'sdm',
        'OPS' => 'ops',
        'TOC' => 'ops',
        'PROVOS' => 'provost',
        'TAUD' => 'taud',
        'KEU' => 'keuangan',
        'TIK' => 'tik',
        'REN' => 'perencanaan',
        'YANMA' => 'yanma',
        'PID' => 'pid',
    ];

    /**
     * Synchronize personnel from Ops Nominatif and SDM Personnel into their respective rooms.
     *
     * @return array<string, int>
     */
    public function syncAll(): array
    {
        $roomsBySlug = Room::query()->get()->keyBy('slug');
        $sdmByNrp = SdmPersonnel::query()->get()->keyBy('nrp');
        $sdmByName = SdmPersonnel::query()->get()->keyBy(fn (SdmPersonnel $p) => Str::upper(trim($p->name)));

        $counts = [];
        foreach ($roomsBySlug->keys() as $slug) {
            $counts[$slug] = 0;
        }

        // 1. Sync from Ops Nominatif Staff & PID groups
        $opsRows = OpsNominatifPersonnel::query()
            ->whereIn('kelompok_penugasan', array_keys(self::GROUP_TO_SLUG))
            ->orderBy('no_global')
            ->get();

        foreach ($opsRows as $row) {
            $slug = self::GROUP_TO_SLUG[$row->kelompok_penugasan] ?? null;
            $room = $slug !== null ? $roomsBySlug->get($slug) : null;
            if ($room === null) {
                continue;
            }

            $nrp = trim($row->nrp);
            if ($nrp === '' || strtoupper($nrp) === 'PNS') {
                $matchedSdm = $sdmByName->get(Str::upper(trim($row->nama)));
                $nrp = $matchedSdm?->nrp ?? ('PNS-'.Str::slug($row->nama));
            } else {
                $matchedSdm = $sdmByNrp->get($nrp);
            }

            RoomPersonnel::query()->updateOrCreate(
                ['room_id' => $room->id, 'nrp' => $nrp],
                [
                    'nama' => $row->nama,
                    'pangkat' => $row->pangkat,
                    'jabatan' => $matchedSdm?->cleanPosition() ?? $row->jabatan_struktural,
                    'penugasan' => $row->penugasan,
                    'source_group' => $row->kelompok_penugasan,
                    'tmt_jabatan' => $matchedSdm?->tmt_jabatan,
                ]
            );
            $counts[$slug]++;
        }

        // 2. Also ensure SDM Urusan personnel from SdmPersonnel (e.g., UR LOG, UR SDM, UR OPS, etc.) are included
        $sdmPatterns = [
            'logistik' => ['URLOG', 'UR LOG', 'URPAL URLOG', 'URBEKUM URLOG'],
            'sdm' => ['UR SDM', 'URSDM', 'URBINDIKLAT UR SDM'],
            'ops' => ['UROPS', 'UR OPS', 'URMINOPS', 'URDALOPS'],
            'provost' => ['URPROVOS', 'UR PROVOS', 'URHARTIB', 'URRIKSA'],
            'taud' => ['TAUD'],
            'keuangan' => ['URKEU', 'UR KEU'],
            'tik' => ['URTIK', 'UR TIK'],
            'perencanaan' => ['URREN', 'UR REN', 'URPROGAR', 'URANEV'],
            'yanma' => ['URYANMA', 'UR YANMA'],
        ];

        $allSdm = SdmPersonnel::query()->orderBy('sort_order')->get();
        foreach ($allSdm as $sdm) {
            $posUpper = Str::upper($sdm->cleanPosition());
            foreach ($sdmPatterns as $slug => $keywords) {
                $room = $roomsBySlug->get($slug);
                if ($room === null) {
                    continue;
                }

                $matched = false;
                foreach ($keywords as $kw) {
                    if (str_contains($posUpper, $kw)) {
                        $matched = true;
                        break;
                    }
                }

                if (! $matched) {
                    continue;
                }

                $exists = RoomPersonnel::query()
                    ->where('room_id', $room->id)
                    ->where('nrp', $sdm->nrp)
                    ->exists();

                if (! $exists) {
                    RoomPersonnel::query()->create([
                        'room_id' => $room->id,
                        'nama' => $sdm->name,
                        'pangkat' => $sdm->rank,
                        'nrp' => $sdm->nrp,
                        'jabatan' => $sdm->cleanPosition(),
                        'penugasan' => 'STAFF '.strtoupper($room->code),
                        'source_group' => 'SDM',
                        'tmt_jabatan' => $sdm->tmt_jabatan,
                    ]);
                    $counts[$slug]++;
                }
            }
        }

        return $counts;
    }
}
