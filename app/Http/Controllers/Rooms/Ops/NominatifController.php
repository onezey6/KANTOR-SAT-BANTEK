<?php

declare(strict_types=1);

namespace App\Http\Controllers\Rooms\Ops;

use App\Http\Controllers\Concerns\ResolvesCurrentRoom;
use App\Http\Controllers\Controller;
use App\Models\Ops\OpsGunkuatRecap;
use App\Models\Ops\OpsNominatifPersonnel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class NominatifController extends Controller
{
    use ResolvesCurrentRoom;

    /**
     * Map Rekap Gunkuat labels (and section totals) to exact kelompok_penugasan groups.
     *
     * @return array<string, list<string>>
     */
    private function gunkuatGroupMap(): array
    {
        return [
            'Dinas Dalam ADC dan Driver Pimpinan' => ['DRIVER & ADC'],
            'BKO Mako Brimob' => ['BKO MAKO KORBRIMOB'],
            'BP Pasgegana' => ['BP PAS GEGANA'],
            'Detasemen Siaga Kontijensi' => ['DETASEMEN SIAGA KONTIJENSI'],
            'Gangguan Kamtibmas Intensitas Tinggi (GKIT)' => ['GANGGUAN KAMTIBMAS INTENSITAS TINGGI (GKIT)'],
            'DEN POH Danpas Gegana' => ['DETASEMEN POH DANPAS GEGANA'],
            'PAM Kediaman RI 1 - Kertanagara dan Mabes Polri' => ['PAM KERTANEGARA'],
            'Piket Penjagaan Mako Pasgegana' => ['PIKET PAS'],
            'Piket Penjagaan Mako Sat Bantek' => ['TIM 1', 'TIM 2', 'TIM 3'],
            'PIKET POSKO QUICK WINS' => ['PIKET POSKO QUICK WINS'],
            'BKO PUSDIK BRIMOB' => ['BKO PUSDIK BRIMOB'],
            'BKO DENSUS' => ['BKO DENSUS'],
            'BKO BARESKRIM' => ['BKO BARESKRIM'],
            'BKO POLDA PAPUA - Ops Amole' => ['OPS AMOLE 2026 II'],
            'BKO POLDA PAPUA - Ops Damai Cartenz' => ['OPS DAMAI CARTENZ TH 2026'],
            'PAM TB 1' => ['PAM TB 1'],
            'Pelayanan Keamanan' => ['YANKAM PAS', 'YANKAM SAT'],
            'Pamwal Pejabat Negara' => ['PEJABAT NEGARA'],
            'Pamwal Pejabat Polri' => ['PEJABAT POLRI'],
            'Pamwal Purnawirawan Polri' => ['PURNAWIRAWAN POLRI'],
            'PRA OPS DAMAI CARTENZ' => ['PRAOPS DAMAI CARTENZ TH 2027'],
            'PEMBINA PRATAMA' => ['PEMBINA PRATAMA'],
            'DIK BANG JUNGLE WARFARE' => ['DIK BANG JUNGLE WARFARE'],
            'TC (MENEMBAK, SWAT CHALLENGE)' => ['TC MENEMBAK', 'SELEKSI SWAT CHALLENGE'],
            'RECON' => ['RECON'],
            'Wind Tunnel/ Terjun Payung' => ['TERJUN PAYUNG DAN WIND TUNNEL'],
            'DIK PAG' => ['DIK PAG'],
            'Kuliah S1' => ['KULIAH S1'],
            'SAKIT MENAHUN' => ['SAKIT MENAHUN'],
            'DISERSI (KABUR)' => ['DISERSI (KABUR)'],
            'Personel Staff' => ['PIMPINAN', 'LOG', 'SDM', 'OPS', 'PROVOS', 'TAUD', 'KEU', 'TIK', 'REN', 'YANMA'],
            'Personel Pasukan Siap Opsnal' => ['PERS PASUKAN'],
            'PID' => ['PID'],
            'TOC' => ['TOC'],
            'STANDBY' => ['PIMPINAN', 'LOG', 'SDM', 'OPS', 'PROVOS', 'TAUD', 'KEU', 'TIK', 'REN', 'YANMA', 'PERS PASUKAN', 'PID', 'TOC'],
        ];
    }

    public function index(Request $request): View
    {
        $room = $this->resolveRoom($request, 'ops');
        $search = $request->string('q')->trim()->toString();
        $gunkuat = $request->string('gunkuat')->trim()->toString();
        $kelompok = $request->string('kelompok')->trim()->toString();
        $pangkat = $request->string('pangkat')->trim()->toString();

        $groupMap = $this->gunkuatGroupMap();
        $mappedGroups = $gunkuat !== '' ? ($groupMap[$gunkuat] ?? null) : null;

        $personnels = OpsNominatifPersonnel::query()
            ->where('room_id', $room->id)
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($sub) use ($search): void {
                    $sub->where('nama', 'like', "%{$search}%")
                        ->orWhere('nrp', 'like', "%{$search}%")
                        ->orWhere('jabatan_struktural', 'like', "%{$search}%")
                        ->orWhere('penugasan', 'like', "%{$search}%")
                        ->orWhere('kelompok_penugasan', 'like', "%{$search}%");
                });
            })
            ->when($mappedGroups !== null, fn ($q) => $q->whereIn('kelompok_penugasan', $mappedGroups))
            ->when($gunkuat === 'KURANG', function ($q) use ($groupMap): void {
                $q->whereNotIn('kelompok_penugasan', $groupMap['STANDBY']);
            })
            ->when($kelompok !== '', fn ($q) => $q->where('kelompok_penugasan', $kelompok))
            ->when($pangkat !== '', fn ($q) => $q->where('pangkat', $pangkat))
            ->orderBy('no_global')
            ->paginate(25)
            ->withQueryString();

        $kelompokCounts = OpsNominatifPersonnel::query()
            ->where('room_id', $room->id)
            ->selectRaw('kelompok_penugasan, COUNT(*) as total')
            ->groupBy('kelompok_penugasan')
            ->orderByRaw('MIN(no_global)')
            ->pluck('total', 'kelompok_penugasan');

        $kelompokList = $kelompokCounts->keys();

        $pangkatList = OpsNominatifPersonnel::query()
            ->where('room_id', $room->id)
            ->select('pangkat')
            ->distinct()
            ->orderByRaw('MIN(no_global)')
            ->groupBy('pangkat')
            ->pluck('pangkat');

        $recaps = OpsGunkuatRecap::query()
            ->where('room_id', $room->id)
            ->orderBy('sort_order')
            ->get();

        $topA = $recaps->firstWhere('kode', 'A');
        $topB = $recaps->firstWhere('kode', 'B');
        $topC = $recaps->firstWhere('kode', 'C');

        return view('rooms.ops.nominatif.index', [
            'room' => $room,
            'personnels' => $personnels,
            'kelompokList' => $kelompokList,
            'kelompokCounts' => $kelompokCounts,
            'pangkatList' => $pangkatList,
            'recaps' => $recaps,
            'gunkuatMap' => $groupMap,
            'search' => $search,
            'selectedGunkuat' => $gunkuat,
            'selectedKelompok' => $kelompok,
            'selectedPangkat' => $pangkat,
            'summary' => [
                'total' => $topA?->jumlah ?? OpsNominatifPersonnel::query()->where('room_id', $room->id)->count(),
                'kurang' => $topB?->jumlah ?? 0,
                'standby' => $topC?->jumlah ?? 0,
                'anggota_pns' => sprintf('%d / %d', $topA?->anggota ?? 0, $topA?->pns ?? 0),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'ops');

        $validated = $request->validate([
            'kelompok_penugasan' => ['required', 'string', 'max:140'],
            'nama' => ['required', 'string', 'max:160'],
            'pangkat' => ['required', 'string', 'max:60'],
            'nrp' => ['required', 'string', 'max:40'],
            'jabatan_struktural' => ['nullable', 'string', 'max:220'],
            'penugasan' => ['nullable', 'string', 'max:220'],
            'keterangan' => ['nullable', 'string', 'max:180'],
        ]);

        $nextNo = ((int) OpsNominatifPersonnel::query()->where('room_id', $room->id)->max('no_global')) + 1;

        OpsNominatifPersonnel::query()->create([
            'room_id' => $room->id,
            'no_global' => $nextNo,
            'no_sub' => 1,
            'kelompok_penugasan' => strtoupper(trim($validated['kelompok_penugasan'])),
            'nama' => trim($validated['nama']),
            'pangkat' => strtoupper(trim($validated['pangkat'])),
            'nrp' => trim($validated['nrp']),
            'jabatan_struktural' => $validated['jabatan_struktural'] ?? null,
            'penugasan' => $validated['penugasan'] ?? null,
            'keterangan' => $validated['keterangan'] ?? null,
            'tanggal_nominatif' => now()->toDateString(),
        ]);

        return back()->with('status', 'Personel berhasil ditambahkan ke Nominatif Ops.');
    }

    public function destroy(Request $request, OpsNominatifPersonnel $nominatif): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'ops');
        $this->assertRoomOwnership($room, $nominatif);

        $nominatif->delete();

        return back()->with('status', "Data nominatif {$nominatif->nama} berhasil dihapus.");
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $room = $this->resolveRoom($request, 'ops');
        $gunkuat = $request->string('gunkuat')->trim()->toString();
        $kelompok = $request->string('kelompok')->trim()->toString();
        $pangkat = $request->string('pangkat')->trim()->toString();
        $search = $request->string('q')->trim()->toString();

        $groupMap = $this->gunkuatGroupMap();
        $mappedGroups = $gunkuat !== '' ? ($groupMap[$gunkuat] ?? null) : null;

        $rows = OpsNominatifPersonnel::query()
            ->where('room_id', $room->id)
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($sub) use ($search): void {
                    $sub->where('nama', 'like', "%{$search}%")
                        ->orWhere('nrp', 'like', "%{$search}%")
                        ->orWhere('jabatan_struktural', 'like', "%{$search}%")
                        ->orWhere('penugasan', 'like', "%{$search}%");
                });
            })
            ->when($mappedGroups !== null, fn ($q) => $q->whereIn('kelompok_penugasan', $mappedGroups))
            ->when($gunkuat === 'KURANG', fn ($q) => $q->whereNotIn('kelompok_penugasan', $groupMap['STANDBY']))
            ->when($kelompok !== '', fn ($q) => $q->where('kelompok_penugasan', $kelompok))
            ->when($pangkat !== '', fn ($q) => $q->where('pangkat', $pangkat))
            ->orderBy('no_global')
            ->get();

        return response()->streamDownload(function () use ($rows): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['No', 'No Sub', 'Kelompok Penugasan', 'Nama', 'Pangkat', 'NRP', 'Jabatan Struktural', 'Penugasan', 'Keterangan']);
            foreach ($rows as $r) {
                fputcsv($handle, [
                    $r->no_global,
                    $r->no_sub,
                    $r->kelompok_penugasan,
                    $r->nama,
                    $r->pangkat,
                    $r->nrp,
                    $r->jabatan_struktural ?? '',
                    $r->penugasan ?? '',
                    $r->keterangan ?? '',
                ]);
            }
            fclose($handle);
        }, 'nominatif-ops-'.now()->format('Ymd').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
