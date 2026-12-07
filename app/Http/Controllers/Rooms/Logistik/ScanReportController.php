<?php

declare(strict_types=1);

namespace App\Http\Controllers\Rooms\Logistik;

use App\Http\Controllers\Concerns\ResolvesCurrentRoom;
use App\Http\Controllers\Controller;
use App\Models\Logistik\LogCategory;
use App\Models\Logistik\LogItem;
use App\Models\Logistik\LogStockMovement;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ScanReportController extends Controller
{
    use ResolvesCurrentRoom;

    public function index(Request $request): View
    {
        $room = $this->resolveRoom($request, 'logistik');
        $baseQuery = $this->buildReportQuery($request, $room->id);

        $summary = [
            'total_transactions' => (clone $baseQuery)->count(),
            'in_transactions' => (clone $baseQuery)->where('movement_type', 'in')->count(),
            'in_qty' => (int) (clone $baseQuery)->where('movement_type', 'in')->sum('quantity'),
            'out_transactions' => (clone $baseQuery)->where('movement_type', 'out')->count(),
            'out_qty' => (int) (clone $baseQuery)->where('movement_type', 'out')->sum('quantity'),
        ];

        $movements = $baseQuery->latest('scanned_at')->paginate(15)->withQueryString();

        return view('rooms.logistik.reports.index', [
            'room' => $room,
            'movements' => $movements,
            'summary' => $summary,
            'items' => LogItem::query()->where('room_id', $room->id)->orderBy('name')->get(),
            'categories' => LogCategory::query()->where('room_id', $room->id)->orderBy('name')->get(),
            'users' => User::query()
                ->where(function ($q) use ($room): void {
                    $q->where('room_id', $room->id)->orWhere('role', 'super_admin');
                })
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function print(Request $request): View
    {
        $room = $this->resolveRoom($request, 'logistik');
        $baseQuery = $this->buildReportQuery($request, $room->id);

        $summary = [
            'total_transactions' => (clone $baseQuery)->count(),
            'in_transactions' => (clone $baseQuery)->where('movement_type', 'in')->count(),
            'in_qty' => (int) (clone $baseQuery)->where('movement_type', 'in')->sum('quantity'),
            'out_transactions' => (clone $baseQuery)->where('movement_type', 'out')->count(),
            'out_qty' => (int) (clone $baseQuery)->where('movement_type', 'out')->sum('quantity'),
        ];

        $movements = $baseQuery->latest('scanned_at')->get();

        return view('rooms.logistik.reports.print', [
            'room' => $room,
            'movements' => $movements,
            'summary' => $summary,
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $room = $this->resolveRoom($request, 'logistik');
        $movements = $this->buildReportQuery($request, $room->id)->latest('scanned_at')->get();
        $filename = 'Laporan-Scan-Logistik-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($movements): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'No',
                'No. Referensi Scan',
                'Waktu Scan',
                'Jenis Transaksi',
                'Kode Barang',
                'Kode Barcode',
                'Nama Barang',
                'Kategori',
                'Jumlah (Qty)',
                'Stok Sebelum',
                'Stok Sesudah',
                'Sumber / Tujuan',
                'Pihak Pengantar / Penerima',
                'Metode Scan',
                'Petugas Scan',
                'Keterangan',
            ]);

            foreach ($movements as $idx => $m) {
                fputcsv($handle, [
                    $idx + 1,
                    $this->sanitizeCsvCell($m->reference_no),
                    $m->scanned_at?->format('Y-m-d H:i:s'),
                    $m->movement_type === 'in' ? 'BARANG MASUK' : 'BARANG KELUAR',
                    $this->sanitizeCsvCell($m->item?->code ?? '-'),
                    $this->sanitizeCsvCell($m->item?->barcode ?? '-'),
                    $this->sanitizeCsvCell($m->item?->name ?? '-'),
                    $this->sanitizeCsvCell($m->item?->category?->name ?? '-'),
                    $m->quantity,
                    $m->stock_before,
                    $m->stock_after,
                    $this->sanitizeCsvCell($m->source_destination),
                    $this->sanitizeCsvCell($m->partner_name),
                    strtoupper((string) $m->scan_method),
                    $this->sanitizeCsvCell($m->user?->displayName() ?? 'Sistem'),
                    $this->sanitizeCsvCell($m->notes),
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function destroy(Request $request, LogStockMovement $movement): RedirectResponse
    {
        $room = $this->resolveRoom($request, 'logistik');
        $this->assertRoomOwnership($room, $movement);

        $refNo = $movement->reference_no;
        $movement->delete();

        return back()->with('status', "Catatan transaksi scan {$refNo} berhasil dihapus dari laporan.");
    }

    /**
     * @return Builder<LogStockMovement>
     */
    private function buildReportQuery(Request $request, int $roomId): Builder
    {
        $query = LogStockMovement::query()
            ->with(['item.category', 'user'])
            ->where('room_id', $roomId);

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search): void {
                $q->where('reference_no', 'like', "%{$search}%")
                    ->orWhere('source_destination', 'like', "%{$search}%")
                    ->orWhere('partner_name', 'like', "%{$search}%")
                    ->orWhere('notes', 'like', "%{$search}%")
                    ->orWhereHas('item', function ($iq) use ($search): void {
                        $iq->where('name', 'like', "%{$search}%")
                            ->orWhere('barcode', 'like', "%{$search}%")
                            ->orWhere('code', 'like', "%{$search}%");
                    });
            });
        }

        if ($movementType = $request->input('movement_type')) {
            if (in_array($movementType, ['in', 'out'], true)) {
                $query->where('movement_type', $movementType);
            }
        }

        if ($itemId = $request->integer('item_id')) {
            $query->where('log_item_id', $itemId);
        }

        if ($categoryId = $request->integer('category_id')) {
            $query->whereHas('item', function ($iq) use ($categoryId): void {
                $iq->where('category_id', $categoryId);
            });
        }

        if ($userId = $request->integer('user_id')) {
            $query->where('user_id', $userId);
        }

        if ($startDate = $request->input('start_date')) {
            $query->whereDate('scanned_at', '>=', (string) $startDate);
        }

        if ($endDate = $request->input('end_date')) {
            $query->whereDate('scanned_at', '<=', (string) $endDate);
        }

        return $query;
    }

    private function sanitizeCsvCell(mixed $value): string
    {
        $str = (string) ($value ?? '');
        if ($str !== '' && preg_match('/^[=+\-@\t\r]/', $str) === 1) {
            return "'".$str;
        }

        return $str;
    }
}
