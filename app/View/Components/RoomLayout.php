<?php

declare(strict_types=1);

namespace App\View\Components;

use App\Models\Room;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class RoomLayout extends Component
{
    public function __construct(
        public Room $room,
        public ?string $title = null,
        public ?string $header = null,
        public ?string $subheader = null,
    ) {}

    public function render(): View|Closure|string
    {
        return view('layouts.room');
    }
}
