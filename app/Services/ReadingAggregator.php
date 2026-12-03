<?php

namespace App\Services;

use App\Enums\AlertLevel;
use App\Enums\HistoryRange;
use App\Models\Device;
use App\Models\SensorReading;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class ReadingAggregator
{
    /**
     * Puncak CO (MAX) dan status paling parah per bucket waktu untuk satu perangkat.
     * Bucket yang hanya berisi pembacaan tidak valid: ppm dan level null (bukan 0).
     * Bucket tanpa baris sama sekali tidak muncul (perangkat offline = celah).
     *
     * @return list<array{t: string, ppm: float|null, level: string|null}>
     */
    public function aggregate(Device $device, HistoryRange $range, ?CarbonImmutable $now = null): array
    {
        $now ??= CarbonImmutable::now();
        $from = $now->subSeconds($range->windowSeconds());

        // Aman diinterpolasi: semua nilai berasal dari enum, bukan dari request.
        $size = $range->bucketSeconds();

        $bucketSql = match (DB::connection()->getDriverName()) {
            'sqlite' => "(CAST(strftime('%s', recorded_at) AS INTEGER) / {$size}) * {$size}",
            default => "FLOOR(UNIX_TIMESTAMP(recorded_at) / {$size}) * {$size}",
        };

        // Bobot numerik, bukan MAX(string): urutan abjad 'bahaya' < 'waspada'.
        $severitySql = collect(AlertLevel::cases())
            ->map(fn(AlertLevel $level) => "WHEN '{$level->value}' THEN {$level->severity()}")
            ->implode(' ');

        return SensorReading::query()
            ->where('device_id', $device->id)
            ->whereBetween('recorded_at', [$from, $now])
            ->selectRaw("{$bucketSql} AS bucket, MAX(co_ppm) AS ppm, MAX(CASE status_level {$severitySql} ELSE 0 END) AS severity")
            ->groupBy('bucket')
            ->orderBy('bucket')
            ->get()
            ->map(fn($row) => [
                't' => CarbonImmutable::createFromTimestampUTC((int) $row->bucket)->toIso8601String(),
                'ppm' => $row->ppm === null ? null : round((float) $row->ppm, 2),
                'level' => AlertLevel::fromSeverity((int) $row->severity)?->value,
            ])
            ->all();
    }
}