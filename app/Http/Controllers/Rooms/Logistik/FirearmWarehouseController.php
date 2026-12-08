<?php

declare(strict_types=1);

namespace App\Http\Controllers\Rooms\Logistik;

use App\Http\Controllers\Concerns\ResolvesCurrentRoom;
use App\Http\Controllers\Controller;
use App\Models\LogFirearm;
use App\Models\LogFirearmStockCheck;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Logistik\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FirearmWarehouseController extends Controller
{
    use ResolvesCurrentRoom;

    public function __construct(private InventoryService $inventory) {}

    public function index(Request $request): View
    {
        $room = $this->resolveRoom($request, 'logistik');
        $search = $request->string('q')->trim()->toString();
        $firearmType = $request->string('firearm_type')->trim()->toString();
        $statusFilter = $request->string('status')->trim()->toString();

        $allFirearms = LogFirearm::query()
            ->where('room_id', $room->id)
            ->get(['status', 'condition', 'ammo_stock']);

        $firearms = LogFirearm::query()
            ->where('room_id', $room->id)
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('serial_number', 'like', "%{$search}%")
                        ->orWhere('firearm_type', 'like', "%{$search}%")
                        ->orWhere('rack_location', 'like', "%{$search}%")
                        ->orWhere('notes', 'like', "%{$search}%");
                });
            })
            ->when($firearmType !== '', fn ($q) => $q->where('firearm_type', $firearmType))
            ->when($statusFilter !== '', fn ($q) => $q->where('status', $statusFilter))
            ->orderBy('firearm_type')
            ->orderBy('serial_number')
            ->paginate(25)
            ->withQueryString();

        $firearmTypes = LogFirearm::query()
            ->where('room_id', $room->id)
            ->selectRaw('firearm_type, count(*) as total')
            ->groupBy('firearm_type')
            ->orderBy('firearm_type')
            ->pluck('total', 'firearm_type');

        $stockChecks = LogFirearmStockCheck::query()
            ->with('inspector:id,name')
            ->where('room_id', $room->id)
            ->orderByDesc('check_date')
            ->latest()
            ->paginate(8);

        $summary = [
            'total' => $allFirearms->count(),
            'di_gudang' => $allFirearms->where('status', 'di_gudang')->count(),
            'dipakai_piket' => $allFirearms->where('status', 'dipakai_piket')->count(),
            'damaged' => $allFirearms->where('condition', '!=', 'baik')->count(),
            'total_ammo' => (int) $allFirearms->sum('ammo_stock'),
        ];

        return view('rooms.logistik.warehouse', [
            'room' => $room,
            'firearms' => $firearms,
            'firearmTypes' => $firearmTypes,
            'stockChecks' => $stockChecks,
            'summary' => $summary,
            'ammoByCaliber' => $this->inventory->ammoSummaryByCaliber($room->id),
            'search' => $search,
            'selectedType' => $firearmType,
            'selectedStatus' => $statusFilter,
        ]);
    }

    public function storeFirearm(Request $request): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'logistik');

        $validated = $request->validate([
            'serial_number' => ['required', 'string', 'max:80', 'unique:log_firearms,serial_number'],
            'firearm_type' => ['required', 'string', 'max:120'],
            'caliber' => ['required', 'string', 'max:40'],
            'condition' => ['required', 'in:baik,rusak_ringan,rusak_berat'],
            'status' => ['required', 'in:di_gudang,dipakai_piket,perawatan'],
            'ammo_stock' => ['required', 'integer', 'min:0', 'max:10000'],
            'rack_location' => ['nullable', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $firearm = LogFirearm::query()->create([
            'room_id' => $room->id,
            ...$validated,
        ]);

        $this->inventory->syncFirearmToWeaponItem(
            firearm: $firearm,
            actorId: $request->user()?->id,
            deploymentStatus: $firearm->status === 'di_gudang' ? 'GUDANG' : null,
            note: 'Penambahan master senpi gudang',
            clearHolder: $firearm->status === 'di_gudang',
        );

        return redirect()
            ->route('rooms.logistik.warehouse.index')
            ->with('status', 'Master inventaris senpi baru berhasil ditambahkan ke gudang.');
    }

    public function updateFirearm(Request $request, LogFirearm $firearm): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'logistik');
        $this->assertRoomOwnership($room, $firearm);

        $validated = $request->validate([
            'serial_number' => ['required', 'string', 'max:80', Rule::unique('log_firearms', 'serial_number')->ignore($firearm->id)],
            'firearm_type' => ['required', 'string', 'max:120'],
            'caliber' => ['required', 'string', 'max:40'],
            'condition' => ['required', 'in:baik,rusak_ringan,rusak_berat'],
            'ammo_stock' => ['required', 'integer', 'min:0', 'max:10000'],
            'rack_location' => ['nullable', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $firearm->update($validated);

        $this->inventory->syncFirearmToWeaponItem(
            firearm: $firearm->fresh() ?? $firearm,
            actorId: $request->user()?->id,
            deploymentStatus: $firearm->status === 'di_gudang' ? 'GUDANG' : null,
            note: 'Pembaruan data master senpi gudang',
            clearHolder: $firearm->status === 'di_gudang',
        );

        return redirect()
            ->route('rooms.logistik.warehouse.index')
            ->with('status', 'Data inventaris senpi berhasil diperbarui.');
    }

    public function destroyFirearm(Request $request, LogFirearm $firearm): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'logistik');
        $this->assertRoomOwnership($room, $firearm);

        abort_if($firearm->status === 'dipakai_piket', 422, 'Senpi yang sedang dipakai piket tidak dapat dihapus dari master gudang.');

        AuditLogger::log(
            action: 'delete',
            tableName: 'log_firearms',
            recordId: $firearm->id,
            description: sprintf('Mengarsipkan master senpi %s (%s) ke Recycle Bin', $firearm->serial_number, $firearm->firearm_type),
            roomId: $room->id,
        );

        $firearm->delete();

        return redirect()
            ->route('rooms.logistik.warehouse.index')
            ->with('status', 'Master senpi berhasil diarsipkan ke Sampah (Recycle Bin).');
    }

    public function storeStockCheck(Request $request): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'logistik');

        $validated = $request->validate([
            'check_date' => ['required', 'date'],
            'in_vault_count' => ['required', 'integer', 'min:0'],
            'on_duty_count' => ['required', 'integer', 'min:0'],
            'damaged_count' => ['required', 'integer', 'min:0'],
            'ammo_physical_count' => ['required', 'integer', 'min:0'],
            'lock_seal_ok' => ['nullable', 'boolean'],
            'cctv_alarm_ok' => ['nullable', 'boolean'],
            'humidity_ok' => ['nullable', 'boolean'],
            'findings' => ['nullable', 'string', 'max:1500'],
        ]);

        /** @var User $user */
        $user = $request->user();

        $totalRegistered = LogFirearm::query()->where('room_id', $room->id)->count();

        LogFirearmStockCheck::query()->create([
            'room_id' => $room->id,
            'checked_by' => $user->id,
            'check_date' => $validated['check_date'],
            'total_registered' => $totalRegistered,
            'in_vault_count' => (int) $validated['in_vault_count'],
            'on_duty_count' => (int) $validated['on_duty_count'],
            'damaged_count' => (int) $validated['damaged_count'],
            'ammo_physical_count' => (int) $validated['ammo_physical_count'],
            'lock_seal_ok' => $request->boolean('lock_seal_ok'),
            'cctv_alarm_ok' => $request->boolean('cctv_alarm_ok'),
            'humidity_ok' => $request->boolean('humidity_ok'),
            'findings' => $validated['findings'] ?? null,
        ]);

        return redirect()
            ->route('rooms.logistik.warehouse.index')
            ->with('status', 'Checklist pemeriksaan fisik gudang senpi berhasil disimpan.');
    }

    public function destroyStockCheck(Request $request, LogFirearmStockCheck $stockCheck): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'logistik');
        $this->assertRoomOwnership($room, $stockCheck);

        $stockCheck->delete();

        return redirect()
            ->route('rooms.logistik.warehouse.index')
            ->with('status', 'Log pengecekan gudang berhasil dihapus.');
    }
}
