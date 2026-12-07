<?php

declare(strict_types=1);

namespace App\Services\Logistik;

use App\Enums\Logistik\BaDocumentType;
use App\Models\Logistik\LogDocumentSequence;
use App\Models\Logistik\LogSetting;
use Illuminate\Support\Facades\DB;

class DocumentNumberService
{
    /**
     * @var array<int, string>
     */
    private const ROMAN_MONTHS = [
        1 => 'I',
        2 => 'II',
        3 => 'III',
        4 => 'IV',
        5 => 'V',
        6 => 'VI',
        7 => 'VII',
        8 => 'VIII',
        9 => 'IX',
        10 => 'X',
        11 => 'XI',
        12 => 'XII',
    ];

    public function nextSequence(int $roomId, string $type, int $year): int
    {
        return DB::transaction(function () use ($roomId, $type, $year): int {
            $sequence = LogDocumentSequence::query()
                ->where('room_id', $roomId)
                ->where('type', $type)
                ->where('year', $year)
                ->lockForUpdate()
                ->first();

            if ($sequence === null) {
                $sequence = LogDocumentSequence::query()->create([
                    'room_id' => $roomId,
                    'type' => $type,
                    'year' => $year,
                    'last_number' => 0,
                ]);
            }

            $sequence->last_number = $sequence->last_number + 1;
            $sequence->save();

            return $sequence->last_number;
        });
    }

    /**
     * @return array{0: string, 1: int}
     */
    public function nextDocumentNumber(int $roomId, BaDocumentType $type, int $year): array
    {
        $sequence = $this->nextSequence($roomId, $type->value, $year);
        $format = LogSetting::getValue($roomId, 'document_number_format', '{seq}/{prefix}/{month_roman}/{year}')
            ?? '{seq}/{prefix}/{month_roman}/{year}';

        $number = strtr($format, [
            '{seq}' => str_pad((string) $sequence, 3, '0', STR_PAD_LEFT),
            '{prefix}' => $type->prefix(),
            '{month_roman}' => self::ROMAN_MONTHS[(int) now()->month] ?? '',
            '{month}' => str_pad((string) now()->month, 2, '0', STR_PAD_LEFT),
            '{year}' => (string) $year,
        ]);

        return [$number, $sequence];
    }
}
