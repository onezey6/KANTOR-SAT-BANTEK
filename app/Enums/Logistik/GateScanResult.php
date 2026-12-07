<?php

declare(strict_types=1);

namespace App\Enums\Logistik;

enum GateScanResult: string
{
    case Ok = 'ok';
    case Peringatan = 'peringatan';
    case Gagal = 'gagal';

    public function label(): string
    {
        return match ($this) {
            self::Ok => 'OK',
            self::Peringatan => 'Peringatan',
            self::Gagal => 'Gagal',
        };
    }

    public function badgeTone(): string
    {
        return match ($this) {
            self::Ok => 'emerald',
            self::Peringatan => 'amber',
            self::Gagal => 'rose',
        };
    }
}
