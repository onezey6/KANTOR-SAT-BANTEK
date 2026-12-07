<?php

declare(strict_types=1);

namespace App\Http\Controllers\Rooms\Logistik;

use App\Http\Controllers\Concerns\ResolvesCurrentRoom;
use App\Http\Controllers\Controller;
use App\Models\Logistik\LogBaDocument;
use App\Services\AuditLogger;
use App\Services\Logistik\BeritaAcaraService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BeritaAcaraController extends Controller
{
    use ResolvesCurrentRoom;

    public function __construct(private BeritaAcaraService $documents) {}

    public function show(Request $request, LogBaDocument $baDocument): StreamedResponse
    {
        $room = $this->resolveRoom($request, 'logistik');
        $this->assertRoomOwnership($room, $baDocument);

        if ($baDocument->pdf_path === null || ! Storage::disk('local')->exists($baDocument->pdf_path)) {
            $this->documents->regenerate($baDocument);
            $baDocument->refresh();
        }

        abort_if(
            $baDocument->pdf_path === null || ! Storage::disk('local')->exists($baDocument->pdf_path),
            404,
            'PDF Berita Acara tidak ditemukan.'
        );

        AuditLogger::log(
            action: 'download',
            tableName: 'log_ba_documents',
            recordId: $baDocument->id,
            description: sprintf('Mengunduh %s nomor %s', $baDocument->type->label(), $baDocument->number),
            roomId: $room->id,
        );

        $fileName = str_replace(['/', '\\'], '-', $baDocument->number).'.pdf';

        return Storage::disk('local')->response($baDocument->pdf_path, $fileName, [
            'Content-Type' => 'application/pdf',
        ]);
    }
}
