<?php

declare(strict_types=1);

namespace App\Services\Logistik;

use App\Enums\Logistik\ItemCondition;
use App\Enums\Logistik\ItemStatus;
use App\Models\LogFirearm;
use App\Models\Logistik\LogCategory;
use App\Models\Logistik\LogItem;
use App\Models\Logistik\LogItemCustodyLog;
use App\Models\Logistik\LogStockMovement;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class InventoryService
{
    /**
     * @return array{total: int, available: int, loaned: int, attention: int, low_stock: int}
     */
    public function summary(int $roomId): array
    {
        $base = LogItem::query()->where('room_id', $roomId);

        $total = (clone $base)->count();
        $available = (clone $base)->where('status', ItemStatus::Tersedia->value)->count();
        $loaned = (clone $base)->where('status', ItemStatus::Dipinjam->value)->count();
        $attention = (clone $base)
            ->where(function ($query): void {
                $query->whereIn('condition', [
                    ItemCondition::RusakRingan->value,
                    ItemCondition::RusakBerat->value,
                    ItemCondition::Hilang->value,
                ])->orWhere('status', ItemStatus::Diservis->value);
            })
            ->count();

        $lowStock = $this->lowStockItems($roomId)->count();

        return [
            'total' => $total,
            'available' => $available,
            'loaned' => $loaned,
            'attention' => $attention,
            'low_stock' => $lowStock,
        ];
    }

    /**
     * @return Collection<int, LogItem>
     */
    public function lowStockItems(int $roomId): Collection
    {
        return LogItem::query()
            ->with(['category', 'location'])
            ->where('room_id', $roomId)
            ->whereHas('category', fn ($q) => $q->where('is_serialized', false))
            ->whereColumn('quantity', '<=', 'min_quantity')
            ->where('status', '!=', ItemStatus::Dihapuskan->value)
            ->orderBy('quantity')
            ->get();
    }

    /**
     * Apply shared search, category, weapon type, activity/deployment, and status filters.
     *
     * @param  Builder<LogItem>  $query
     * @return Builder<LogItem>
     */
    public function applyItemFilters(Builder $query, Request $request): Builder
    {
        $search = $request->string('q')->trim()->toString();
        $categoryId = $request->integer('category_id');
        $status = $request->string('status')->trim()->toString();
        $weaponType = $request->string('weapon_type')->trim()->toString();
        $weaponGroup = $request->string('weapon_group')->trim()->toString();
        $deploymentStatus = $request->string('deployment_status')->trim()->toString();
        $attentionOnly = $request->boolean('attention');

        return $query
            ->when($search !== '', function (Builder $q) use ($search): void {
                $q->where(function (Builder $sub) use ($search): void {
                    $sub->where('code', 'like', "%{$search}%")
                        ->orWhere('barcode', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('model', 'like', "%{$search}%")
                        ->orWhere('weapon_group', 'like', "%{$search}%")
                        ->orWhere('serial_number', 'like', "%{$search}%")
                        ->orWhere('holder_name', 'like', "%{$search}%")
                        ->orWhere('holder_rank', 'like', "%{$search}%")
                        ->orWhere('holder_nrp', 'like', "%{$search}%")
                        ->orWhere('holder_unit', 'like', "%{$search}%")
                        ->orWhere('deployment_status', 'like', "%{$search}%");
                });
            })
            ->when($categoryId > 0, fn (Builder $q) => $q->where('category_id', $categoryId))
            ->when($status !== '', fn (Builder $q) => $q->where('status', $status))
            ->when($weaponType !== '', fn (Builder $q) => $q->where('model', $weaponType))
            ->when($weaponGroup !== '', fn (Builder $q) => $q->where('weapon_group', $weaponGroup))
            ->when($deploymentStatus !== '', fn (Builder $q) => $q->where('deployment_status', $deploymentStatus))
            ->when($attentionOnly, function (Builder $q): void {
                $q->where(function (Builder $sub): void {
                    $sub->whereIn('condition', [
                        ItemCondition::RusakRingan->value,
                        ItemCondition::RusakBerat->value,
                        ItemCondition::Hilang->value,
                    ])->orWhere('status', ItemStatus::Diservis->value);
                });
            });
    }

    /**
     * Build filter dropdown options and selected state for inventory/label views.
     *
     * @return array<string, mixed>
     */
    public function itemFilterContext(int $roomId, Request $request): array
    {
        $weaponTypes = LogItem::query()
            ->where('room_id', $roomId)
            ->whereNotNull('model')
            ->where('model', '!=', '')
            ->selectRaw('model, count(*) as total')
            ->groupBy('model')
            ->orderBy('model')
            ->pluck('total', 'model');

        $weaponGroups = LogItem::query()
            ->where('room_id', $roomId)
            ->whereNotNull('weapon_group')
            ->where('weapon_group', '!=', '')
            ->selectRaw('weapon_group, count(*) as total')
            ->groupBy('weapon_group')
            ->orderBy('weapon_group')
            ->pluck('total', 'weapon_group');

        $deploymentStatuses = LogItem::query()
            ->where('room_id', $roomId)
            ->whereNotNull('deployment_status')
            ->where('deployment_status', '!=', '')
            ->selectRaw('deployment_status, count(*) as total')
            ->groupBy('deployment_status')
            ->orderBy('deployment_status')
            ->pluck('total', 'deployment_status');

        return [
            'categories' => LogCategory::query()->where('room_id', $roomId)->orderBy('name')->get(),
            'statuses' => ItemStatus::options(),
            'weaponTypes' => $weaponTypes,
            'weaponGroups' => $weaponGroups,
            'deploymentStatuses' => $deploymentStatuses,
            'search' => $request->string('q')->trim()->toString(),
            'selectedCategory' => $request->integer('category_id'),
            'selectedStatus' => $request->string('status')->trim()->toString(),
            'selectedWeaponType' => $request->string('weapon_type')->trim()->toString(),
            'selectedWeaponGroup' => $request->string('weapon_group')->trim()->toString(),
            'selectedDeploymentStatus' => $request->string('deployment_status')->trim()->toString(),
            'selectedAttention' => $request->boolean('attention'),
        ];
    }

    /**
     * Record holder or deployment transition history when a firearm/item changes hands.
     */
    public function recordCustodyChange(
        LogItem $item,
        ?int $actorId,
        ?string $prevHolder,
        ?string $prevDeployment,
        ?string $note = null
    ): void {
        $newHolder = $item->holderLabel();
        $newDeployment = $item->deployment_status;

        if ($prevHolder === $newHolder && $prevDeployment === $newDeployment) {
            return;
        }

        LogItemCustodyLog::query()->create([
            'room_id' => $item->room_id,
            'item_id' => $item->id,
            'changed_by' => $actorId,
            'previous_holder' => $prevHolder,
            'new_holder' => $newHolder,
            'previous_deployment' => $prevDeployment,
            'new_deployment' => $newDeployment,
            'note' => $note,
            'changed_at' => now(),
        ]);
    }

    /**
     * Synchronize all SENJATA inventory items in a room into log_firearms (Kendali Senpi).
     */
    public function syncAllWeaponsToFirearms(int $roomId): int
    {
        $weaponCategory = LogCategory::query()
            ->where('room_id', $roomId)
            ->where('code', 'SENJATA')
            ->first();

        if ($weaponCategory === null) {
            return 0;
        }

        $items = LogItem::query()
            ->where('room_id', $roomId)
            ->where('category_id', $weaponCategory->id)
            ->whereNotNull('serial_number')
            ->where('serial_number', '!=', '')
            ->get();

        $rows = [];
        $now = now();

        foreach ($items as $item) {
            $mapped = $this->mapItemToFirearmRow($item, $now);
            $rows[$mapped['serial_number']] = $mapped;
        }

        foreach (array_chunk(array_values($rows), 200) as $chunk) {
            LogFirearm::query()->upsert(
                $chunk,
                ['serial_number'],
                ['room_id', 'firearm_type', 'caliber', 'condition', 'status', 'rack_location', 'notes', 'updated_at']
            );
        }

        return count($rows);
    }

    /**
     * Synchronize one weapon LogItem into LogFirearm when applicable.
     */
    public function syncWeaponItemToFirearm(LogItem $item): void
    {
        $item->loadMissing('category');
        if ($item->category?->code !== 'SENJATA' || empty($item->serial_number)) {
            return;
        }

        $mapped = $this->mapItemToFirearmRow($item, now());

        LogFirearm::query()->updateOrCreate(
            ['serial_number' => $mapped['serial_number']],
            [
                'room_id' => $mapped['room_id'],
                'firearm_type' => $mapped['firearm_type'],
                'caliber' => $mapped['caliber'],
                'condition' => $mapped['condition'],
                'status' => $mapped['status'],
                'rack_location' => $mapped['rack_location'],
                'notes' => $mapped['notes'],
            ]
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function mapItemToFirearmRow(LogItem $item, Carbon $timestamp): array
    {
        $modelUpper = strtoupper((string) ($item->model ?: $item->name));
        $caliber = match (true) {
            str_contains($modelUpper, '338') => '.338',
            str_contains($modelUpper, '7.62') || str_contains($modelUpper, '7,62') => '7.62mm',
            str_contains($modelUpper, '9MM') => '9x19mm',
            str_contains($modelUpper, 'SAGL') => '40mm',
            default => '5.56mm',
        };

        $condition = match ($item->condition) {
            ItemCondition::RusakRingan => 'rusak_ringan',
            ItemCondition::RusakBerat, ItemCondition::Hilang => 'rusak_berat',
            default => 'baik',
        };

        $deployment = strtoupper((string) ($item->deployment_status ?? ''));
        $firearmStatus = match (true) {
            $item->condition === ItemCondition::RusakRingan
                || $item->condition === ItemCondition::RusakBerat
                || $item->condition === ItemCondition::Hilang
                || $item->status === ItemStatus::Diservis
                || $item->status === ItemStatus::Dihapuskan => 'perawatan',
            $deployment === 'GUDANG' || $item->status === ItemStatus::Tersedia => 'di_gudang',
            default => 'dipakai_piket',
        };

        return [
            'room_id' => $item->room_id,
            'serial_number' => trim((string) $item->serial_number),
            'firearm_type' => substr((string) ($item->model ?: $item->name), 0, 120),
            'caliber' => $caliber,
            'condition' => $condition,
            'status' => $firearmStatus,
            'ammo_stock' => 0,
            'rack_location' => substr($deployment !== '' ? $deployment : ($item->location?->code ?? 'GUDANG'), 0, 80),
            'notes' => $item->notes,
            'created_at' => $timestamp,
            'updated_at' => $timestamp,
        ];
    }

    /**
     * Build synchronized weapons recap dashboard data (types, deployment/keterangan, attention items).
     *
     * @return ?array{
     *     total: int,
     *     gudang: int,
     *     held: int,
     *     attention: int,
     *     held_personnel_count: int,
     *     by_type: list<array{model: string, weapon_group: string, total: int, gudang: int, held: int, attention: int}>,
     *     by_deployment: list<array{label: string, total: int, tone: string}>,
     *     attention_items: \Illuminate\Support\Collection<int, LogItem>
     * }
     */
    public function weaponDashboardData(int $roomId): ?array
    {
        $weaponCategoryId = LogCategory::query()
            ->where('room_id', $roomId)
            ->where('code', 'SENJATA')
            ->value('id');

        if ($weaponCategoryId === null) {
            return null;
        }

        $weapons = LogItem::query()
            ->where('room_id', $roomId)
            ->where('category_id', $weaponCategoryId)
            ->get();

        if ($weapons->isEmpty()) {
            return null;
        }

        $total = $weapons->count();
        $gudang = $weapons->filter(fn (LogItem $w): bool => $w->deployment_status === 'GUDANG')->count();
        $attentionItems = $weapons->filter(fn (LogItem $w): bool => in_array($w->condition, [
            ItemCondition::RusakRingan,
            ItemCondition::RusakBerat,
            ItemCondition::Hilang,
        ], true) || $w->status === ItemStatus::Diservis)->values();
        $attention = $attentionItems->count();
        $held = max(0, $total - $gudang - $attention);

        $heldPersonnelKeys = [];
        foreach ($weapons as $w) {
            if ($w->holder_name) {
                $nrp = trim((string) ($w->holder_nrp ?? ''));
                $key = $nrp !== '' ? 'NRP:'.$nrp : 'NAME:'.strtoupper(trim($w->holder_name));
                $heldPersonnelKeys[$key] = true;
            }
        }

        $byType = [];
        foreach ($weapons->groupBy(fn (LogItem $w): string => (string) ($w->model ?: $w->name)) as $modelName => $groupItems) {
            $typeGudang = $groupItems->filter(fn (LogItem $w): bool => $w->deployment_status === 'GUDANG')->count();
            $typeAttention = $groupItems->filter(fn (LogItem $w): bool => in_array($w->condition, [
                ItemCondition::RusakRingan,
                ItemCondition::RusakBerat,
                ItemCondition::Hilang,
            ], true) || $w->status === ItemStatus::Diservis)->count();
            $typeTotal = $groupItems->count();

            $byType[] = [
                'model' => (string) $modelName,
                'weapon_group' => (string) ($groupItems->first()?->weapon_group ?? '-'),
                'total' => $typeTotal,
                'gudang' => $typeGudang,
                'held' => max(0, $typeTotal - $typeGudang - $typeAttention),
                'attention' => $typeAttention,
            ];
        }

        usort($byType, static fn (array $a, array $b): int => $b['total'] <=> $a['total']);

        $byDeployment = [];
        foreach ($weapons->groupBy(fn (LogItem $w): string => (string) ($w->deployment_status ?: 'LAINNYA')) as $ket => $groupItems) {
            $ketStr = (string) $ket;
            $tone = match (true) {
                $ketStr === 'GUDANG' => 'emerald',
                $ketStr === 'ORGANIK' || $ketStr === 'DI ANGGOTA' => 'cyan',
                str_contains($ketStr, 'RUSAK') || str_contains($ketStr, 'KEMBUNG') || $ketStr === 'HILANG' => 'rose',
                default => 'amber',
            };

            $byDeployment[] = [
                'label' => $ketStr,
                'total' => $groupItems->count(),
                'tone' => $tone,
            ];
        }

        usort($byDeployment, static fn (array $a, array $b): int => $b['total'] <=> $a['total']);

        $rackDefs = [
            [
                'code' => 'RAK A',
                'tone' => 'yellow',
                'title' => 'Senpi Laras Panjang',
                'subtitle' => 'STEYR AUG A3 SF (Seri 323 & 3120)',
                'groups' => ['Senpi Laras Panjang'],
                'filter_group' => 'Senpi Laras Panjang',
            ],
            [
                'code' => 'RAK B',
                'tone' => 'cyan',
                'title' => 'Senpi Pendek (9mm)',
                'subtitle' => 'HS-9, Glock 17/17C, P226, P320, CZ 99',
                'groups' => ['Senpi Pendek'],
                'filter_group' => 'Senpi Pendek',
            ],
            [
                'code' => 'RAK C',
                'tone' => 'emerald',
                'title' => 'Sniper & MCX / MPX',
                'subtitle' => 'SSG 08, Barrett, SIG 716, MCX, MPX',
                'groups' => ['Senpi Sniper', 'Senpi MCX / MPX'],
                'filter_group' => 'Senpi Sniper',
            ],
            [
                'code' => 'RAK D',
                'tone' => 'amber',
                'title' => 'SMR, Serbu & SAGL',
                'subtitle' => 'Minimi MK3, AR-M5T, OOW, Arsenal, SAGL',
                'groups' => ['Senjata Mesin Ringan', 'Senpi Serbu', 'SAGL'],
                'filter_group' => 'Senjata Mesin Ringan',
            ],
        ];

        $racks = [];
        foreach ($rackDefs as $def) {
            $subset = $weapons->filter(fn (LogItem $w): bool => in_array((string) $w->weapon_group, $def['groups'], true));
            $rTotal = $subset->count();
            $rGudang = $subset->filter(fn (LogItem $w): bool => $w->deployment_status === 'GUDANG')->count();
            $rAttention = $subset->filter(fn (LogItem $w): bool => in_array($w->condition, [
                ItemCondition::RusakRingan,
                ItemCondition::RusakBerat,
                ItemCondition::Hilang,
            ], true) || $w->status === ItemStatus::Diservis)->count();

            $racks[] = [
                'code' => $def['code'],
                'tone' => $def['tone'],
                'title' => $def['title'],
                'subtitle' => $def['subtitle'],
                'filter_group' => $def['filter_group'],
                'total' => $rTotal,
                'gudang' => $rGudang,
                'held' => max(0, $rTotal - $rGudang - $rAttention),
                'attention' => $rAttention,
            ];
        }

        return [
            'total' => $total,
            'gudang' => $gudang,
            'held' => $held,
            'attention' => $attention,
            'held_personnel_count' => count($heldPersonnelKeys),
            'racks' => $racks,
            'by_type' => $byType,
            'by_deployment' => $byDeployment,
            'attention_items' => $attentionItems,
        ];
    }

    /**
     * Resolve the active 12-hour piket shift window (08:00-20:00 or 20:00-08:00 WIB).
     *
     * @return array{label: string, due_at: Carbon}
     */
    public function resolvePiketShiftWindow(?Carbon $at = null): array
    {
        $now = ($at ?? now('Asia/Jakarta'))->copy()->timezone('Asia/Jakarta');

        if ($now->hour >= 8 && $now->hour < 20) {
            return [
                'label' => 'Piket Pagi (08:00–20:00)',
                'due_at' => $now->copy()->setTime(20, 0, 0),
            ];
        }

        $dueAt = $now->hour >= 20
            ? $now->copy()->addDay()->setTime(8, 0, 0)
            : $now->copy()->setTime(8, 0, 0);

        return [
            'label' => 'Piket Malam (20:00–08:00)',
            'due_at' => $dueAt,
        ];
    }

    /**
     * Evaluate 15-minute and 15-30-minute overdue warning state after 12-hour piket ends.
     *
     * @return array{level: string, badge: string, detail: string, due_at: Carbon, due_iso: string, shift_label: string}
     */
    public function evaluateShiftAlert(LogStockMovement $movement, ?Carbon $now = null): array
    {
        $current = ($now ?? now('Asia/Jakarta'))->copy()->timezone('Asia/Jakarta');

        if ($movement->shift_due_at !== null) {
            $dueAt = $movement->shift_due_at->copy()->timezone('Asia/Jakarta');
            $shiftLabel = $movement->shift_label ?: $this->resolvePiketShiftWindow($movement->scanned_at)['label'];
        } else {
            $window = $this->resolvePiketShiftWindow($movement->scanned_at);
            $dueAt = $window['due_at'];
            $shiftLabel = $window['label'];
        }

        $secondsLate = $dueAt->diffInSeconds($current, false);

        if ($secondsLate <= 0) {
            $minsLeft = max(1, (int) ceil(abs($secondsLate) / 60));
            $hrs = intdiv($minsLeft, 60);
            $rem = $minsLeft % 60;
            $leftText = $hrs > 0 ? "{$hrs}j {$rem}m lagi" : "{$rem}m lagi";

            return [
                'level' => 'ok',
                'badge' => 'AKTIF PIKET',
                'detail' => "Lepas {$dueAt->format('H:i')} WIB ({$leftText})",
                'due_at' => $dueAt,
                'due_iso' => $dueAt->toIso8601String(),
                'shift_label' => $shiftLabel,
            ];
        }

        $minsLate = max(1, (int) ceil($secondsLate / 60));

        if ($secondsLate <= 900) {
            return [
                'level' => 'warn_15',
                'badge' => 'PERINGATAN 15 MNT',
                'detail' => "Lewat {$minsLate} mnt (15 mnt pertama lepas piket {$dueAt->format('H:i')} WIB)",
                'due_at' => $dueAt,
                'due_iso' => $dueAt->toIso8601String(),
                'shift_label' => $shiftLabel,
            ];
        }

        if ($secondsLate <= 1800) {
            return [
                'level' => 'warn_30',
                'badge' => 'PERINGATAN 15–30 MNT',
                'detail' => "Lewat {$minsLate} mnt (peringatan tahap 2: 15–30 mnt lepas piket)",
                'due_at' => $dueAt,
                'due_iso' => $dueAt->toIso8601String(),
                'shift_label' => $shiftLabel,
            ];
        }

        return [
            'level' => 'critical',
            'badge' => 'TERLAMBAT > 30 MNT',
            'detail' => "Terlambat {$minsLate} mnt setelah lepas piket {$dueAt->format('H:i')} WIB!",
            'due_at' => $dueAt,
            'due_iso' => $dueAt->toIso8601String(),
            'shift_label' => $shiftLabel,
        ];
    }

    /**
     * Build live scanner in/out monitor data for the Logistik dashboard.
     *
     * @return array{
     *     today_in: int,
     *     today_out: int,
     *     active_out_count: int,
     *     overdue_count: int,
     *     total_scans: int,
     *     current_shift: array{label: string, due_at: Carbon},
     *     active_out_items: Collection<int, LogStockMovement>,
     *     overdue_alerts: Collection<int, LogStockMovement>,
     *     recent_scans: Collection<int, LogStockMovement>
     * }
     */
    public function scannerMonitorData(int $roomId): array
    {
        $now = now('Asia/Jakarta');
        $today = $now->toDateString();

        $latestIds = LogStockMovement::query()
            ->where('room_id', $roomId)
            ->selectRaw('MAX(id) as latest_id')
            ->groupBy('log_item_id')
            ->pluck('latest_id');

        $activeOutItems = $latestIds->isNotEmpty()
            ? LogStockMovement::query()
                ->with(['item:id,code,barcode,serial_number,name,status,deployment_status,holder_name,holder_rank', 'user:id,name'])
                ->where('room_id', $roomId)
                ->whereIn('id', $latestIds)
                ->where('movement_type', 'out')
                ->whereHas('item', fn (Builder $q) => $q->where('status', ItemStatus::Dipinjam->value))
                ->latest('scanned_at')
                ->get()
            : new Collection;

        $activeOutItems->each(function (LogStockMovement $m) use ($now): void {
            $m->setAttribute('shift_alert', $this->evaluateShiftAlert($m, $now));
        });

        $overdueAlerts = $activeOutItems
            ->filter(fn (LogStockMovement $m): bool => ($m->getAttribute('shift_alert')['level'] ?? 'ok') !== 'ok')
            ->values();

        return [
            'today_in' => LogStockMovement::query()
                ->where('room_id', $roomId)
                ->whereDate('scanned_at', $today)
                ->where('movement_type', 'in')
                ->count(),
            'today_out' => LogStockMovement::query()
                ->where('room_id', $roomId)
                ->whereDate('scanned_at', $today)
                ->where('movement_type', 'out')
                ->count(),
            'active_out_count' => $activeOutItems->count(),
            'overdue_count' => $overdueAlerts->count(),
            'total_scans' => LogStockMovement::query()
                ->where('room_id', $roomId)
                ->count(),
            'current_shift' => $this->resolvePiketShiftWindow($now),
            'active_out_items' => $activeOutItems,
            'overdue_alerts' => $overdueAlerts,
            'recent_scans' => LogStockMovement::query()
                ->with(['item:id,code,barcode,serial_number,name', 'user:id,name'])
                ->where('room_id', $roomId)
                ->latest('scanned_at')
                ->limit(10)
                ->get(),
        ];
    }
}
