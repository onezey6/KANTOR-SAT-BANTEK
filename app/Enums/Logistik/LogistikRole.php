<?php

declare(strict_types=1);

namespace App\Enums\Logistik;

enum LogistikRole: string
{
    case Admin = 'admin';
    case PetugasGudang = 'petugas_gudang';
    case PetugasPiket = 'petugas_piket';
    case Pimpinan = 'pimpinan';
    case Peminjam = 'peminjam';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin Logistik',
            self::PetugasGudang => 'Petugas Gudang',
            self::PetugasPiket => 'Petugas Piket',
            self::Pimpinan => 'Pimpinan',
            self::Peminjam => 'Peminjam',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $out = [];
        foreach (self::cases() as $case) {
            $out[$case->value] = $case->label();
        }

        return $out;
    }
}
