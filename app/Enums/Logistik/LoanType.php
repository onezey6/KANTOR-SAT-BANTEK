<?php

declare(strict_types=1);

namespace App\Enums\Logistik;

enum LoanType: string
{
    case PinjamPakai = 'pinjam_pakai';
    case PiketShift = 'piket_shift';
    case Operasional = 'operasional';

    public function label(): string
    {
        return match ($this) {
            self::PinjamPakai => 'Pinjam Pakai',
            self::PiketShift => 'Piket Shift',
            self::Operasional => 'Operasional',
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
