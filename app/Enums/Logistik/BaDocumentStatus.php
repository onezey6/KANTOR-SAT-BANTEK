<?php

declare(strict_types=1);

namespace App\Enums\Logistik;

enum BaDocumentStatus: string
{
    case Draft = 'draft';
    case Terbit = 'terbit';
    case Ditandatangani = 'ditandatangani';
    case Dibatalkan = 'dibatalkan';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Terbit => 'Terbit',
            self::Ditandatangani => 'Ditandatangani',
            self::Dibatalkan => 'Dibatalkan',
        };
    }
}
