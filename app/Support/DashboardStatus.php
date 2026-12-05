<?php

namespace App\Support;

use App\Enums\AlertLevel;

/**
 * Semua yang berbeda antar kondisi dashboard (Aman/Waspada/Bahaya) ada di sini,
 * supaya view cukup satu dan tidak penuh @if per level.
 */
final readonly class DashboardStatus
{
    private function __construct(
        public ?AlertLevel $level,
        public string $label,
        public string $bannerTitle,
        public string $bannerMessage,
        public string $headline,
        public string $description,
    ) {}

    public static function for(?AlertLevel $level): self
    {
        return match ($level) {
            AlertLevel::Aman => new self(
                level: $level,
                label: 'Aman',
                bannerTitle: 'Pemantauan aktif, kondisi terpantau aman',
                bannerMessage: 'Tidak ada alarm aktif dari perangkat. Tetap pastikan sirkulasi udara kabin dan knalpot dalam kondisi baik.',
                headline: 'Udara dalam pemantauan',
                description: 'Status Aman dilaporkan perangkat. Angka ini bukan jaminan keselamatan area.',
            ),
            AlertLevel::Waspada => new self(
                level: $level,
                label: 'Waspada',
                bannerTitle: 'Waspada — kadar CO meningkat',
                bannerMessage: 'Periksa kemungkinan sumber CO. Bila merasa pusing atau mual, segera tinggalkan area.',
                headline: 'Perlu perhatian Anda',
                description: 'Status mengikuti konfigurasi perangkat. Perhatikan tren dan kondisi di sekitar Anda.',
            ),
            AlertLevel::Bahaya => new self(
                level: $level,
                label: 'Bahaya',
                bannerTitle: 'Bahaya — segera menuju udara segar',
                bannerMessage: 'Tinggalkan area dan hubungi bantuan darurat bila perlu. Jangan kembali sebelum dinyatakan aman.',
                headline: 'Alarm perangkat aktif',
                description: 'Perangkat berada dalam status alarm. Utamakan evakuasi dari area.',
            ),
            null => new self(
                level: null,
                label: 'Belum ada data',
                bannerTitle: 'Belum ada pembacaan',
                bannerMessage: 'Perangkat belum mengirim data. Nyalakan perangkat dan pastikan WiFi terhubung.',
                headline: 'Menunggu data',
                description: 'Angka akan tampil setelah perangkat mengirim pembacaan pertama.',
            ),
        };
    }

     public function ledLabel(): string
    {
        return match ($this->level) {
            AlertLevel::Aman => 'Hijau · menyala',
            AlertLevel::Waspada => 'Kuning · menyala',
            AlertLevel::Bahaya => 'Merah · menyala',
            null => 'Tidak diketahui',
        };
    }

    public function buzzerLabel(): string
    {
        return $this->level === AlertLevel::Bahaya ? 'Berbunyi' : 'Tidak berbunyi';
    }

        /**
     * Kelas Tailwind per bagian kartu.
     *
     * @return array{banner: string, text: string, ring: string}
     */
    public function tone(): array
    {
        return match ($this->level) {
            AlertLevel::Aman => [
                'banner' => 'border-status-aman/20 bg-status-aman/10 text-status-aman',
                'text' => 'text-status-aman',
                'ring' => 'stroke-status-aman',
            ],
            AlertLevel::Waspada => [
                'banner' => 'border-status-waspada/20 bg-status-waspada/10 text-status-waspada',
                'text' => 'text-status-waspada',
                'ring' => 'stroke-status-waspada',
            ],
            AlertLevel::Bahaya => [
                'banner' => 'border-status-bahaya/20 bg-status-bahaya/10 text-status-bahaya',
                'text' => 'text-status-bahaya',
                'ring' => 'stroke-status-bahaya',
            ],
            null => [
                'banner' => 'border-gray-200 bg-gray-100 text-gray-600',
                'text' => 'text-gray-500',
                'ring' => 'stroke-gray-300',
            ],
        };
    }
}