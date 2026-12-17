<?php

namespace App\Support;

use App\Enums\AlertLevel;
use App\Enums\DashboardState;
use App\Enums\SensorStatus;

/**
 * Semua yang berbeda antar kondisi dashboard ada di sini, supaya view cukup satu dan tidak penuh @if.
 * Prinsip fail-safe: data yang tidak bisa dipercaya (offline, sensor error, memanaskan) tidak boleh
 * tampil sebagai Aman.
 */
final readonly class DashboardStatus
{
    // Class Tailwind ditulis utuh agar ikut ter-generate (T14, T32).
    private const TONE_AMAN = [
        'banner' => 'border-status-aman/20 bg-status-aman/10 text-status-aman',
        'text' => 'text-status-aman',
        'ring' => 'stroke-status-aman',
        'badge' => 'bg-status-aman/10 text-status-aman',
        'dot' => 'bg-status-aman',
    ];

    private const TONE_WASPADA = [
        'banner' => 'border-status-waspada/20 bg-status-waspada/10 text-status-waspada',
        'text' => 'text-status-waspada',
        'ring' => 'stroke-status-waspada',
        'badge' => 'bg-status-waspada/10 text-status-waspada',
        'dot' => 'bg-status-waspada',
    ];

    private const TONE_BAHAYA = [
        'banner' => 'border-status-bahaya/20 bg-status-bahaya/10 text-status-bahaya',
        'text' => 'text-status-bahaya',
        'ring' => 'stroke-status-bahaya',
        'badge' => 'bg-status-bahaya/10 text-status-bahaya',
        'dot' => 'bg-status-bahaya',
    ];

    private const TONE_NETRAL = [
        'banner' => 'border-gray-200 bg-gray-100 text-gray-600',
        'text' => 'text-gray-500',
        'ring' => 'stroke-gray-300',
        'badge' => 'bg-gray-100 text-gray-600',
        'dot' => 'bg-gray-400',
    ];

    private function __construct(
        public DashboardState $state,
        public ?AlertLevel $level,
        public string $label,
        public string $bannerTitle,
        public string $bannerMessage,
        public string $headline,
        public string $description,
        public bool $showsReading = true,
        public string $gaugeEmptyLabel = 'Belum ada pembacaan CO',
    ) {}

    /** Status menurut level saja (dipakai bila perangkat online dan sensor baik). */
    public static function for(?AlertLevel $level): self
    {
        return match ($level) {
            AlertLevel::Aman => new self(
                state: DashboardState::Normal,
                level: $level,
                label: 'Aman',
                bannerTitle: 'Pemantauan aktif, kondisi terpantau aman',
                bannerMessage: 'Tidak ada alarm aktif dari perangkat. Tetap pastikan sirkulasi udara kabin dan knalpot dalam kondisi baik.',
                headline: 'Udara dalam pemantauan',
                description: 'Status Aman dilaporkan perangkat. Angka ini bukan jaminan keselamatan area.',
            ),
            AlertLevel::Waspada => new self(
                state: DashboardState::Normal,
                level: $level,
                label: 'Waspada',
                bannerTitle: 'Waspada — kadar CO meningkat',
                bannerMessage: 'Periksa kemungkinan sumber CO. Bila merasa pusing atau mual, segera tinggalkan area.',
                headline: 'Perlu perhatian Anda',
                description: 'Status mengikuti konfigurasi perangkat. Perhatikan tren dan kondisi di sekitar Anda.',
            ),
            AlertLevel::Bahaya => new self(
                state: DashboardState::Normal,
                level: $level,
                label: 'Bahaya',
                bannerTitle: 'Bahaya — segera menuju udara segar',
                bannerMessage: 'Tinggalkan area dan hubungi bantuan darurat bila perlu. Jangan kembali sebelum dinyatakan aman.',
                headline: 'Alarm perangkat aktif',
                description: 'Perangkat berada dalam status alarm. Utamakan evakuasi dari area.',
            ),
            null => new self(
                state: DashboardState::NoData,
                level: null,
                label: 'Belum ada data',
                bannerTitle: 'Belum ada pembacaan',
                bannerMessage: 'Perangkat belum mengirim data. Nyalakan perangkat dan pastikan WiFi terhubung.',
                headline: 'Menunggu data',
                description: 'Angka akan tampil setelah perangkat mengirim pembacaan pertama.',
                showsReading: false,
            ),
        };
    }

        /**
     * Status gabungan. Urutan = prioritas fail-safe:
     * belum ada data, lalu offline, lalu sensor error, lalu memanaskan, baru level.
     * Offline mengalahkan status sensor karena status sensor yang tersimpan sudah kedaluwarsa.
     *
     * $hasReading: false bila perangkat belum pernah mengirim pembacaan. Pembacaan dari sensor yang tidak valid
     * tersimpan tanpa level, jadi level null saja tidak berarti "belum ada data".
     */
    public static function resolve(?AlertLevel $level, bool $online, ?SensorStatus $sensor, bool $hasReading = true): self
    {
        return match (true) {
            ! $hasReading => self::for(null),
            ! $online => self::offline($level),
            $sensor === SensorStatus::Error => self::sensorError(),
            $sensor === SensorStatus::WarmingUp => self::warmingUp(),
            $level === null => self::for(null),
            default => self::for($level),
        };
    }

    private static function offline(?AlertLevel $lastLevel): self
    {
        return new self(
            state: DashboardState::Offline,
            level: null,
            label: 'Offline',
            bannerTitle: 'Perangkat tidak mengirim data',
            bannerMessage: 'Kondisi udara saat ini tidak diketahui. Jangan mengandalkan dashboard sampai perangkat terhubung kembali.',
            headline: 'Pembacaan terakhir',
            // Status terakhir sengaja disebut: bila terakhir Bahaya, itu tidak boleh hilang dari layar.
            description: $lastLevel === null
                ? 'Pembacaan terakhir sebelum terputus tidak valid (sensor bermasalah atau memanaskan). Angka ini bukan kondisi saat ini.'
                : 'Status terakhir sebelum terputus: '.self::for($lastLevel)->label.'. Angka ini bukan kondisi saat ini.',
        );
    }

    private static function sensorError(): self
    {
        return new self(
            state: DashboardState::SensorError,
            level: null,
            label: 'Sensor bermasalah',
            bannerTitle: 'Sensor bermasalah — data mungkin tidak akurat',
            bannerMessage: 'Jangan mengandalkan angka CO saat ini. Periksa perangkat dan sensornya, atau hubungi teknisi bila masalah berlanjut.',
            headline: 'Angka tidak dapat dipercaya',
            description: 'Perangkat melaporkan sensor bermasalah, sehingga pembacaan CO tidak ditampilkan.',
            showsReading: false,
            gaugeEmptyLabel: 'Pembacaan CO tidak ditampilkan karena sensor bermasalah',
        );
    }

    private static function warmingUp(): self
    {
        return new self(
            state: DashboardState::WarmingUp,
            level: null,
            label: 'Memanaskan',
            bannerTitle: 'Sensor sedang memanaskan',
            bannerMessage: 'Angka CO belum stabil. Tunggu sampai sensor siap.',
            headline: 'Menunggu sensor siap',
            description: 'Pembacaan CO selama pemanasan belum bisa diandalkan, jadi angkanya tidak ditampilkan.',
            showsReading: false,
            gaugeEmptyLabel: 'Pembacaan CO belum ditampilkan karena sensor sedang memanaskan',
        );
    }

    /** Mengikuti SCS-03: Aman hijau, Waspada kuning, Bahaya merah. Diturunkan dari level, bukan dibaca dari alat. */
    public function ledLabel(): string
    {
        return match ($this->level) {
            AlertLevel::Aman => 'Hijau · menyala',
            AlertLevel::Waspada => 'Kuning · menyala',
            AlertLevel::Bahaya => 'Merah · menyala',
            null => 'Tidak diketahui',
        };
    }

    /** Perkiraan: server belum menerima buzzer_active, dan buzzer bisa berhenti lebih awal karena durasi maksimum. */
    public function buzzerLabel(): string
    {
        return match ($this->level) {
            AlertLevel::Bahaya => 'Berbunyi',
            AlertLevel::Aman, AlertLevel::Waspada => 'Tidak berbunyi',
            null => 'Tidak diketahui',
        };
    }

    /** @return array{banner: string, text: string, ring: string, badge: string, dot: string} */
    public function tone(): array
    {
        return match (true) {
            $this->state === DashboardState::SensorError => self::TONE_WASPADA,
            $this->level === AlertLevel::Aman => self::TONE_AMAN,
            $this->level === AlertLevel::Waspada => self::TONE_WASPADA,
            $this->level === AlertLevel::Bahaya => self::TONE_BAHAYA,
            default => self::TONE_NETRAL,
        };
    }
}