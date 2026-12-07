<?php

declare(strict_types=1);

namespace App\Services\Logistik;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class EvidenceService
{
    private const MAX_BYTES = 3_000_000;

    /**
     * Simpan foto hasil tangkapan webcam dari data URL base64 ke private storage.
     *
     * @return array{path: string, sha256: string, mime: string, bytes: int}|null
     */
    public function capture(?string $dataUrl): ?array
    {
        if (! $dataUrl || ! preg_match('~^data:(image/(?:jpeg|png));base64,(.+)$~s', trim($dataUrl), $matches)) {
            return null;
        }

        $binary = base64_decode($matches[2], true);

        if ($binary === false || $binary === '' || strlen($binary) > self::MAX_BYTES) {
            return null;
        }

        $mime = $matches[1];
        $extension = $mime === 'image/png' ? 'png' : 'jpg';
        $path = 'rooms/logistik/captures/'.now()->format('Y/m').'/'.Str::uuid().'.'.$extension;

        Storage::disk('local')->put($path, $binary);

        return [
            'path' => $path,
            'sha256' => hash('sha256', $binary),
            'mime' => $mime,
            'bytes' => strlen($binary),
        ];
    }

    public function dataUri(?string $path): ?string
    {
        if (! $path || ! Storage::disk('local')->exists($path)) {
            return null;
        }

        $mime = str_ends_with(strtolower($path), '.png') ? 'image/png' : 'image/jpeg';

        return 'data:'.$mime.';base64,'.base64_encode((string) Storage::disk('local')->get($path));
    }
}
