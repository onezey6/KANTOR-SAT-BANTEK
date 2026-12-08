<?php

declare(strict_types=1);

namespace App\Http\Controllers\Rooms\Logistik;

use App\Enums\Logistik\ItemStatus;
use App\Http\Controllers\Concerns\ResolvesCurrentRoom;
use App\Http\Controllers\Controller;
use App\Models\LogFirearm;
use App\Models\LogFirearmPiketLog;
use App\Models\Logistik\LogItem;
use App\Models\Logistik\LogLocation;
use App\Models\Logistik\LogStockMovement;
use App\Services\Logistik\InventoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ScanBarcodeController extends Controller
{
    use ResolvesCurrentRoom;

    public function __construct(private InventoryService $inventory) {}

    public function index(Request $request): View
    {
        $room = $this->resolveRoom($request, 'logistik');

        $items = LogItem::query()
            ->with(['category', 'location'])
            ->where('room_id', $room->id)
            ->orderBy('name')
            ->get();

        $recentScans = LogStockMovement::query()
            ->with(['item.category', 'user'])
            ->where('room_id', $room->id)
            ->latest('scanned_at')
            ->limit(15)
            ->get();

        $today = now()->toDateString();
        $todaySummary = [
            'in_count' => LogStockMovement::query()->where('room_id', $room->id)->whereDate('scanned_at', $today)->where('movement_type', 'in')->count(),
            'in_qty' => (int) LogStockMovement::query()->where('room_id', $room->id)->whereDate('scanned_at', $today)->where('movement_type', 'in')->sum('quantity'),
            'out_count' => LogStockMovement::query()->where('room_id', $room->id)->whereDate('scanned_at', $today)->where('movement_type', 'out')->count(),
            'out_qty' => (int) LogStockMovement::query()->where('room_id', $room->id)->whereDate('scanned_at', $today)->where('movement_type', 'out')->sum('quantity'),
        ];

        $initialMode = in_array($request->input('mode'), ['in', 'out'], true)
            ? $request->string('mode')->toString()
            : 'in';

        $preselectedBarcode = $request->string('barcode')->toString();

        return view('rooms.logistik.scan.index', [
            'room' => $room,
            'items' => $items,
            'recentScans' => $recentScans,
            'todaySummary' => $todaySummary,
            'initialMode' => $initialMode,
            'preselectedBarcode' => $preselectedBarcode,
            'personnelSuggestions' => $this->inventory->personnelSuggestions($room->id),
        ]);
    }

    /**
     * Live JSON feed for scanner history & 12-hour piket monitor (no page refresh needed).
     */
    public function monitor(Request $request): JsonResponse
    {
        $room = $this->resolveRoom($request, 'logistik');
        $monitor = $this->inventory->scannerMonitorData($room->id);
        $mode = $request->string('mode')->toString();

        $recentQuery = LogStockMovement::query()
            ->with(['item:id,code,barcode,serial_number,name', 'user:id,name'])
            ->where('room_id', $room->id)
            ->latest('scanned_at')
            ->limit(15);

        if (in_array($mode, ['in', 'out'], true)) {
            $recentQuery->where('movement_type', $mode);
        }

        $recentScans = $recentQuery->get()->map(function (LogStockMovement $m): array {
            $scannedAt = $m->scanned_at?->copy()->timezone('Asia/Jakarta');
            $itemCode = $m->item?->serial_number ?: ($m->item?->barcode ?? $m->item?->code ?? '-');

            return [
                'id' => $m->id,
                'reference_no' => $m->reference_no,
                'movement_type' => $m->movement_type,
                'quantity' => (int) $m->quantity,
                'stock_before' => (int) $m->stock_before,
                'stock_after' => (int) $m->stock_after,
                'partner_name' => $m->partner_name ?: '-',
                'source_destination' => $m->source_destination ?: '-',
                'user_name' => $m->user?->displayName() ?? 'Sistem',
                'scanned_at_short' => $scannedAt ? $scannedAt->format('d/m H:i').' WIB' : '-',
                'scanned_at_table' => $scannedAt ? $scannedAt->format('d/m/Y H:i') : '-',
                'item_id' => $m->item?->id,
                'item_code' => $itemCode,
                'item_barcode' => $m->item?->barcode ?? $m->item?->code ?? '-',
                'item_name' => $m->item?->name ?? '-',
                'item_url' => $m->item ? route('rooms.logistik.items.show', $m->item->id) : null,
            ];
        })->values();

        $activeOutItems = $monitor['active_out_items']->map(function (LogStockMovement $m): array {
            $alert = $m->getAttribute('shift_alert');
            $scannedAt = $m->scanned_at?->copy()->timezone('Asia/Jakarta');
            $itemCode = $m->item?->serial_number ?: ($m->item?->barcode ?? '-');
            $holder = ($m->partner_name && $m->partner_name !== '-')
                ? $m->partner_name
                : ($m->item?->holder_name ?? '-');

            return [
                'id' => $m->id,
                'item_id' => $m->item?->id,
                'item_code' => $itemCode,
                'item_name' => $m->item?->name ?? '-',
                'item_url' => $m->item ? route('rooms.logistik.items.show', $m->item->id) : null,
                'scan_in_url' => $m->item ? route('rooms.logistik.scan.index', ['mode' => 'in', 'barcode' => $itemCode]) : null,
                'holder' => $holder,
                'scanned_at_short' => $scannedAt ? $scannedAt->format('d/m H:i').' WIB' : '-',
                'shift_alert' => $alert,
            ];
        })->values();

        $overdueAlerts = $monitor['overdue_alerts']->map(function (LogStockMovement $m): array {
            $alert = $m->getAttribute('shift_alert');
            $itemCode = $m->item?->serial_number ?: ($m->item?->barcode ?? '-');
            $holder = ($m->partner_name && $m->partner_name !== '-')
                ? $m->partner_name
                : ($m->item?->holder_name ?? '-');

            return [
                'id' => $m->id,
                'item_code' => $itemCode,
                'item_name' => $m->item?->name ?? '-',
                'scan_in_url' => $m->item ? route('rooms.logistik.scan.index', ['mode' => 'in', 'barcode' => $itemCode]) : null,
                'holder' => $holder,
                'shift_alert' => $alert,
            ];
        })->values();

        return response()->json([
            'server_now_iso' => now('Asia/Jakarta')->toIso8601String(),
            'current_shift' => [
                'label' => $monitor['current_shift']['label'],
                'due_iso' => $monitor['current_shift']['due_at']->toIso8601String(),
            ],
            'today_in' => $monitor['today_in'],
            'today_out' => $monitor['today_out'],
            'active_out_count' => $monitor['active_out_count'],
            'overdue_count' => $monitor['overdue_count'],
            'total_scans' => $monitor['total_scans'],
            'active_out_items' => $activeOutItems,
            'overdue_alerts' => $overdueAlerts,
            'recent_scans' => $recentScans,
        ]);
    }

    public function lookup(Request $request): JsonResponse
    {
        $room = $this->resolveRoom($request, 'logistik');
        $code = trim((string) $request->input('barcode'));

        if ($code === '') {
            return response()->json([
                'found' => false,
                'message' => 'Masukkan atau scan kode barcode terlebih dahulu.',
            ], 422);
        }

        $item = LogItem::query()
            ->with(['category', 'location'])
            ->where('room_id', $room->id)
            ->where(function ($q) use ($code): void {
                $q->where('barcode', $code)
                    ->orWhere('code', $code)
                    ->orWhere('serial_number', $code);
            })
            ->first();

        if (! $item) {
            return response()->json([
                'found' => false,
                'barcode' => $code,
                'message' => "Barang dengan kode barcode \"{$code}\" belum terdaftar di Ruang Logistik.",
            ], 404);
        }

        $lastMovements = LogStockMovement::query()
            ->with('user')
            ->where('room_id', $room->id)
            ->where('log_item_id', $item->id)
            ->latest('scanned_at')
            ->limit(5)
            ->get()
            ->map(function (LogStockMovement $m): array {
                return [
                    'reference_no' => $m->reference_no,
                    'movement_type' => $m->movement_type,
                    'quantity' => $m->quantity,
                    'stock_after' => $m->stock_after,
                    'user_name' => $m->user?->displayName() ?? 'Sistem',
                    'scanned_at' => $m->scanned_at?->format('d/m/Y H:i'),
                ];
            });

        $simsa = $item->category?->code === 'SENJATA'
            ? $this->inventory->evaluatePersonnelSimsa($room->id, $item->holder_nrp, $item->holder_name)
            : null;

        return response()->json([
            'found' => true,
            'item' => [
                'id' => $item->id,
                'code' => $item->code,
                'barcode' => $item->barcode,
                'serial_number' => $item->serial_number,
                'name' => $item->name,
                'photo_url' => $item->photoUrl(),
                'category_name' => $item->category?->name ?? 'Tanpa Kategori',
                'is_weapon' => $item->category?->code === 'SENJATA',
                'is_serialized' => (bool) ($item->category?->is_serialized ?? false),
                'brand' => $item->brand ?: '-',
                'quantity' => $item->quantity,
                'min_quantity' => $item->min_quantity,
                'storage_location' => $item->location?->name ?? 'Gudang Utama',
                'condition_label' => $item->condition->label(),
                'status_label' => $item->status->label(),
                'holder_label' => $item->holderLabel(),
                'deployment_status' => $item->deployment_status,
                'is_checked_out' => $item->category?->code === 'SENJATA'
                    && ($item->status === ItemStatus::Dipinjam || ($item->deployment_status !== null && $item->deployment_status !== 'GUDANG')),
                'simsa' => $simsa ? [
                    'status' => $simsa['status'],
                    'message' => $simsa['message'],
                ] : null,
                'last_movements' => $lastMovements,
            ],
        ]);
    }

    public function process(Request $request): JsonResponse|RedirectResponse
    {
        $room = $this->resolveRoom($request, 'logistik');
        $user = $request->user();

        $validated = $request->validate([
            'barcode' => ['required', 'string', 'max:100'],
            'movement_type' => ['required', 'in:in,out'],
            'quantity' => ['required', 'integer', 'min:1'],
            'source_destination' => ['nullable', 'string', 'max:200'],
            'partner_name' => ['nullable', 'string', 'max:150'],
            'scan_method' => ['nullable', 'in:camera,scanner_device,manual'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'barcode.required' => 'Kode Barcode barang wajib di-scan atau diisi.',
            'quantity.min' => 'Jumlah barang minimal 1.',
        ]);

        $code = trim($validated['barcode']);

        try {
            $result = DB::transaction(function () use ($room, $validated, $user, $code): array {
                $item = LogItem::query()
                    ->with('category')
                    ->where('room_id', $room->id)
                    ->where(function ($q) use ($code): void {
                        $q->where('barcode', $code)
                            ->orWhere('code', $code)
                            ->orWhere('serial_number', $code);
                    })
                    ->lockForUpdate()
                    ->first();

                if (! $item) {
                    throw ValidationException::withMessages([
                        'barcode' => "Barang dengan barcode \"{$code}\" tidak ditemukan di inventaris Ruang Logistik.",
                    ]);
                }

                $isWeapon = $item->category?->code === 'SENJATA';
                $qty = $isWeapon ? 1 : (int) $validated['quantity'];
                $type = $validated['movement_type'];
                $prevHolder = $item->holderLabel();
                $prevDeployment = $item->deployment_status;

                $isWeaponCurrentlyOut = $isWeapon
                    && ($item->status === ItemStatus::Dipinjam || ($item->deployment_status !== null && $item->deployment_status !== 'GUDANG'));

                if ($isWeapon) {
                    if ($type === 'out' && $isWeaponCurrentlyOut) {
                        $holderInfo = $prevHolder ?: ($prevDeployment ?: 'Pemegang');
                        throw ValidationException::withMessages([
                            'barcode' => "Senjata {$item->name} ({$item->serial_number}) sedang berstatus KELUAR / di {$holderInfo}. Silakan pilih BARANG MASUK untuk mengembalikannya ke gudang.",
                        ]);
                    }

                    if ($type === 'in' && ! $isWeaponCurrentlyOut && (int) $item->quantity > 0) {
                        throw ValidationException::withMessages([
                            'barcode' => "Senjata {$item->name} ({$item->serial_number}) sudah berada di GUDANG (sudah dikembalikan).",
                        ]);
                    }

                    $stockBefore = $type === 'in' ? 0 : 1;
                    $stockAfter = $type === 'in' ? 1 : 0;
                } else {
                    $stockBefore = (int) $item->quantity;

                    if ($type === 'out' && $stockBefore < $qty) {
                        throw ValidationException::withMessages([
                            'quantity' => "Stok barang \"{$item->name}\" tidak mencukupi! Sisa stok saat ini: {$stockBefore} unit, sedangkan jumlah keluar yang diminta: {$qty} unit.",
                        ]);
                    }

                    $stockAfter = $type === 'in'
                        ? $stockBefore + $qty
                        : $stockBefore - $qty;
                }

                $referenceNo = $this->nextReferenceNo($room->id, $type);
                $sourceDest = trim((string) ($validated['source_destination'] ?? ''));
                $partnerName = trim((string) ($validated['partner_name'] ?? ''));

                $shiftWindow = ($isWeapon && $type === 'out')
                    ? $this->inventory->resolvePiketShiftWindow(now('Asia/Jakarta'))
                    : null;

                if ($isWeapon && $type === 'in') {
                    $resolvedSourceDest = $sourceDest !== ''
                        ? $sourceDest
                        : 'Pengembalian ke Gudang'.($prevDeployment ? " (dari {$prevDeployment})" : '');
                    $resolvedPartner = $partnerName !== '' ? $partnerName : ($prevHolder ?: '-');
                } elseif ($isWeapon && $type === 'out') {
                    $resolvedSourceDest = $sourceDest !== ''
                        ? $sourceDest
                        : ($shiftWindow['label'] ?? 'Piket 12 Jam');
                    $resolvedPartner = $partnerName !== '' ? $partnerName : ($prevHolder ?: '-');
                } else {
                    $resolvedSourceDest = $sourceDest !== ''
                        ? $sourceDest
                        : ($type === 'in' ? 'Penerimaan Gudang Logistik' : 'Pengeluaran Barang Logistik');
                    $resolvedPartner = $partnerName !== '' ? $partnerName : '-';
                }

                $movement = LogStockMovement::query()->create([
                    'room_id' => $room->id,
                    'log_item_id' => $item->id,
                    'user_id' => $user?->id,
                    'reference_no' => $referenceNo,
                    'movement_type' => $type,
                    'quantity' => $qty,
                    'stock_before' => $stockBefore,
                    'stock_after' => $stockAfter,
                    'source_destination' => $resolvedSourceDest,
                    'partner_name' => $resolvedPartner,
                    'scan_method' => $validated['scan_method'] ?? 'scanner_device',
                    'notes' => $validated['notes'] ?? null,
                    'shift_label' => $shiftWindow['label'] ?? null,
                    'shift_due_at' => $shiftWindow['due_at'] ?? null,
                    'scanned_at' => now(),
                ]);

                $newStatus = $stockAfter > 0 ? ItemStatus::Tersedia : ItemStatus::Dipinjam;

                $updatePayload = [
                    'quantity' => $stockAfter,
                    'status' => $newStatus,
                ];

                if ($isWeapon) {
                    $gudangLocId = LogLocation::query()->where('room_id', $room->id)->where('code', 'GDG-SENPI-01')->value('id');
                    $opsLocId = LogLocation::query()->where('room_id', $room->id)->where('code', 'PEMEGANG-OPS')->value('id');

                    if ($type === 'in') {
                        $updatePayload['deployment_status'] = 'GUDANG';
                        $updatePayload['holder_name'] = null;
                        $updatePayload['holder_rank'] = null;
                        $updatePayload['holder_nrp'] = null;
                        $updatePayload['holder_unit'] = null;
                        if ($gudangLocId !== null) {
                            $updatePayload['location_id'] = $gudangLocId;
                        }
                    } else {
                        $updatePayload['deployment_status'] = $sourceDest !== '' ? strtoupper($sourceDest) : 'KELUAR / SCAN';
                        if ($partnerName !== '' && $partnerName !== '-') {
                            $updatePayload['holder_name'] = $partnerName;
                        }
                        if ($opsLocId !== null) {
                            $updatePayload['location_id'] = $opsLocId;
                        }
                    }
                }

                $item->update($updatePayload);

                if ($isWeapon) {
                    $freshItem = $item->fresh(['category', 'location']);
                    $custodyNote = $type === 'in'
                        ? "Senjata DIKEMBALIKAN ke Gudang via Scan Masuk ({$referenceNo})".($prevHolder ? " oleh {$prevHolder}" : '')
                        : "Senjata DIKELUARKAN via Scan Keluar ({$referenceNo})";

                    $this->inventory->recordCustodyChange(
                        $freshItem,
                        $user?->id,
                        $prevHolder,
                        $prevDeployment,
                        $custodyNote
                    );
                    $this->inventory->syncWeaponItemToFirearm($freshItem);

                    if (! empty($freshItem->serial_number)) {
                        $firearmId = LogFirearm::query()
                            ->where('room_id', $room->id)
                            ->where('serial_number', $freshItem->serial_number)
                            ->value('id');

                        if ($firearmId !== null) {
                            if ($type === 'in') {
                                LogFirearmPiketLog::query()
                                    ->where('room_id', $room->id)
                                    ->where('log_firearm_id', $firearmId)
                                    ->whereNull('returned_at')
                                    ->update([
                                        'returned_at' => now(),
                                        'return_condition' => 'Baik (Scan Masuk)',
                                    ]);
                            } elseif ($type === 'out') {
                                $hasOpenPiket = LogFirearmPiketLog::query()
                                    ->where('room_id', $room->id)
                                    ->where('log_firearm_id', $firearmId)
                                    ->whereNull('returned_at')
                                    ->exists();

                                if (! $hasOpenPiket) {
                                    LogFirearmPiketLog::query()->create([
                                        'room_id' => $room->id,
                                        'log_firearm_id' => $firearmId,
                                        'handled_by' => $user?->id,
                                        'borrower_name' => $resolvedPartner !== '-' ? $resolvedPartner : 'Pemegang Scan Keluar',
                                        'borrower_nrp' => $freshItem->holder_nrp ?: '-',
                                        'borrower_rank' => $freshItem->holder_rank ?: '-',
                                        'duty_post' => $resolvedSourceDest,
                                        'ammo_out' => 0,
                                        'checked_out_at' => now(),
                                        'notes' => "Sinkronisasi otomatis Scan Keluar ({$referenceNo})",
                                    ]);
                                }
                            }
                        }
                    }
                }

                return [
                    'movement' => $movement->load(['item.category', 'user']),
                    'item' => $item->fresh(['category', 'location']),
                    'is_weapon_return' => $isWeapon && $type === 'in',
                    'returned_from' => $prevHolder ?: $prevDeployment,
                ];
            });
        } catch (ValidationException $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => collect($e->errors())->flatten()->first(),
                    'errors' => $e->errors(),
                ], 422);
            }
            throw $e;
        }

        /** @var LogStockMovement $movement */
        $movement = $result['movement'];
        /** @var LogItem $item */
        $item = $result['item'];
        $typeLabel = $movement->movement_type === 'in' ? 'Barang Masuk' : 'Barang Keluar';
        $isWeaponReturn = (bool) ($result['is_weapon_return'] ?? false);
        $returnedFrom = $result['returned_from'] ?? null;

        $successMessage = $isWeaponReturn
            ? "Senjata {$item->name} ({$item->serial_number}) telah DIKEMBALIKAN ke Gudang! ({$movement->reference_no})".($returnedFrom ? " — Sebelumnya di: {$returnedFrom}." : '')
            : "Scan {$typeLabel} berhasil disimpan! ({$movement->reference_no}) — {$item->name}: {$movement->quantity} unit. Sisa stok sekarang: {$item->quantity} unit.";

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $successMessage,
                'movement' => [
                    'id' => $movement->id,
                    'reference_no' => $movement->reference_no,
                    'movement_type' => $movement->movement_type,
                    'quantity' => $movement->quantity,
                    'stock_before' => $movement->stock_before,
                    'stock_after' => $movement->stock_after,
                    'source_destination' => $movement->source_destination,
                    'partner_name' => $movement->partner_name,
                    'scan_method' => $movement->scan_method,
                    'scanned_at' => $movement->scanned_at?->format('d/m/Y H:i:s'),
                    'user_name' => $user?->displayName() ?? 'Sistem',
                    'item_name' => $item->name,
                    'item_barcode' => $item->barcode,
                    'item_code' => $item->code,
                ],
                'item_quantity' => $item->quantity,
            ]);
        }

        return redirect()
            ->route('rooms.logistik.scan.index', ['mode' => $movement->movement_type])
            ->with('status', "Scan {$typeLabel} ({$movement->reference_no}) untuk \"{$item->name}\" sebanyak {$movement->quantity} unit berhasil disimpan. Stok terkini: {$item->quantity} unit.");
    }

    private function nextReferenceNo(int $roomId, string $type): string
    {
        $prefix = $type === 'in' ? 'SCN-IN-' : 'SCN-OUT-';
        $datePart = now()->format('Ymd');
        $count = LogStockMovement::query()
            ->where('room_id', $roomId)
            ->whereDate('scanned_at', now()->toDateString())
            ->where('movement_type', $type)
            ->count() + 1;

        $candidate = sprintf('%s%s-%04d', $prefix, $datePart, $count);
        while (LogStockMovement::query()->where('reference_no', $candidate)->exists()) {
            $candidate = sprintf('%s%s-%s', $prefix, $datePart, strtoupper(Str::random(4)));
        }

        return $candidate;
    }
}
