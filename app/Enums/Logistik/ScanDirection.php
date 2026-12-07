<?php

declare(strict_types=1);

namespace App\Enums\Logistik;

enum ScanDirection: string
{
    case Keluar = 'keluar';
    case Masuk = 'masuk';

    public function label(): string
    {
        return match ($this) {
            self::Keluar => 'Kios Keluar',
            self::Masuk => 'Kios Masuk',
        };
    }

    public function finishDocumentType(): BaDocumentType
    {
        return match ($this) {
            self::Keluar => BaDocumentType::SerahTerima,
            self::Masuk => BaDocumentType::Pengembalian,
        };
    }
}
