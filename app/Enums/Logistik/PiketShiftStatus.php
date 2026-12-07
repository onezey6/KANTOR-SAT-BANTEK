<?php

declare(strict_types=1);

namespace App\Enums\Logistik;

enum PiketShiftStatus: string
{
    case Buka = 'buka';
    case Tutup = 'tutup';

    public function label(): string
    {
        return match ($this) {
            self::Buka => 'Berjalan',
            self::Tutup => 'Ditutup',
        };
    }
}
