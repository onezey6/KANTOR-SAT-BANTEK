<?php

declare(strict_types=1);

namespace App\Http\Controllers\Rooms\Logistik;

use App\Http\Controllers\Concerns\ResolvesCurrentRoom;
use App\Http\Controllers\Controller;
use App\Models\LogFirearm;
use App\Models\LogFirearmPiketLog;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class FirearmPiketController extends Controller
{
    use ResolvesCurrentRoom;

    public function index(Request $request): View
    {
        $room = $this->resolveRoom($request, 'logistik');

        $availableFirearms = LogFirearm::query()
            ->where('room_id', $room->id)
            ->where('status', 'di_gudang')
            ->where('condition', 'baik')
            ->orderBy('serial_number')
            ->get();

        $activeLogs = LogFirearmPiketLog::query()
            ->with(['firearm', 'handler:id,name'])
            ->where('room_id', $room->id)
            ->whereNull('returned_at')
            ->latest('checked_out_at')
            ->get();

        $historyLogs = LogFirearmPiketLog::query()
            ->with(['firearm', 'handler:id,name'])
            ->where('room_id', $room->id)
            ->whereNotNull('returned_at')
            ->latest('returned_at')
            ->paginate(10);

        return view('rooms.logistik.piket', [
            'room' => $room,
            'availableFirearms' => $availableFirearms,
            'activeLogs' => $activeLogs,
            'historyLogs' => $historyLogs,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'logistik');

        $validated = $request->validate([
            'log_firearm_id' => ['required', 'integer', 'exists:log_firearms,id'],
            'borrower_name' => ['required', 'string', 'max:120'],
            'borrower_nrp' => ['required', 'string', 'max:40'],
            'borrower_rank' => ['required', 'string', 'max:60'],
            'duty_post' => ['required', 'string', 'max:120'],
            'ammo_out' => ['required', 'integer', 'min:0', 'max:500'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        /** @var User $user */
        $user = $request->user();

        DB::transaction(function () use ($room, $validated, $user): void {
            /** @var LogFirearm $firearm */
            $firearm = LogFirearm::query()
                ->lockForUpdate()
                ->findOrFail((int) $validated['log_firearm_id']);

            $this->assertRoomOwnership($room, $firearm);

            if ($firearm->status !== 'di_gudang') {
                throw ValidationException::withMessages([
                    'log_firearm_id' => 'Senpi ini tidak berada di gudang (sedang dipakai piket atau perawatan).',
                ]);
            }

            if ($firearm->condition !== 'baik') {
                throw ValidationException::withMessages([
                    'log_firearm_id' => 'Senpi dalam kondisi tidak laik pakai untuk piket.',
                ]);
            }

            $ammoOut = (int) $validated['ammo_out'];
            if ($ammoOut > $firearm->ammo_stock) {
                throw ValidationException::withMessages([
                    'ammo_out' => sprintf('Stok amunisi senpi ini hanya tersedia %d butir.', $firearm->ammo_stock),
                ]);
            }

            $piketLog = LogFirearmPiketLog::query()->create([
                'room_id' => $room->id,
                'log_firearm_id' => $firearm->id,
                'handled_by' => $user->id,
                'borrower_name' => $validated['borrower_name'],
                'borrower_nrp' => $validated['borrower_nrp'],
                'borrower_rank' => $validated['borrower_rank'],
                'duty_post' => $validated['duty_post'],
                'ammo_out' => $ammoOut,
                'checked_out_at' => now(),
                'notes' => $validated['notes'] ?? null,
            ]);

            $firearm->update([
                'status' => 'dipakai_piket',
                'ammo_stock' => $firearm->ammo_stock - $ammoOut,
            ]);

            AuditLogger::log(
                action: 'checkout_firearm',
                tableName: 'log_firearm_piket_logs',
                recordId: $piketLog->id,
                description: sprintf('Penyerahan senpi piket %s kepada %s (%s)', $firearm->serial_number, $piketLog->borrower_name, $piketLog->duty_post),
                roomId: $room->id,
            );
        });

        return redirect()
            ->route('rooms.logistik.piket.index')
            ->with('status', 'Senpi piket tercatat keluar dan status gudang diperbarui otomatis menjadi dipakai_piket.');
    }

    public function returnFirearm(Request $request, LogFirearmPiketLog $piketLog): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'logistik');
        $this->assertRoomOwnership($room, $piketLog);

        $validated = $request->validate([
            'ammo_returned' => ['required', 'integer', 'min:0', 'max:500'],
            'return_condition' => ['required', 'in:baik,rusak_ringan,rusak_berat'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($room, $piketLog, $validated): void {
            /** @var LogFirearmPiketLog $lockedLog */
            $lockedLog = LogFirearmPiketLog::query()->lockForUpdate()->findOrFail($piketLog->id);

            if ($lockedLog->returned_at !== null) {
                throw ValidationException::withMessages([
                    'ammo_returned' => 'Senpi pada log piket ini sudah dikembalikan sebelumnya.',
                ]);
            }

            /** @var LogFirearm $firearm */
            $firearm = LogFirearm::query()->lockForUpdate()->findOrFail($lockedLog->log_firearm_id);
            $this->assertRoomOwnership($room, $firearm);

            $ammoReturned = (int) $validated['ammo_returned'];

            $lockedLog->update([
                'ammo_returned' => $ammoReturned,
                'returned_at' => now(),
                'return_condition' => $validated['return_condition'],
                'notes' => $validated['notes'] ?? $lockedLog->notes,
            ]);

            $firearm->update([
                'status' => 'di_gudang',
                'condition' => $validated['return_condition'],
                'ammo_stock' => $firearm->ammo_stock + $ammoReturned,
            ]);

            AuditLogger::log(
                action: 'return_firearm',
                tableName: 'log_firearm_piket_logs',
                recordId: $lockedLog->id,
                description: sprintf('Pengembalian senpi piket %s ke gudang oleh %s', $firearm->serial_number, $lockedLog->borrower_name),
                roomId: $room->id,
            );
        });

        return redirect()
            ->route('rooms.logistik.piket.index')
            ->with('status', 'Senpi piket telah diterima kembali dan status berubah menjadi di_gudang.');
    }

    public function destroy(Request $request, LogFirearmPiketLog $piketLog): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'logistik');
        $this->assertRoomOwnership($room, $piketLog);

        abort_if($piketLog->returned_at === null, 422, 'Log senpi yang masih aktif dipakai piket harus dikembalikan terlebih dahulu.');

        $piketLog->delete();

        return redirect()
            ->route('rooms.logistik.piket.index')
            ->with('status', 'Riwayat log senpi piket berhasil dihapus.');
    }
}
