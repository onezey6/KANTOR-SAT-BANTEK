<?php

declare(strict_types=1);

namespace App\Http\Controllers\Rooms\Logistik;

use App\Enums\Logistik\ItemCondition;
use App\Enums\Logistik\ItemStatus;
use App\Http\Controllers\Concerns\ResolvesCurrentRoom;
use App\Http\Controllers\Controller;
use App\Models\LogFirearm;
use App\Models\LogFirearmStockCheck;
use App\Models\Logistik\LogCategory;
use App\Models\Logistik\LogItem;
use App\Models\Logistik\LogStockMovement;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Logistik\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StockOpnameController extends Controller
{
    use ResolvesCurrentRoom;

    public function __construct(private InventoryService $inventory) {}

    public function index(Request $request): View
    {
        $room = $this->resolveRoom($request, 'logistik');

        $weaponCategoryId = LogCategory::query()
            ->where('room_id', $room->id)
            ->where('code', 'SENJATA')
            ->value('id');

        $weapons = LogItem::query()
            ->with(['category', 'location'])
            ->where('room_id', $room->id)
            ->when($weaponCategoryId !== null, fn ($q) => $q->where('category_id', $weaponCategoryId))
            ->where('status', '!=', ItemStatus::Dihapuskan->value)
            ->orderBy('model')
            ->orderBy('serial_number')
            ->orderBy('code')
            ->get();

        $weaponPayloads = $weapons->map(function (LogItem $item): array {
            $isExpectedOut = $item->status === ItemStatus::Dipinjam
                || ($item->deployment_status !== null && $item->deployment_status !== '' && $item->deployment_status !== 'GUDANG');

            return [
                'id' => $item->id,
                'code' => $item->code,
                'barcode' => $item->barcode ?: $item->code,
                'serial_number' => $item->serial_number ?: $item->code,
                'name' => $item->name,
                'model' => $item->model ?: '-',
                'weapon_group' => $item->weapon_group ?: '-',
                'deployment_status' => $item->deployment_status ?: 'GUDANG',
                'holder_label' => $item->holderLabel() ?: '-',
                'status' => $item->status->value,
                'condition' => $item->condition->value,
                'expected_in_vault' => ! $isExpectedOut,
            ];
        })->values();

        $recentChecks = LogFirearmStockCheck::query()
            ->with('inspector:id,name')
            ->where('room_id', $room->id)
            ->orderByDesc('check_date')
            ->latest()
            ->limit(8)
            ->get();

        $totalAmmo = (int) LogFirearm::query()->where('room_id', $room->id)->sum('ammo_stock');

        return view('rooms.logistik.opname.index', [
            'room' => $room,
            'weapons' => $weapons,
            'weaponPayloads' => $weaponPayloads,
            'recentChecks' => $recentChecks,
            'totalAmmo' => $totalAmmo,
            'ammoByCaliber' => $this->inventory->ammoSummaryByCaliber($room->id),
        ]);
    }

    public function commit(Request $request): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'logistik');

        $validated = $request->validate([
            'scanned_ids' => ['nullable', 'array'],
            'scanned_ids.*' => ['integer'],
            'ammo_physical_count' => ['required', 'integer', 'min:0', 'max:1000000'],
            'lock_seal_ok' => ['nullable', 'boolean'],
            'cctv_alarm_ok' => ['nullable', 'boolean'],
            'humidity_ok' => ['nullable', 'boolean'],
            'findings' => ['nullable', 'string', 'max:1500'],
        ]);

        $weaponCategoryId = LogCategory::query()
            ->where('room_id', $room->id)
            ->where('code', 'SENJATA')
            ->value('id');

        $weapons = LogItem::query()
            ->where('room_id', $room->id)
            ->when($weaponCategoryId !== null, fn ($q) => $q->where('category_id', $weaponCategoryId))
            ->where('status', '!=', ItemStatus::Dihapuskan->value)
            ->get();

        $scannedSet = array_flip(array_map('intval', $validated['scanned_ids'] ?? []));

        $inVaultCount = 0;
        $onDutyCount = 0;
        $damagedCount = 0;
        $missingSerials = [];
        $anomalySerials = [];

        foreach ($weapons as $weapon) {
            $isDamaged = in_array($weapon->condition, [
                ItemCondition::RusakRingan,
                ItemCondition::RusakBerat,
                ItemCondition::Hilang,
            ], true) || $weapon->status === ItemStatus::Diservis;

            if ($isDamaged) {
                $damagedCount++;
            }

            $isExpectedOut = $weapon->status === ItemStatus::Dipinjam
                || ($weapon->deployment_status !== null && $weapon->deployment_status !== '' && $weapon->deployment_status !== 'GUDANG');

            if ($isExpectedOut) {
                $onDutyCount++;
            }

            $wasScanned = isset($scannedSet[$weapon->id]);
            $label = $weapon->serial_number ?: ($weapon->barcode ?: $weapon->code);

            if ($wasScanned) {
                $inVaultCount++;
                if ($isExpectedOut) {
                    $anomalySerials[] = $label;
                }
            } elseif (! $isExpectedOut) {
                $missingSerials[] = $label;
            }
        }

        $notesParts = [];
        if (trim((string) ($validated['findings'] ?? '')) !== '') {
            $notesParts[] = trim((string) $validated['findings']);
        }
        $notesParts[] = sprintf(
            'Stock Opname Scanner: %d ter-scan di rak, %d tercatat piket/pemegang, %d selisih belum ter-scan.',
            $inVaultCount,
            $onDutyCount,
            count($missingSerials)
        );
        if ($missingSerials !== []) {
            $preview = implode(', ', array_slice($missingSerials, 0, 15));
            $suffix = count($missingSerials) > 15 ? ' (+'.(count($missingSerials) - 15).' lainnya)' : '';
            $notesParts[] = 'Belum ter-scan di rak: '.$preview.$suffix;
        }
        if ($anomalySerials !== []) {
            $notesParts[] = 'Anomali (tercatat keluar tapi ada di rak): '.implode(', ', array_slice($anomalySerials, 0, 10));
        }

        /** @var User $user */
        $user = $request->user();

        $totalRegistered = LogFirearm::query()->where('room_id', $room->id)->count();
        if ($totalRegistered === 0) {
            $totalRegistered = $weapons->count();
        }

        $check = LogFirearmStockCheck::query()->create([
            'room_id' => $room->id,
            'checked_by' => $user->id,
            'check_date' => now('Asia/Jakarta')->toDateString(),
            'total_registered' => $totalRegistered,
            'in_vault_count' => $inVaultCount,
            'on_duty_count' => $onDutyCount,
            'damaged_count' => $damagedCount,
            'ammo_physical_count' => (int) $validated['ammo_physical_count'],
            'lock_seal_ok' => $request->boolean('lock_seal_ok'),
            'cctv_alarm_ok' => $request->boolean('cctv_alarm_ok'),
            'humidity_ok' => $request->boolean('humidity_ok'),
            'findings' => implode(' | ', $notesParts),
        ]);

        // Log concise stock-opname summary movement for traceability if needed
        if ($weapons->isNotEmpty()) {
            $firstWeapon = $weapons->first();
            if ($firstWeapon !== null) {
                LogStockMovement::query();
            }
        }

        AuditLogger::log(
            action: 'stock_opname',
            tableName: 'log_firearm_stock_checks',
            recordId: $check->id,
            description: sprintf(
                'Stock Opname Cepat Gudang Senpi: %d cocok di rak, %d di luar/piket, %d selisih',
                $inVaultCount,
                $onDutyCount,
                count($missingSerials)
            ),
            roomId: $room->id,
        );

        return redirect()
            ->route('rooms.logistik.opname.index')
            ->with('status', sprintf(
                'Hasil Stock Opname tersimpan! Ter-scan di rak: %d senpi, di pemegang/piket: %d senpi, belum ter-scan: %d senpi.',
                $inVaultCount,
                $onDutyCount,
                count($missingSerials)
            ));
    }
}
