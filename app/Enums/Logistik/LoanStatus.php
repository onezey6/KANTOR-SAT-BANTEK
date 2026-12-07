<?php

declare(strict_types=1);

namespace App\Enums\Logistik;

enum LoanStatus: string
{
    case Diajukan = 'diajukan';
    case Disetujui = 'disetujui';
    case Ditolak = 'ditolak';
    case Dipinjam = 'dipinjam';
    case Selesai = 'selesai';
    case Terlambat = 'terlambat';
    case Dibatalkan = 'dibatalkan';

    public function label(): string
    {
        return match ($this) {
            self::Diajukan => 'Diajukan',
            self::Disetujui => 'Disetujui',
            self::Ditolak => 'Ditolak',
            self::Dipinjam => 'Dipinjam',
            self::Selesai => 'Selesai',
            self::Terlambat => 'Terlambat',
            self::Dibatalkan => 'Dibatalkan',
        };
    }

    public function badgeTone(): string
    {
        return match ($this) {
            self::Diajukan => 'amber',
            self::Disetujui, self::Dipinjam => 'cyan',
            self::Selesai => 'emerald',
            self::Ditolak, self::Terlambat, self::Dibatalkan => 'rose',
        };
    }
}
