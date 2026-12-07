<?php

declare(strict_types=1);

namespace App\Http\Controllers\Rooms\Tik;

use App\Http\Controllers\Concerns\ResolvesCurrentRoom;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TikModuleController extends Controller
{
    use ResolvesCurrentRoom;

    public function show(Request $request, string $module): View
    {
        $room = $this->resolveRoom($request, 'tik');

        return view('rooms.placeholder-module', [
            'room' => $room,
            'moduleKey' => $module,
            'moduleTitle' => $module === 'jaringan-radio' ? 'Jaringan & Radio Komando' : 'Inventaris Alkom & Server',
        ]);
    }
}
