<?php

declare(strict_types=1);

namespace App\Enums\Logistik;

enum GateScanKind: string
{
    case Kartu = 'kartu';
    case Dokumen = 'dokumen';
    case Barang = 'barang';
    case Wajah = 'wajah';
    case Tolak = 'tolak';

    public function label(): string
    {
        return match ($this) {
            self::Kartu => 'Kartu',
            self::Dokumen => 'Dokumen',
            self::Barang => 'Barang',
            self::Wajah => 'Wajah',
            self::Tolak => 'Tolak',
        };
    }
}
