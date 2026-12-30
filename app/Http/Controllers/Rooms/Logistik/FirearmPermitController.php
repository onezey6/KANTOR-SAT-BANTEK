<?php

declare(strict_types=1);

namespace App\Http\Controllers\Rooms\Logistik;

use App\Http\Controllers\Concerns\ResolvesCurrentRoom;
use App\Http\Controllers\Controller;
use App\Models\LogFirearm;
use App\Models\LogFirearmPermit;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Logistik\InventoryService;
use App\Services\RoomStorageQuotaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FirearmPermitController extends Controller
{
    use ResolvesCurrentRoom;

    public function __construct(
        private InventoryService $inventory,
        private RoomStorageQuotaService $quota,
    ) {}

    public function index(Request $request): View
    {
        $room = $this->resolveRoom($request, 'logistik');

        $firearms = LogFirearm::query()
            ->where('room_id', $room->id)
            ->orderBy('serial_number')
            ->get();

        $permits = LogFirearmPermit::query()
            ->with(['firearm', 'uploader:id,name'])
            ->where('room_id', $room->id)
            ->orderBy('expired_date')
            ->paginate(12);

        return view('rooms.logistik.permits', [
            'room' => $room,
            'firearms' => $firearms,
            'permits' => $permits,
            'personnelSuggestions' => $this->inventory->personnelSuggestions($room->id),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'logistik');

        $validated = $request->validate([
            'log_firearm_id' => ['nullable', 'integer', 'exists:log_firearms,id'],
            'permit_type' => ['required', 'in:SIMSA,Pinjam Pakai,Sprin Senpi'],
            'permit_number' => ['required', 'string', 'max:100'],
            'holder_name' => ['required', 'string', 'max:120'],
            'holder_nrp' => ['required', 'string', 'max:40'],
            'holder_rank' => ['required', 'string', 'max:60'],
            'issued_date' => ['required', 'date'],
            'expired_date' => ['required', 'date', 'after_or_equal:issued_date'],
            'scan_file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        if (! empty($validated['log_firearm_id'])) {
            $firearm = LogFirearm::query()->findOrFail((int) $validated['log_firearm_id']);
            $this->assertRoomOwnership($room, $firearm);
        }

        $scanFile = $request->file('scan_file');
        $this->quota->ensureCanStore($room, (int) $scanFile->getSize(), 'scan_file');
        $scanPath = $scanFile->store('rooms/logistik/permits', 'local');
        $this->quota->forget($room);

        /** @var User $user */
        $user = $request->user();

        LogFirearmPermit::query()->create([
            'room_id' => $room->id,
            'log_firearm_id' => $validated['log_firearm_id'] ?? null,
            'uploaded_by' => $user->id,
            'permit_type' => $validated['permit_type'],
            'permit_number' => $validated['permit_number'],
            'holder_name' => $validated['holder_name'],
            'holder_nrp' => $validated['holder_nrp'],
            'holder_rank' => $validated['holder_rank'],
            'issued_date' => $validated['issued_date'],
            'expired_date' => $validated['expired_date'],
            'scan_path' => $scanPath,
            'notes' => $validated['notes'] ?? null,
        ]);

        return redirect()
            ->route('rooms.logistik.permits.index')
            ->with('status', 'Surat izin bawa senpi (SIMSA / Pinjam Pakai) berhasil disimpan ke private storage.');
    }

    public function download(Request $request, LogFirearmPermit $permit): StreamedResponse
    {
        $room = $this->resolveRoom($request, 'logistik');
        $this->assertRoomOwnership($room, $permit);

        abort_if(
            $permit->scan_path === null || ! Storage::disk('local')->exists($permit->scan_path),
            404,
            'Berkas scan izin senpi tidak ditemukan.'
        );

        AuditLogger::log(
            action: 'download',
            tableName: 'log_firearm_permits',
            recordId: $permit->id,
            description: sprintf('Mengunduh berkas %s nomor %s a.n. %s', $permit->permit_type, $permit->permit_number, $permit->holder_name),
            roomId: $room->id,
        );

        return Storage::disk('local')->download($permit->scan_path);
    }

    public function destroy(Request $request, LogFirearmPermit $permit): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'logistik');
        $this->assertRoomOwnership($room, $permit);

        if ($permit->scan_path !== null && Storage::disk('local')->exists($permit->scan_path)) {
            Storage::disk('local')->delete($permit->scan_path);
        }

        AuditLogger::log(
            action: 'delete',
            tableName: 'log_firearm_permits',
            recordId: $permit->id,
            description: sprintf('Menghapus arsip %s nomor %s a.n. %s', $permit->permit_type, $permit->permit_number, $permit->holder_name),
            roomId: $room->id,
        );

        $permit->delete();
        $this->quota->forget($room);

        return redirect()
            ->route('rooms.logistik.permits.index')
            ->with('status', 'Data izin senpi beserta scan berkas berhasil dihapus.');
    }
}
