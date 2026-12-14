<?php

namespace App\Services;

use App\Models\MediaStore;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;

final class R2Quota
{
    public const BYTES = 8_000_000_000;

    public const WRITES = 800_000;

    public const READS = 8_000_000;

    public static function reserve(MediaStore $store, ?int $uploadBytes = null): void
    {
        // One persistent ledger per account across all its buckets on this VPS.
        // Reserve before I/O, independently of any Filament transaction rollback.
        $path = Storage::disk('local')->path('r2-usage/'.hash('sha256', strtolower($store->account)).'.json');
        File::ensureDirectoryExists(dirname($path));
        $lock = fopen($path.'.lock', 'c');
        if (! $lock || ! flock($lock, LOCK_EX)) {
            throw new RuntimeException('Cannot lock R2 usage ledger');
        }
        try {
            $data = is_file($path) ? json_decode(File::get($path), true, flags: JSON_THROW_ON_ERROR) : ['bytes' => 0, 'days' => []];
            if (! is_int($data['bytes'] ?? null) || ! is_array($data['days'] ?? null)) {
                throw new RuntimeException('Invalid R2 usage ledger');
            }
            $today = now('UTC')->startOfDay();
            $cutoff = $today->copy()->subDays(31)->toDateString();
            foreach ($data['days'] as $date => $counts) {
                if ($date < $cutoff) {
                    unset($data['days'][$date]);
                }
            }
            $type = $uploadBytes === null ? 'reads' : 'writes';
            $limit = $uploadBytes === null ? self::READS : self::WRITES;
            $bytes = $uploadBytes ?? 0;
            if ($bytes < 0 || $data['bytes'] + $bytes > self::BYTES || array_sum(array_column($data['days'], $type)) >= $limit) {
                throw ValidationException::withMessages(['data' => __('R2 usage limit reached. Cloud operation blocked.')]);
            }
            $data['bytes'] += $bytes;
            $day = $today->toDateString();
            $data['days'][$day][$type] = ($data['days'][$day][$type] ?? 0) + 1;
            // Keep uncertain requests counted even after timeout or deletion.
            $encoded = json_encode($data, JSON_THROW_ON_ERROR);
            if (File::put($path.'.tmp', $encoded) !== strlen($encoded) || ! rename($path.'.tmp', $path)) {
                throw new RuntimeException('Cannot reserve R2 quota');
            }
        } finally {
            fclose($lock);
        }
    }
}
