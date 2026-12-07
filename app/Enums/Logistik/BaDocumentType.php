<?php

declare(strict_types=1);

namespace App\Enums\Logistik;

enum BaDocumentType: string
{
    case PinjamPakai = 'pinjam_pakai';
    case SerahTerima = 'serah_terima';
    case Pengembalian = 'pengembalian';

    public function label(): string
    {
        return match ($this) {
            self::PinjamPakai => 'BA Pinjam Pakai',
            self::SerahTerima => 'BA Serah Terima',
            self::Pengembalian => 'BA Pengembalian',
        };
    }

    public function title(): string
    {
        return match ($this) {
            self::PinjamPakai => 'BERITA ACARA PINJAM PAKAI BARANG LOGISTIK',
            self::SerahTerima => 'BERITA ACARA SERAH TERIMA BARANG LOGISTIK',
            self::Pengembalian => 'BERITA ACARA PENGEMBALIAN BARANG LOGISTIK',
        };
    }

    public function prefix(): string
    {
        return match ($this) {
            self::PinjamPakai => 'BA-PP',
            self::SerahTerima => 'BA-ST',
            self::Pengembalian => 'BA-PB',
        };
    }
}
