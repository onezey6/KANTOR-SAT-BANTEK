<?php

declare(strict_types=1);

namespace App\Services\Logistik;

use App\Enums\Logistik\FaceResult;
use App\Models\Logistik\LogSetting;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class FaceService
{
    public const DESCRIPTOR_LENGTH = 128;

    private const MAX_PHOTO_BYTES = 3_000_000;

    public function threshold(int $roomId): float
    {
        $value = (float) (LogSetting::getValue($roomId, 'face_match_threshold', '0.60') ?? '0.60');

        return max(0.20, min(0.95, $value));
    }

    /**
     * @param  array<int, mixed>|null  $descriptor
     * @return array{result: FaceResult, distance: ?float, score: ?float, threshold: float, message: string}
     */
    public function analyze(int $roomId, User $user, ?array $descriptor): array
    {
        $threshold = $this->threshold($roomId);
        $normalized = $this->normalize($descriptor);

        if ($normalized === null) {
            return [
                'result' => FaceResult::Unknown,
                'distance' => null,
                'score' => null,
                'threshold' => $threshold,
                'message' => 'Wajah tidak terdeteksi — verifikasi manual.',
            ];
        }

        if (! $user->hasFace()) {
            return [
                'result' => FaceResult::Unenrolled,
                'distance' => null,
                'score' => null,
                'threshold' => $threshold,
                'message' => 'Wajah belum terdaftar — verifikasi manual.',
            ];
        }

        /** @var array<int, float> $reference */
        $reference = $user->face_descriptor;
        $distance = $this->distance($normalized, $reference);
        $score = $this->score($distance, $threshold);
        $result = $distance <= $threshold ? FaceResult::Match : FaceResult::Mismatch;

        $message = $result === FaceResult::Match
            ? sprintf('Wajah cocok (jarak %.3f, skor %.1f%%).', $distance, $score)
            : sprintf('Wajah berbeda (jarak %.3f melebihi batas %.2f, skor %.1f%%).', $distance, $threshold, $score);

        return [
            'result' => $result,
            'distance' => $distance,
            'score' => $score,
            'threshold' => $threshold,
            'message' => $message,
        ];
    }

    /**
     * @param  array<int, mixed>  $descriptor
     */
    public function storeReference(int $roomId, User $user, array $descriptor, ?string $photoData): void
    {
        $normalized = $this->normalize($descriptor);

        if ($normalized === null) {
            throw ValidationException::withMessages([
                'descriptor' => 'Data wajah tidak valid. Ulangi pengambilan wajah.',
            ]);
        }

        $path = $this->storePhoto($user, $photoData) ?? $user->face_photo_path;

        if ($path !== $user->face_photo_path && $user->face_photo_path) {
            Storage::disk('local')->delete($user->face_photo_path);
        }

        $user->update([
            'face_descriptor' => $normalized,
            'face_photo_path' => $path,
            'face_enrolled_at' => now(),
        ]);

        AuditLogger::log(
            action: 'enroll_face',
            tableName: 'users',
            recordId: $user->id,
            description: sprintf('Mendaftarkan data biometrik wajah untuk %s (%s)', $user->displayName(), $user->username),
            roomId: $roomId,
        );
    }

    public function clearReference(int $roomId, User $user): void
    {
        if ($user->face_photo_path) {
            Storage::disk('local')->delete($user->face_photo_path);
        }

        $user->update([
            'face_descriptor' => null,
            'face_photo_path' => null,
            'face_enrolled_at' => null,
        ]);

        AuditLogger::log(
            action: 'clear_face',
            tableName: 'users',
            recordId: $user->id,
            description: sprintf('Menghapus data biometrik wajah milik %s (%s)', $user->displayName(), $user->username),
            roomId: $roomId,
        );
    }

    /**
     * @param  array<int, mixed>|null  $descriptor
     * @return array<int, float>|null
     */
    public function normalize(?array $descriptor): ?array
    {
        if (! is_array($descriptor) || count($descriptor) !== self::DESCRIPTOR_LENGTH) {
            return null;
        }

        $values = [];

        foreach ($descriptor as $value) {
            if (! is_numeric($value)) {
                return null;
            }

            $float = (float) $value;

            if (! is_finite($float) || abs($float) > 10) {
                return null;
            }

            $values[] = $float;
        }

        return $values;
    }

    /**
     * @param  array<int, float>  $a
     * @param  array<int, float>  $b
     */
    public function distance(array $a, array $b): float
    {
        $sum = 0.0;

        foreach ($a as $index => $value) {
            $diff = $value - ($b[$index] ?? 0.0);
            $sum += $diff * $diff;
        }

        return sqrt($sum);
    }

    public function score(float $distance, ?float $threshold = null): float
    {
        $threshold ??= 0.60;
        $limit = max(0.0001, $threshold * 2);

        return round(max(0.0, min(1.0, 1 - ($distance / $limit))) * 100, 2);
    }

    private function storePhoto(User $user, ?string $photoData): ?string
    {
        if (! $photoData || ! preg_match('~^data:(image/(?:jpeg|png));base64,(.+)$~s', trim($photoData), $matches)) {
            return null;
        }

        $binary = base64_decode($matches[2], true);

        if ($binary === false || $binary === '' || strlen($binary) > self::MAX_PHOTO_BYTES) {
            return null;
        }

        $extension = $matches[1] === 'image/png' ? 'png' : 'jpg';
        $path = 'rooms/logistik/faces/'.$user->id.'/'.Str::uuid().'.'.$extension;

        Storage::disk('local')->put($path, $binary);

        return $path;
    }
}
