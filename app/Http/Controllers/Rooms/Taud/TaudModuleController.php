<?php

declare(strict_types=1);

namespace App\Http\Controllers\Rooms\Taud;

use App\Http\Controllers\Concerns\ResolvesCurrentRoom;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TaudModuleController extends Controller
{
    use ResolvesCurrentRoom;

    public function show(Request $request, string $module): View
    {
        $room = $this->resolveRoom($request, 'taud');

        return view('rooms.placeholder-module', [
            'room' => $room,
            'moduleKey' => $module,
            'moduleTitle' => $module === 'surat-menyurat' ? 'Agenda Surat Masuk & Keluar' : 'Disposisi Pimpinan',
        ]);
    }
}
