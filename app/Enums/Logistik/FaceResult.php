<?php

declare(strict_types=1);

namespace App\Enums\Logistik;

enum FaceResult: string
{
    case Match = 'match';
    case Mismatch = 'mismatch';
    case Unknown = 'unknown';
    case Unenrolled = 'unenrolled';
    case Override = 'override';

    public function label(): string
    {
        return match ($this) {
            self::Match => 'Cocok',
            self::Mismatch => 'Berbeda',
            self::Unknown => 'Tidak Terdeteksi',
            self::Unenrolled => 'Belum Terdaftar',
            self::Override => 'Override Operator',
        };
    }

    public function blocks(): bool
    {
        return $this === self::Mismatch;
    }

    public function badgeTone(): string
    {
        return match ($this) {
            self::Match => 'emerald',
            self::Mismatch => 'rose',
            self::Unknown, self::Unenrolled, self::Override => 'amber',
        };
    }
}
