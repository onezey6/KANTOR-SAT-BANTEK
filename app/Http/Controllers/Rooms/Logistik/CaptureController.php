<?php

declare(strict_types=1);

namespace App\Http\Controllers\Rooms\Logistik;

use App\Http\Controllers\Concerns\ResolvesCurrentRoom;
use App\Http\Controllers\Controller;
use App\Models\Logistik\LogGateScan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CaptureController extends Controller
{
    use ResolvesCurrentRoom;

    public function show(Request $request, LogGateScan $gateScan): StreamedResponse
    {
        $room = $this->resolveRoom($request, 'logistik');
        $this->assertRoomOwnership($room, $gateScan);

        abort_if(
            $gateScan->photo_path === null || ! Storage::disk('local')->exists($gateScan->photo_path),
            404,
            'Foto bukti kios tidak ditemukan.'
        );

        return Storage::disk('local')->response($gateScan->photo_path);
    }
}
