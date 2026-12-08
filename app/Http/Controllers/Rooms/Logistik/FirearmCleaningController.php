<?php

declare(strict_types=1);

namespace App\Http\Controllers\Rooms\Logistik;

use App\Http\Controllers\Concerns\ResolvesCurrentRoom;
use App\Http\Controllers\Controller;
use App\Models\LogFirearm;
use App\Models\LogFirearmCleaning;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Logistik\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class FirearmCleaningController extends Controller
{
    use ResolvesCurrentRoom;

    public function __construct(private InventoryService $inventory) {}

    public function index(Request $request): View
    {
        $room = $this->resolveRoom($request, 'logistik');

        $firearms = LogFirearm::query()
            ->where('room_id', $room->id)
            ->orderBy('serial_number')
            ->get();

        $cleanings = LogFirearmCleaning::query()
            ->with(['firearm', 'operator:id,name'])
            ->where('room_id', $room->id)
            ->orderByDesc('cleaned_at')
            ->paginate(12);

        return view('rooms.logistik.cleanings', [
            'room' => $room,
            'firearms' => $firearms,
            'cleanings' => $cleanings,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'logistik');

        $validated = $request->validate([
            'log_firearm_id' => ['required', 'integer', 'exists:log_firearms,id'],
            'cleaned_at' => ['required', 'date'],
            'technician_name' => ['required', 'string', 'max:120'],
            'maintenance_type' => ['required', 'string', 'max:100'],
            'condition_after' => ['required', 'in:baik,rusak_ringan,rusak_berat'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        /** @var User $user */
        $user = $request->user();

        DB::transaction(function () use ($room, $validated, $user): void {
            /** @var LogFirearm $firearm */
            $firearm = LogFirearm::query()->lockForUpdate()->findOrFail((int) $validated['log_firearm_id']);
            $this->assertRoomOwnership($room, $firearm);

            $cleanedTimestamp = Carbon::parse($validated['cleaned_at']);

            LogFirearmCleaning::query()->create([
                'room_id' => $room->id,
                'log_firearm_id' => $firearm->id,
                'cleaned_by_user_id' => $user->id,
                'cleaned_at' => $cleanedTimestamp,
                'technician_name' => $validated['technician_name'],
                'maintenance_type' => $validated['maintenance_type'],
                'condition_after' => $validated['condition_after'],
                'notes' => $validated['notes'] ?? null,
            ]);

            $latestTimestamp = $firearm->last_cleaned_at === null || $cleanedTimestamp->gte($firearm->last_cleaned_at)
                ? $cleanedTimestamp
                : $firearm->last_cleaned_at;

            $firearm->update([
                'last_cleaned_at' => $latestTimestamp,
                'condition' => $validated['condition_after'],
            ]);

            $this->inventory->syncFirearmToWeaponItem(
                firearm: $firearm->fresh() ?? $firearm,
                actorId: $user->id,
                note: sprintf('Update kondisi pasca Harwat (%s)', $validated['maintenance_type']),
            );
        });

        return redirect()
            ->route('rooms.logistik.cleanings.index')
            ->with('status', 'Log pembersihan senpi tercatat dan atribut last_cleaned_at diperbarui otomatis.');
    }

    public function destroy(Request $request, LogFirearmCleaning $cleaning): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'logistik');
        $this->assertRoomOwnership($room, $cleaning);

        AuditLogger::log(
            action: 'delete',
            tableName: 'log_firearm_cleanings',
            recordId: $cleaning->id,
            description: sprintf('Menghapus catatan Harwat senpi (%s)', $cleaning->maintenance_type),
            roomId: $room->id,
        );

        $cleaning->delete();

        return redirect()
            ->route('rooms.logistik.cleanings.index')
            ->with('status', 'Catatan pembersihan senpi berhasil dihapus.');
    }
}
