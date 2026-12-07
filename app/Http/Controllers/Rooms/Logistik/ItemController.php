<?php

declare(strict_types=1);

namespace App\Http\Controllers\Rooms\Logistik;

use App\Enums\Logistik\ItemCondition;
use App\Enums\Logistik\ItemStatus;
use App\Http\Controllers\Concerns\ResolvesCurrentRoom;
use App\Http\Controllers\Controller;
use App\Models\Logistik\LogCategory;
use App\Models\Logistik\LogItem;
use App\Models\Logistik\LogLocation;
use App\Models\Logistik\LogSetting;
use App\Models\RoomPersonnel;
use App\Models\Sdm\SdmPersonnel;
use App\Services\Logistik\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ItemController extends Controller
{
    use ResolvesCurrentRoom;

    public function __construct(private InventoryService $inventory) {}

    public function index(Request $request): View
    {
        $room = $this->resolveRoom($request, 'logistik');

        $itemsQuery = LogItem::query()
            ->with(['category', 'location'])
            ->where('room_id', $room->id);

        $this->inventory->applyItemFilters($itemsQuery, $request);

        $items = $itemsQuery
            ->orderBy('code')
            ->paginate(25)
            ->withQueryString();

        return view('rooms.logistik.items.index', array_merge([
            'room' => $room,
            'items' => $items,
            'summary' => $this->inventory->summary($room->id),
            'lowStockItems' => $this->inventory->lowStockItems($room->id),
        ], $this->inventory->itemFilterContext($room->id, $request)));
    }

    public function create(Request $request): View
    {
        $room = $this->resolveRoom($request, 'logistik');

        return view('rooms.logistik.items.form', [
            'room' => $room,
            'item' => new LogItem(['condition' => ItemCondition::Baik, 'status' => ItemStatus::Tersedia, 'quantity' => 1, 'min_quantity' => 1]),
            'categories' => LogCategory::query()->where('room_id', $room->id)->orderBy('name')->get(),
            'locations' => LogLocation::query()->where('room_id', $room->id)->orderBy('name')->get(),
            'conditions' => ItemCondition::options(),
            'statuses' => ItemStatus::options(),
            'personnelSuggestions' => $this->personnelSuggestions($room->id),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'logistik');

        $validated = $this->validateItem($request, $room->id);
        $category = LogCategory::query()->where('room_id', $room->id)->findOrFail((int) $validated['category_id']);

        if (! empty($validated['location_id'])) {
            $location = LogLocation::query()->findOrFail((int) $validated['location_id']);
            $this->assertRoomOwnership($room, $location);
        }

        $imagePath = null;
        if ($request->hasFile('photo')) {
            $imagePath = $request->file('photo')->store('items', 'public');
        }

        $quantity = $category->is_serialized ? 1 : max(0, (int) $validated['quantity']);

        $item = LogItem::query()->create([
            'room_id' => $room->id,
            'category_id' => $category->id,
            'location_id' => $validated['location_id'] ?? null,
            'code' => strtoupper(trim($validated['code'])),
            'barcode' => strtoupper(trim($validated['barcode'] ?: $validated['code'])),
            'name' => $validated['name'],
            'brand' => $validated['brand'] ?? null,
            'model' => $validated['model'] ?? null,
            'weapon_group' => $validated['weapon_group'] ?? null,
            'serial_number' => $validated['serial_number'] ?? null,
            'registration_number' => $validated['registration_number'] ?? null,
            'holder_name' => ! empty($validated['holder_name']) ? trim($validated['holder_name']) : null,
            'holder_rank' => ! empty($validated['holder_rank']) ? trim($validated['holder_rank']) : null,
            'holder_nrp' => ! empty($validated['holder_nrp']) ? trim($validated['holder_nrp']) : null,
            'holder_unit' => ! empty($validated['holder_unit']) ? strtoupper(trim($validated['holder_unit'])) : null,
            'deployment_status' => ! empty($validated['deployment_status']) ? strtoupper(trim($validated['deployment_status'])) : null,
            'inspection_note' => $validated['inspection_note'] ?? null,
            'year' => $validated['year'] ?? null,
            'acquisition_date' => $validated['acquisition_date'] ?? null,
            'acquisition_price' => (int) ($validated['acquisition_price'] ?? 0),
            'condition' => $validated['condition'],
            'status' => $validated['status'],
            'quantity' => $quantity,
            'min_quantity' => $category->is_serialized ? 1 : max(0, (int) ($validated['min_quantity'] ?? 1)),
            'image_path' => $imagePath,
            'notes' => $validated['notes'] ?? null,
        ]);

        if ($imagePath !== null) {
            $item->photos()->create([
                'path' => $imagePath,
                'caption' => $item->name,
                'is_primary' => true,
            ]);
        }

        $this->inventory->recordCustodyChange(
            $item,
            $request->user()?->id,
            null,
            null,
            'Pencatatan awal inventaris / pemegang'
        );
        $this->inventory->syncWeaponItemToFirearm($item);

        return redirect()
            ->route('rooms.logistik.items.show', $item->id)
            ->with('status', 'Barang inventaris logistik berhasil disimpan.');
    }

    public function show(Request $request, LogItem $item): View
    {
        $room = $this->resolveRoom($request, 'logistik');
        $this->assertRoomOwnership($room, $item);

        $item->load(['category', 'location', 'photos', 'loanItems.loan.borrower', 'custodyLogs.actor:id,name']);

        return view('rooms.logistik.items.show', [
            'room' => $room,
            'item' => $item,
        ]);
    }

    public function edit(Request $request, LogItem $item): View
    {
        $room = $this->resolveRoom($request, 'logistik');
        $this->assertRoomOwnership($room, $item);

        return view('rooms.logistik.items.form', [
            'room' => $room,
            'item' => $item,
            'categories' => LogCategory::query()->where('room_id', $room->id)->orderBy('name')->get(),
            'locations' => LogLocation::query()->where('room_id', $room->id)->orderBy('name')->get(),
            'conditions' => ItemCondition::options(),
            'statuses' => ItemStatus::options(),
            'personnelSuggestions' => $this->personnelSuggestions($room->id),
        ]);
    }

    public function update(Request $request, LogItem $item): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'logistik');
        $this->assertRoomOwnership($room, $item);

        $validated = $this->validateItem($request, $room->id, $item->id);
        $category = LogCategory::query()->where('room_id', $room->id)->findOrFail((int) $validated['category_id']);

        if (! empty($validated['location_id'])) {
            $location = LogLocation::query()->findOrFail((int) $validated['location_id']);
            $this->assertRoomOwnership($room, $location);
        }

        $imagePath = $item->image_path;
        if ($request->hasFile('photo')) {
            if ($imagePath !== null && Storage::disk('public')->exists($imagePath)) {
                Storage::disk('public')->delete($imagePath);
            }
            $imagePath = $request->file('photo')->store('items', 'public');
        }

        $prevHolder = $item->holderLabel();
        $prevDeployment = $item->deployment_status;

        $item->update([
            'category_id' => $category->id,
            'location_id' => $validated['location_id'] ?? null,
            'code' => strtoupper(trim($validated['code'])),
            'barcode' => strtoupper(trim($validated['barcode'] ?: $validated['code'])),
            'name' => $validated['name'],
            'brand' => $validated['brand'] ?? null,
            'model' => $validated['model'] ?? null,
            'weapon_group' => $validated['weapon_group'] ?? null,
            'serial_number' => $validated['serial_number'] ?? null,
            'registration_number' => $validated['registration_number'] ?? null,
            'holder_name' => ! empty($validated['holder_name']) ? trim($validated['holder_name']) : null,
            'holder_rank' => ! empty($validated['holder_rank']) ? trim($validated['holder_rank']) : null,
            'holder_nrp' => ! empty($validated['holder_nrp']) ? trim($validated['holder_nrp']) : null,
            'holder_unit' => ! empty($validated['holder_unit']) ? strtoupper(trim($validated['holder_unit'])) : null,
            'deployment_status' => ! empty($validated['deployment_status']) ? strtoupper(trim($validated['deployment_status'])) : null,
            'inspection_note' => $validated['inspection_note'] ?? null,
            'year' => $validated['year'] ?? null,
            'acquisition_date' => $validated['acquisition_date'] ?? null,
            'acquisition_price' => (int) ($validated['acquisition_price'] ?? 0),
            'condition' => $validated['condition'],
            'status' => $validated['status'],
            'quantity' => $category->is_serialized ? 1 : max(0, (int) $validated['quantity']),
            'min_quantity' => $category->is_serialized ? 1 : max(0, (int) ($validated['min_quantity'] ?? 1)),
            'image_path' => $imagePath,
            'notes' => $validated['notes'] ?? null,
        ]);

        $this->inventory->recordCustodyChange(
            $item->fresh(),
            $request->user()?->id,
            $prevHolder,
            $prevDeployment,
            'Perubahan pemegang / keterangan melalui edit inventaris'
        );
        $this->inventory->syncWeaponItemToFirearm($item->fresh());

        return redirect()
            ->route('rooms.logistik.items.show', $item->id)
            ->with('status', 'Data barang inventaris berhasil diperbarui.');
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $room = $this->resolveRoom($request, 'logistik');

        $query = LogItem::query()
            ->with(['category', 'location'])
            ->where('room_id', $room->id);

        $this->inventory->applyItemFilters($query, $request);

        $filename = 'rekap-inventaris-senjata-'.now('Asia/Jakarta')->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($query): void {
            $handle = fopen('php://output', 'wb');
            if ($handle === false) {
                return;
            }

            // BOM UTF-8 agar Excel membaca kolom & karakter dengan tepat
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [
                'No',
                'Kode Barang',
                'No. Senpi / Seri',
                'Jenis Senjata / Nama Barang',
                'Kelompok',
                'Kategori',
                'Nama Pemegang',
                'Pangkat',
                'NRP',
                'Den',
                'Kegiatan / Keterangan',
                'Lokasi',
                'Kondisi',
                'Status',
                'Pengecekan',
            ]);

            $no = 1;
            foreach ($query->orderBy('model')->orderBy('code')->cursor() as $item) {
                fputcsv($handle, [
                    $no++,
                    $item->code,
                    $item->serial_number ?: $item->barcode,
                    $item->name,
                    $item->weapon_group ?? '-',
                    $item->category?->name ?? '-',
                    $item->holder_name ?? '-',
                    $item->holder_rank ?? '-',
                    $item->holder_nrp ?? '-',
                    $item->holder_unit ?? '-',
                    $item->deployment_status ?? '-',
                    $item->location?->name ?? '-',
                    $item->condition->label(),
                    $item->status->label(),
                    $item->inspection_note ?? '-',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function printRecap(Request $request): View
    {
        $room = $this->resolveRoom($request, 'logistik');

        $query = LogItem::query()
            ->with(['category', 'location'])
            ->where('room_id', $room->id);

        $this->inventory->applyItemFilters($query, $request);

        $items = $query->orderBy('model')->orderBy('code')->get();

        return view('rooms.logistik.items.print', array_merge([
            'room' => $room,
            'items' => $items,
            'instansiNama' => LogSetting::getValue($room->id, 'instansi_nama', 'SATUAN BANTUAN TEKNIS — RUANGAN LOGISTIK'),
            'pejabatNama' => LogSetting::getValue($room->id, 'pejabat_nama', ''),
            'pejabatPangkat' => LogSetting::getValue($room->id, 'pejabat_pangkat', ''),
            'pejabatJabatan' => LogSetting::getValue($room->id, 'pejabat_jabatan', 'Kaur Logistik'),
        ], $this->inventory->itemFilterContext($room->id, $request)));
    }

    public function personnelRecap(Request $request): View
    {
        $room = $this->resolveRoom($request, 'logistik');
        $search = $request->string('q')->trim()->toString();
        $weaponType = $request->string('weapon_type')->trim()->toString();

        $heldItems = LogItem::query()
            ->with(['category', 'location'])
            ->where('room_id', $room->id)
            ->whereNotNull('holder_name')
            ->where('holder_name', '!=', '')
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('holder_name', 'like', "%{$search}%")
                        ->orWhere('holder_nrp', 'like', "%{$search}%")
                        ->orWhere('holder_rank', 'like', "%{$search}%")
                        ->orWhere('serial_number', 'like', "%{$search}%")
                        ->orWhere('model', 'like', "%{$search}%")
                        ->orWhere('deployment_status', 'like', "%{$search}%");
                });
            })
            ->when($weaponType !== '', fn ($q) => $q->where('model', $weaponType))
            ->orderBy('holder_name')
            ->orderBy('model')
            ->get();

        $holders = [];
        foreach ($heldItems as $item) {
            $nrpKey = trim((string) ($item->holder_nrp ?? ''));
            $nameKey = strtoupper(preg_replace('/\s+/', ' ', trim((string) $item->holder_name)) ?? '');
            $groupKey = $nrpKey !== '' ? 'NRP:'.$nrpKey : 'NAME:'.$nameKey;

            if (! isset($holders[$groupKey])) {
                $holders[$groupKey] = [
                    'name' => $item->holder_name,
                    'rank' => $item->holder_rank,
                    'nrp' => $item->holder_nrp,
                    'unit' => $item->holder_unit,
                    'weapons' => [],
                ];
            }

            $holders[$groupKey]['weapons'][] = $item;
        }

        $weaponTypes = LogItem::query()
            ->where('room_id', $room->id)
            ->whereNotNull('model')
            ->where('model', '!=', '')
            ->selectRaw('model, count(*) as total')
            ->groupBy('model')
            ->orderBy('model')
            ->pluck('total', 'model');

        return view('rooms.logistik.items.personnel', [
            'room' => $room,
            'holders' => array_values($holders),
            'totalHeldWeapons' => $heldItems->count(),
            'weaponTypes' => $weaponTypes,
            'search' => $search,
            'selectedWeaponType' => $weaponType,
        ]);
    }

    /**
     * @return list<array{name: string, rank: string, nrp: string}>
     */
    private function personnelSuggestions(int $roomId): array
    {
        $map = [];

        foreach (SdmPersonnel::query()->orderBy('name')->get(['name', 'rank', 'nrp']) as $sdm) {
            $key = strtoupper(trim($sdm->name));
            $map[$key] = [
                'name' => trim($sdm->name),
                'rank' => trim((string) $sdm->rank),
                'nrp' => trim((string) ($sdm->nrp ?? '')),
            ];
        }

        foreach (RoomPersonnel::query()->orderBy('nama')->get(['nama', 'pangkat', 'nrp']) as $rp) {
            $key = strtoupper(trim($rp->nama));
            if (! isset($map[$key])) {
                $map[$key] = [
                    'name' => trim($rp->nama),
                    'rank' => trim((string) ($rp->pangkat ?? '')),
                    'nrp' => trim((string) ($rp->nrp ?? '')),
                ];
            }
        }

        foreach (LogItem::query()->where('room_id', $roomId)->whereNotNull('holder_name')->select('holder_name', 'holder_rank', 'holder_nrp')->distinct()->get() as $holder) {
            $key = strtoupper(trim((string) $holder->holder_name));
            if ($key !== '' && ! isset($map[$key])) {
                $map[$key] = [
                    'name' => trim((string) $holder->holder_name),
                    'rank' => trim((string) ($holder->holder_rank ?? '')),
                    'nrp' => trim((string) ($holder->holder_nrp ?? '')),
                ];
            }
        }

        ksort($map);

        return array_values($map);
    }

    public function photo(Request $request, LogItem $item): StreamedResponse
    {
        $room = $this->resolveRoom($request, 'logistik');
        $this->assertRoomOwnership($room, $item);

        abort_if(
            $item->image_path === null || ! Storage::disk('public')->exists($item->image_path),
            404,
            'Foto barang tidak ditemukan.'
        );

        return Storage::disk('public')->response($item->image_path);
    }

    public function stockCard(Request $request, LogItem $item): View
    {
        $room = $this->resolveRoom($request, 'logistik');
        $this->assertRoomOwnership($room, $item);

        $item->load(['category', 'location']);

        $movements = $item->stockMovements()
            ->with('user')
            ->latest('scanned_at')
            ->paginate(20);

        return view('rooms.logistik.items.stock-card', [
            'room' => $room,
            'item' => $item,
            'movements' => $movements,
        ]);
    }

    public function destroy(Request $request, LogItem $item): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'logistik');
        $this->assertRoomOwnership($room, $item);

        abort_if($item->status === ItemStatus::Dipinjam, 422, 'Barang yang sedang dipinjam tidak dapat dihapus.');

        $item->delete();

        return redirect()
            ->route('rooms.logistik.items.index')
            ->with('status', 'Barang inventaris berhasil diarsipkan (soft delete).');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateItem(Request $request, int $roomId, ?int $ignoreId = null): array
    {
        return $request->validate([
            'category_id' => ['required', 'integer', Rule::exists('log_categories', 'id')->where('room_id', $roomId)],
            'location_id' => ['nullable', 'integer', Rule::exists('log_locations', 'id')->where('room_id', $roomId)],
            'code' => ['required', 'string', 'max:40', Rule::unique('log_items', 'code')->where('room_id', $roomId)->ignore($ignoreId)],
            'barcode' => ['nullable', 'string', 'max:60', Rule::unique('log_items', 'barcode')->where('room_id', $roomId)->ignore($ignoreId)],
            'name' => ['required', 'string', 'max:180'],
            'brand' => ['nullable', 'string', 'max:100'],
            'model' => ['nullable', 'string', 'max:100'],
            'weapon_group' => ['nullable', 'string', 'max:80'],
            'serial_number' => ['nullable', 'string', 'max:100'],
            'registration_number' => ['nullable', 'string', 'max:100'],
            'holder_name' => ['nullable', 'string', 'max:120'],
            'holder_rank' => ['nullable', 'string', 'max:60'],
            'holder_nrp' => ['nullable', 'string', 'max:40'],
            'holder_unit' => ['nullable', 'string', 'max:60'],
            'deployment_status' => ['nullable', 'string', 'max:120'],
            'inspection_note' => ['nullable', 'string', 'max:160'],
            'year' => ['nullable', 'integer', 'min:1980', 'max:2035'],
            'acquisition_date' => ['nullable', 'date'],
            'acquisition_price' => ['nullable', 'integer', 'min:0'],
            'condition' => ['required', Rule::enum(ItemCondition::class)],
            'status' => ['required', Rule::enum(ItemStatus::class)],
            'quantity' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'min_quantity' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:5120'],
            'notes' => ['nullable', 'string', 'max:1500'],
        ]);
    }
}
