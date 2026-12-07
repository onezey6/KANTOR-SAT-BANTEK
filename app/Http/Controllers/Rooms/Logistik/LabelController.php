<?php

declare(strict_types=1);

namespace App\Http\Controllers\Rooms\Logistik;

use App\Http\Controllers\Concerns\ResolvesCurrentRoom;
use App\Http\Controllers\Controller;
use App\Models\Logistik\LogItem;
use App\Models\Logistik\LogSetting;
use App\Services\Logistik\InventoryService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Picqer\Barcode\BarcodeGeneratorSVG;

class LabelController extends Controller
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
            ->get();

        return view('rooms.logistik.labels.index', array_merge([
            'room' => $room,
            'items' => $items,
        ], $this->inventory->itemFilterContext($room->id, $request)));
    }

    public function print(Request $request): View
    {
        $room = $this->resolveRoom($request, 'logistik');

        $validated = $request->validate([
            'item_ids' => ['required', 'array', 'min:1'],
            'item_ids.*' => ['integer'],
            'copies' => ['nullable', 'integer', 'min:1', 'max:12'],
        ]);

        $items = LogItem::query()
            ->with(['category', 'location'])
            ->where('room_id', $room->id)
            ->whereIn('id', $validated['item_ids'])
            ->orderBy('code')
            ->get();

        abort_if($items->isEmpty(), 404, 'Tidak ada barang yang dipilih untuk dicetak.');

        $generator = new BarcodeGeneratorSVG;
        $copies = max(1, (int) ($validated['copies'] ?? 1));
        $labels = [];

        foreach ($items as $item) {
            $svg = $generator->getBarcode($item->barcode, $generator::TYPE_CODE_128, 1.5, 42, '#000000');
            for ($i = 0; $i < $copies; $i++) {
                $labels[] = [
                    'item' => $item,
                    'svg' => $svg,
                ];
            }
        }

        return view('rooms.logistik.labels.print', [
            'room' => $room,
            'labels' => $labels,
            'instansiNama' => LogSetting::getValue($room->id, 'instansi_nama', 'SATUAN BANTEK — LOGISTIK'),
        ]);
    }
}
