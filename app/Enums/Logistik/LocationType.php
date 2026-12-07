<?php

declare(strict_types=1);

namespace App\Enums\Logistik;

enum LocationType: string
{
    case Gudang = 'gudang';
    case Garasi = 'garasi';
    case Ruang = 'ruang';
    case Luar = 'luar';

    public function label(): string
    {
        return match ($this) {
            self::Gudang => 'Gudang',
            self::Garasi => 'Garasi',
            self::Ruang => 'Ruang',
            self::Luar => 'Area Luar',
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
