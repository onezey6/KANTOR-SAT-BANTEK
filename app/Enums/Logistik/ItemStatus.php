<?php

declare(strict_types=1);

namespace App\Enums\Logistik;

enum ItemStatus: string
{
    case Tersedia = 'tersedia';
    case Dipinjam = 'dipinjam';
    case Diservis = 'diservis';
    case Dihapuskan = 'dihapuskan';

    public function label(): string
    {
        return match ($this) {
            self::Tersedia => 'Tersedia',
            self::Dipinjam => 'Dipinjam',
            self::Diservis => 'Diservis',
            self::Dihapuskan => 'Dihapuskan',
        };
    }

    public function badgeTone(): string
    {
        return match ($this) {
            self::Tersedia => 'emerald',
            self::Dipinjam => 'cyan',
            self::Diservis => 'amber',
            self::Dihapuskan => 'rose',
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
