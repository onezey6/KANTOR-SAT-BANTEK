<?php

declare(strict_types=1);

namespace App\Http\Controllers\Rooms\Sdm;

use App\Http\Controllers\Concerns\ResolvesCurrentRoom;
use App\Http\Controllers\Controller;
use App\Models\Sdm\SdmPersonnel;
use App\Services\SdmModuleAccountSyncService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SdmModuleController extends Controller
{
    use ResolvesCurrentRoom;

    public function show(Request $request, string $module): View
    {
        $room = $this->resolveRoom($request, 'sdm');

        if ($module === 'personel-ukp') {
            $search = $request->string('q')->trim()->toString();
            $rank = $request->string('rank')->trim()->toString();

            $personnels = SdmPersonnel::query()
                ->where('room_id', $room->id)
                ->when($search !== '', function ($query) use ($search): void {
                    $query->where(function ($sub) use ($search): void {
                        $sub->where('name', 'like', "%{$search}%")
                            ->orWhere('nrp', 'like', "%{$search}%")
                            ->orWhere('position', 'like', "%{$search}%")
                            ->orWhere('rank', 'like', "%{$search}%");
                    });
                })
                ->when($rank !== '', fn ($q) => $q->where('rank', $rank))
                ->orderBy('sort_order')
                ->orderBy('id')
                ->paginate(25)
                ->withQueryString();

            $rankCounts = SdmPersonnel::query()
                ->where('room_id', $room->id)
                ->selectRaw('`rank`, COUNT(*) as total')
                ->groupBy('rank')
                ->pluck('total', 'rank');

            $totalPersonnel = (int) $rankCounts->sum();
            $pamenPamaCount = (int) collect(['KOMBES POL', 'AKBP', 'KOMPOL', 'AKP', 'IPTU', 'IPDA'])
                ->sum(fn ($r) => $rankCounts->get($r, 0));
            $bintaraCount = (int) collect(['AIPTU', 'AIPDA', 'BRIPKA', 'BRIGPOL', 'BRIPTU', 'BRIPDA'])
                ->sum(fn ($r) => $rankCounts->get($r, 0));
            $tamtamaAsnCount = max(0, $totalPersonnel - $pamenPamaCount - $bintaraCount);

            $ranks = SdmPersonnel::query()
                ->where('room_id', $room->id)
                ->select('rank')
                ->distinct()
                ->orderByRaw('MIN(sort_order)')
                ->groupBy('rank')
                ->pluck('rank');

            return view('rooms.sdm.personnel', [
                'room' => $room,
                'personnels' => $personnels,
                'ranks' => $ranks,
                'search' => $search,
                'selectedRank' => $rank,
                'summary' => [
                    'total' => $totalPersonnel,
                    'perwira' => $pamenPamaCount,
                    'bintara' => $bintaraCount,
                    'tamtama_asn' => $tamtamaAsnCount,
                ],
            ]);
        }

        return view('rooms.placeholder-module', [
            'room' => $room,
            'moduleKey' => $module,
            'moduleTitle' => 'Dikbangspes & Kesejahteraan',
        ]);
    }

    public function storePersonnel(Request $request): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'sdm');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'rank' => ['required', 'string', 'max:60'],
            'nrp' => ['required', 'string', 'max:40', Rule::unique('sdm_personnel', 'nrp')->where('room_id', $room->id)],
            'position' => ['required', 'string', 'max:500'],
            'tmt_jabatan' => ['nullable', 'date'],
        ]);

        $nextOrder = ((int) SdmPersonnel::query()->where('room_id', $room->id)->max('sort_order')) + 1;
        $pos = trim($validated['position']);

        $personnel = SdmPersonnel::query()->create([
            'room_id' => $room->id,
            'sort_order' => $nextOrder,
            'name' => trim($validated['name']),
            'rank' => strtoupper(trim($validated['rank'])),
            'nrp' => trim($validated['nrp']),
            'position' => $pos,
            'base_position' => $pos,
            'tmt_jabatan' => $validated['tmt_jabatan'] ?? now('Asia/Jakarta')->toDateString(),
        ]);

        app(SdmModuleAccountSyncService::class)->syncPersonnel($personnel);

        return back()->with('status', 'Data personel berhasil ditambahkan ke Ruang SDM dan akun login modul otomatis dibuat.');
    }

    public function destroyPersonnel(Request $request, SdmPersonnel $personnel): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'sdm');
        $this->assertRoomOwnership($room, $personnel);

        app(SdmModuleAccountSyncService::class)->deactivateForPersonnel($personnel);

        $personnel->delete();

        return back()->with('status', "Data personel {$personnel->name} berhasil dihapus dan akun modul terkait dinonaktifkan.");
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $room = $this->resolveRoom($request, 'sdm');
        $rows = SdmPersonnel::query()
            ->where('room_id', $room->id)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return response()->streamDownload(function () use ($rows): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['No', 'Nama', 'Pangkat', 'NIP/NRP', 'Jabatan', 'TMT Jabatan', 'Lama Jabatan (Live)']);
            foreach ($rows as $idx => $p) {
                fputcsv($handle, [
                    $idx + 1,
                    $p->name,
                    $p->rank,
                    $p->nrp,
                    $p->cleanPosition(),
                    $p->tmt_jabatan?->format('Y-m-d') ?? '-',
                    $p->liveTenureLabel() ?? '-',
                ]);
            }
            fclose($handle);
        }, 'data-personel-sdm-'.now()->format('Ymd').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
