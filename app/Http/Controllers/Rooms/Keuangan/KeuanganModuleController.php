<?php

declare(strict_types=1);

namespace App\Http\Controllers\Rooms\Keuangan;

use App\Http\Controllers\Concerns\ResolvesCurrentRoom;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KeuanganModuleController extends Controller
{
    use ResolvesCurrentRoom;

    public function show(Request $request, string $module): View
    {
        $room = $this->resolveRoom($request, 'keuangan');

        return view('rooms.placeholder-module', [
            'room' => $room,
            'moduleKey' => $module,
            'moduleTitle' => $module === 'perwabkeu' ? 'Perwabkeu & Pencairan' : 'Buku Kas & Tunkin',
        ]);
    }
}
