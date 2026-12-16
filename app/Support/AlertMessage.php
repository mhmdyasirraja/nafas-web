<?php

namespace App\Support;

use App\Enums\AlertLevel;
use App\Models\Device;
use Carbon\CarbonInterface;
use InvalidArgumentException;

/** Isi pesan Telegram. Satu tempat, supaya pesan asli dan pratinjau di halaman Pemberitahuan tidak bisa berbeda. */
final class AlertMessage
{
    public static function for(Device $device, AlertLevel $level, float $ppm, CarbonInterface $at): string
    {
        [$icon, $advice] = match ($level) {
            AlertLevel::Bahaya => ['🚨', 'Segera menuju udara segar. Tinggalkan area dan hubungi bantuan darurat bila perlu. Jangan kembali sebelum dinyatakan aman.'],
            AlertLevel::Waspada => ['⚠️', 'Periksa kemungkinan sumber CO. Bila merasa pusing atau mual, segera tinggalkan area.'],
            AlertLevel::Aman => throw new InvalidArgumentException('Pesan Telegram hanya untuk status Waspada atau Bahaya.'),
        };

        $label = ucfirst($level->value);
        $place = filled($device->location) ? "{$device->location} ({$device->name})" : $device->name;
        $time = $at->copy()->timezone('Asia/Jakarta')->locale('id')->translatedFormat('j M Y, H:i').' WIB';

        return implode("\n", [
            "{$icon} nafas. · {$label}",
            'Konsentrasi CO: '.Ppm::format($ppm).' ppm',
            "Lokasi: {$place}",
            "Waktu: {$time}",
            '',
            $advice,
        ]);
    }
}