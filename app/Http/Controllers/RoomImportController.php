<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\Logistik\ItemCondition;
use App\Enums\Logistik\ItemStatus;
use App\Models\Logistik\LogCategory;
use App\Models\Logistik\LogItem;
use App\Models\Room;
use App\Models\RoomActivity;
use App\Models\RoomImportBatch;
use App\Models\RoomImportRow;
use App\Services\AuditLogger;
use App\Services\Import\TabularFileParser;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class RoomImportController extends Controller
{
    public function index(Request $request, Room $room): View
    {
        $batches = RoomImportBatch::query()
            ->with('user:id,name,username')
            ->where('room_id', $room->id)
            ->latest()
            ->paginate(12);

        $preview = $request->session()->get($this->previewSessionKey($room->id));

        return view('rooms.import.index', [
            'room' => $room,
            'batches' => $batches,
            'preview' => $preview,
        ]);
    }

    public function template(Request $request, Room $room): StreamedResponse
    {
        $type = $request->string('type', 'general')->toString();

        if ($type === 'logistik_items' && $room->slug === 'logistik') {
            $headers = ['kode', 'barcode', 'nama_barang', 'kategori', 'merek', 'kondisi', 'stok', 'min_stok', 'catatan'];
            $sample = [
                ['BRG-IMP-001', 'BC-IMP-001', 'Radio HT Motorola GP338', 'Alkom', 'Motorola', 'baik', '5', '1', 'Contoh data import'],
            ];
            $filename = 'template-import-logistik-barang.csv';
        } elseif ($type === 'activities') {
            $headers = ['judul', 'tanggal', 'penanggung_jawab', 'status', 'deskripsi'];
            $sample = [
                ['Rapat Koordinasi Bulanan', now()->toDateString(), 'Admin '.$room->name, 'planned', 'Contoh kegiatan ruangan'],
            ];
            $filename = 'template-import-kegiatan-'.$room->slug.'.csv';
        } else {
            $headers = ['no', 'nama_item_atau_uraian', 'kategori', 'jumlah', 'satuan', 'keterangan'];
            $sample = [
                ['1', 'Contoh Data 1 '.$room->code, 'Umum', '10', 'Unit', 'Siap disesuaikan dengan kolom Excel/Word Anda'],
            ];
            $filename = 'template-import-'.$room->slug.'.csv';
        }

        return response()->streamDownload(function () use ($headers, $sample): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, $headers);
            foreach ($sample as $row) {
                fputcsv($handle, $row);
            }
            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function preview(Request $request, Room $room, TabularFileParser $parser): RedirectResponse
    {
        $allowedTargets = ['general', 'activities'];
        if ($room->slug === 'logistik') {
            $allowedTargets[] = 'logistik_items';
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'target_module' => ['required', 'in:'.implode(',', $allowedTargets)],
            'file' => ['required', 'file', 'mimes:xlsx,csv,txt,docx', 'max:10240'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'file.mimes' => 'Format file harus .xlsx (Excel), .csv, atau .docx (tabel Word).',
        ]);

        try {
            $parsed = $parser->parse($request->file('file'));
        } catch (Throwable $e) {
            return back()
                ->withInput()
                ->withErrors(['file' => $e->getMessage()]);
        }

        $request->session()->put($this->previewSessionKey($room->id), [
            'title' => trim($validated['title']),
            'target_module' => $validated['target_module'],
            'notes' => $validated['notes'] ?? null,
            'original_filename' => $request->file('file')->getClientOriginalName(),
            'file_type' => $parsed['file_type'],
            'headers' => $parsed['headers'],
            'rows' => $parsed['rows'],
        ]);

        return redirect()
            ->route('rooms.import.index', $room->slug)
            ->with('status', sprintf('Preview siap: %d baris data berhasil dibaca dari %s. Klik "Simpan ke Database" untuk menyimpan.', count($parsed['rows']), $request->file('file')->getClientOriginalName()));
    }

    public function commit(Request $request, Room $room): RedirectResponse
    {
        $preview = $request->session()->get($this->previewSessionKey($room->id));

        if (! is_array($preview) || empty($preview['rows'])) {
            return redirect()
                ->route('rooms.import.index', $room->slug)
                ->withErrors(['file' => 'Sesi preview import kosong atau sudah kedaluwarsa. Silakan unggah ulang file.']);
        }

        $userId = $request->user()?->id;
        $target = (string) ($preview['target_module'] ?? 'general');
        $headers = $preview['headers'];
        $rows = $preview['rows'];

        $summaryNote = DB::transaction(function () use ($room, $userId, $preview, $target, $headers, $rows): string {
            $batch = RoomImportBatch::query()->create([
                'room_id' => $room->id,
                'user_id' => $userId,
                'title' => $preview['title'],
                'original_filename' => $preview['original_filename'],
                'file_type' => $preview['file_type'],
                'target_module' => $target,
                'headers' => $headers,
                'row_count' => count($rows),
                'notes' => $preview['notes'] ?? null,
            ]);

            foreach ($rows as $idx => $rowData) {
                RoomImportRow::query()->create([
                    'batch_id' => $batch->id,
                    'room_id' => $room->id,
                    'row_index' => $idx + 1,
                    'data' => $rowData,
                ]);
            }

            if ($target === 'activities') {
                $inserted = $this->syncToActivities($room->id, $userId, $rows);

                return "Batch tersimpan + {$inserted} baris masuk ke modul Kegiatan Ruangan.";
            }

            if ($target === 'logistik_items' && $room->slug === 'logistik') {
                $inserted = $this->syncToLogistikItems($room->id, $rows);

                return "Batch tersimpan + {$inserted} barang masuk/diperbarui di Inventaris Logistik.";
            }

            return count($rows).' baris data tersimpan ke Tabel Data Ruangan.';
        });

        $request->session()->forget($this->previewSessionKey($room->id));

        AuditLogger::log(
            action: 'create',
            tableName: 'room_import_batches',
            recordId: null,
            description: sprintf('Import %s (%d baris) ke %s [%s]', $preview['original_filename'], count($rows), $room->name, $target),
            roomId: $room->id,
        );

        return redirect()
            ->route('rooms.import.index', $room->slug)
            ->with('status', "Import berhasil! {$summaryNote}");
    }

    public function cancelPreview(Request $request, Room $room): RedirectResponse
    {
        $request->session()->forget($this->previewSessionKey($room->id));

        return redirect()
            ->route('rooms.import.index', $room->slug)
            ->with('status', 'Preview import dibatalkan.');
    }

    public function show(Request $request, Room $room, RoomImportBatch $batch): View
    {
        abort_unless($batch->room_id === $room->id, 403);

        $search = $request->string('q')->trim()->toString();

        $rows = RoomImportRow::query()
            ->where('batch_id', $batch->id)
            ->where('room_id', $room->id)
            ->when($search !== '', function ($q) use ($search): void {
                $q->where('data', 'like', "%{$search}%");
            })
            ->orderBy('row_index')
            ->paginate(25)
            ->withQueryString();

        return view('rooms.import.show', [
            'room' => $room,
            'batch' => $batch,
            'rows' => $rows,
            'search' => $search,
        ]);
    }

    public function export(Room $room, RoomImportBatch $batch): StreamedResponse
    {
        abort_unless($batch->room_id === $room->id, 403);

        $headers = $batch->headers ?? [];
        $rows = $batch->rows()->get();
        $filename = Str::slug($batch->title).'-'.now()->format('Ymd').'.csv';

        return response()->streamDownload(function () use ($headers, $rows): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, $headers);
            foreach ($rows as $row) {
                $line = [];
                $data = $row->data ?? [];
                foreach ($headers as $h) {
                    $val = (string) ($data[$h] ?? '');
                    if ($val !== '' && preg_match('/^[=+\-@\t\r]/', $val) === 1) {
                        $val = "'".$val;
                    }
                    $line[] = $val;
                }
                fputcsv($handle, $line);
            }
            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function destroy(Room $room, RoomImportBatch $batch): RedirectResponse
    {
        abort_unless($batch->room_id === $room->id, 403);

        $title = $batch->title;
        $batch->delete();

        return redirect()
            ->route('rooms.import.index', $room->slug)
            ->with('status', "Data import \"{$title}\" berhasil dihapus.");
    }

    private function previewSessionKey(int $roomId): string
    {
        return 'room_import_preview_'.$roomId;
    }

    /**
     * @param  list<array<string, string>>  $rows
     */
    private function syncToActivities(int $roomId, ?int $userId, array $rows): int
    {
        $count = 0;
        foreach ($rows as $row) {
            $title = $this->pickColumn($row, ['judul', 'title', 'nama_kegiatan', 'kegiatan', 'uraian']);
            if ($title === '') {
                continue;
            }

            $rawDate = $this->pickColumn($row, ['tanggal', 'date', 'waktu', 'activity_date']);
            try {
                $date = $rawDate !== '' ? Carbon::parse($rawDate)->toDateString() : now()->toDateString();
            } catch (Throwable) {
                $date = now()->toDateString();
            }

            $rawStatus = strtolower($this->pickColumn($row, ['status']));
            $status = in_array($rawStatus, ['planned', 'ongoing', 'completed', 'cancelled'], true)
                ? $rawStatus
                : 'planned';

            RoomActivity::query()->create([
                'room_id' => $roomId,
                'user_id' => $userId,
                'title' => Str::limit($title, 180, ''),
                'activity_date' => $date,
                'pic_name' => $this->pickColumn($row, ['penanggung_jawab', 'pic', 'pic_name', 'pelaksana']) ?: '-',
                'status' => $status,
                'description' => $this->pickColumn($row, ['deskripsi', 'description', 'keterangan', 'catatan']) ?: null,
            ]);
            $count++;
        }

        return $count;
    }

    /**
     * @param  list<array<string, string>>  $rows
     */
    private function syncToLogistikItems(int $roomId, array $rows): int
    {
        $count = 0;
        $defaultCategory = LogCategory::query()->firstOrCreate(
            ['room_id' => $roomId, 'code' => 'UMUM'],
            ['name' => 'Perlengkapan Umum', 'is_serialized' => false, 'needs_maintenance' => false]
        );

        foreach ($rows as $idx => $row) {
            $name = $this->pickColumn($row, ['nama_barang', 'nama', 'name', 'barang', 'uraian', 'nama_item_atau_uraian']);
            if ($name === '') {
                continue;
            }

            $catName = $this->pickColumn($row, ['kategori', 'category', 'jenis']);
            $category = $defaultCategory;
            if ($catName !== '') {
                $catCode = strtoupper(Str::substr(Str::slug($catName, ''), 0, 12) ?: 'CAT');
                $category = LogCategory::query()->firstOrCreate(
                    ['room_id' => $roomId, 'name' => $catName],
                    ['code' => $catCode, 'is_serialized' => false, 'needs_maintenance' => false]
                );
            }

            $rawCode = $this->pickColumn($row, ['kode', 'code', 'kode_barang']);
            $code = $rawCode !== '' ? Str::upper(Str::limit($rawCode, 40, '')) : sprintf('IMP-%s-%03d', now()->format('ymd'), $idx + 1);
            $rawBarcode = $this->pickColumn($row, ['barcode', 'kode_barcode']);
            $barcode = $rawBarcode !== '' ? Str::limit($rawBarcode, 60, '') : 'BC-'.$code;

            $rawCond = strtolower($this->pickColumn($row, ['kondisi', 'condition']));
            $condition = match ($rawCond) {
                'rusak ringan', 'rusak_ringan' => ItemCondition::RusakRingan->value,
                'rusak berat', 'rusak_berat' => ItemCondition::RusakBerat->value,
                default => ItemCondition::Baik->value,
            };

            $qty = max(0, (int) preg_replace('/[^0-9]/', '', $this->pickColumn($row, ['stok', 'qty', 'jumlah', 'quantity'])));
            $minQty = max(0, (int) preg_replace('/[^0-9]/', '', $this->pickColumn($row, ['min_stok', 'min_quantity', 'stok_minimal'])));

            LogItem::query()->updateOrCreate(
                ['room_id' => $roomId, 'code' => $code],
                [
                    'category_id' => $category->id,
                    'barcode' => $barcode,
                    'name' => Str::limit($name, 180, ''),
                    'brand' => $this->pickColumn($row, ['merek', 'brand']) ?: null,
                    'condition' => $condition,
                    'status' => $qty > 0 ? ItemStatus::Tersedia->value : ItemStatus::Dipinjam->value,
                    'quantity' => $qty > 0 ? $qty : 1,
                    'min_quantity' => $minQty,
                    'notes' => $this->pickColumn($row, ['catatan', 'keterangan', 'notes']) ?: null,
                ]
            );
            $count++;
        }

        return $count;
    }

    /**
     * @param  array<string, string>  $row
     * @param  list<string>  $candidates
     */
    private function pickColumn(array $row, array $candidates): string
    {
        $normalized = [];
        foreach ($row as $k => $v) {
            $normalized[Str::slug($k, '_')] = trim((string) $v);
        }

        foreach ($candidates as $key) {
            $slugKey = Str::slug($key, '_');
            if (isset($normalized[$slugKey]) && $normalized[$slugKey] !== '') {
                return $normalized[$slugKey];
            }
        }

        return '';
    }
}
