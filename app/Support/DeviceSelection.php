<?php

namespace App\Support;

use App\Models\Device;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Pemilihan perangkat untuk halaman (Dashboard, Riwayat, Pemberitahuan), satu aturan di satu tempat (D18, T30).
 */
final readonly class DeviceSelection
{
    /** @param Collection<int, Device> $devices */
    private function __construct(
        public Collection $devices,
        public ?Device $device,
    ) {}

    public static function fromRequest(Request $request): self
    {
        // Mulai dari relasi user: perangkat orang lain tidak pernah ikut terambil (anti-IDOR).
        $devices = $request->user()->devices()->orderBy('name')->get();

        // ?device salah atau milik orang lain jatuh diam-diam ke perangkat pertama.
        $device = $devices->firstWhere('id', (int) $request->query('device')) ?? $devices->first();

        return new self($devices, $device);
    }
}