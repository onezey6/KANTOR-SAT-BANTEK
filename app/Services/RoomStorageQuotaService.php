<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Room;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class RoomStorageQuotaService
{
    public const TOTAL_SERVER_CAPACITY_GB = 1024;

    /**
     * Default per-room quota allocation (in GB) out of 1 TB (1024 GB).
     *
     * @var array<string, int>
     */
    public const DEFAULT_QUOTAS_GB = [
        'pid' => 450,
        'logistik' => 150,
        'ops' => 100,
        'perencanaan' => 80,
        'sdm' => 70,
        'provost' => 35,
        'keuangan' => 25,
        'taud' => 25,
        'tik' => 25,
        'yanma' => 25,
    ];

    public function defaultQuotaGb(string $slug): int
    {
        return self::DEFAULT_QUOTAS_GB[$slug] ?? 25;
    }

    public function quotaGbFor(Room $room): int
    {
        $configured = (int) ($room->storage_quota_gb ?? 0);

        return $configured > 0 ? $configured : $this->defaultQuotaGb($room->slug);
    }

    public function forget(Room $room): void
    {
        Cache::forget($this->cacheKey($room->id));
    }

    public function usedBytes(Room $room): int
    {
        return (int) Cache::remember($this->cacheKey($room->id), now()->addSeconds(60), function () use ($room): int {
            $bytes = 0;

            $bytes += $this->directorySize('local', "rooms/{$room->slug}");
            $bytes += $this->directorySize('public', "rooms/{$room->slug}");

            if ($room->slug === 'logistik') {
                $bytes += $this->directorySize('public', 'items');
            }

            return $bytes;
        });
    }

    /**
     * @return array{
     *     used_bytes: int,
     *     quota_bytes: int,
     *     quota_gb: int,
     *     percent: float,
     *     used_label: string,
     *     quota_label: string,
     *     remaining_label: string,
     *     is_warning: bool,
     *     is_full: bool
     * }
     */
    public function usage(Room $room): array
    {
        $quotaGb = $this->quotaGbFor($room);
        $quotaBytes = $quotaGb * 1024 * 1024 * 1024;
        $usedBytes = $this->usedBytes($room);
        $remainingBytes = max(0, $quotaBytes - $usedBytes);
        $percent = $quotaBytes > 0 ? min(100.0, round(($usedBytes / $quotaBytes) * 100, 2)) : 0.0;

        return [
            'used_bytes' => $usedBytes,
            'quota_bytes' => $quotaBytes,
            'quota_gb' => $quotaGb,
            'percent' => $percent,
            'used_label' => $this->formatBytes($usedBytes),
            'quota_label' => $quotaGb.' GB',
            'remaining_label' => $this->formatBytes($remainingBytes),
            'is_warning' => $percent >= 80.0 && $percent < 95.0,
            'is_full' => $usedBytes >= $quotaBytes,
        ];
    }

    /**
     * Throw a validation exception if uploading incomingBytes would exceed the room quota.
     */
    public function ensureCanStore(Room $room, int $incomingBytes, string $field = 'file'): void
    {
        if ($incomingBytes <= 0) {
            return;
        }

        $quotaGb = $this->quotaGbFor($room);
        $quotaBytes = $quotaGb * 1024 * 1024 * 1024;
        $usedBytes = $this->usedBytes($room);

        if (($usedBytes + $incomingBytes) > $quotaBytes) {
            throw ValidationException::withMessages([
                $field => sprintf(
                    'Kuota penyimpanan %s penuh (%s / %d GB). Hubungi Super Admin untuk menambah kuota atau hapus berkas lama.',
                    $room->name,
                    $this->formatBytes($usedBytes),
                    $quotaGb
                ),
            ]);
        }
    }

    /**
     * @param  Collection<int, Room>  $rooms
     * @return array<int, array<string, mixed>>
     */
    public function allRoomsUsage(Collection $rooms): array
    {
        $map = [];
        foreach ($rooms as $room) {
            $map[$room->id] = $this->usage($room);
        }

        return $map;
    }

    public function formatBytes(int $bytes): string
    {
        if ($bytes >= 1073741824) {
            return number_format($bytes / 1073741824, 2, ',', '.').' GB';
        }
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 1, ',', '.').' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 0, ',', '.').' KB';
        }

        return $bytes.' B';
    }

    private function directorySize(string $disk, string $path): int
    {
        $storage = Storage::disk($disk);
        if (! $storage->exists($path)) {
            return 0;
        }

        $total = 0;
        foreach ($storage->allFiles($path) as $file) {
            try {
                $total += (int) $storage->size($file);
            } catch (\Throwable) {
                // Skip unreadable/temporary file
            }
        }

        return $total;
    }

    private function cacheKey(int $roomId): string
    {
        return "room_storage_used_bytes_{$roomId}";
    }
}
