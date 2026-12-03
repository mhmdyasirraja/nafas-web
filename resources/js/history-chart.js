import {
    Chart,
    LineController,
    LineElement,
    PointElement,
    LinearScale,
    TimeScale,
    Tooltip,
} from 'chart.js';
import 'chartjs-adapter-luxon';
import { DateTime } from 'luxon';

// Hanya komponen yang dipakai yang didaftarkan (tree-shaking).
Chart.register(LineController, LineElement, PointElement, LinearScale, TimeScale, Tooltip);

const ZONE = 'Asia/Jakarta';

// Sinkronkan dengan token Tailwind status.aman / waspada / bahaya.
const COLORS = { aman: '#23845B', waspada: '#A56A0B', bahaya: '#C53E42', neutral: '#6B7280' };
const LEVEL_LABEL = { aman: 'Aman', waspada: 'Waspada', bahaya: 'Bahaya' };

const levelColor = (level) => COLORS[level] ?? COLORS.neutral;
const formatTime = (ms, pattern) =>
    DateTime.fromMillis(ms, { zone: ZONE, locale: 'id' }).toFormat(pattern);
const formatPpm = (value) => new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(value);
const formatBucket = (seconds) => (seconds % 60 === 0 ? `${seconds / 60} menit` : `${seconds} detik`);

/**
 * Ubah titik dari API menjadi deret Chart.js. Di tempat bucket hilang (perangkat offline)
 * disisipkan titik null supaya garis TERPUTUS, bukan menyambung seolah ada data.
 */
function buildSeries(points, bucketSeconds, intervalSeconds) {
    const gapMs = Math.max(bucketSeconds * 1.5, intervalSeconds * 3) * 1000;
    const series = [];
    let previous = null;

    for (const point of points) {
        const x = Date.parse(point.t);

        if (previous !== null && x - previous > gapMs) {
            series.push({ x: previous + bucketSeconds * 1000, y: null, level: null });
        }

        series.push({ x, y: point.ppm, level: point.level });
        previous = x;
    }

    return series;
}

function lastValidIndex(series) {
    for (let i = series.length - 1; i >= 0; i--) {
        if (series[i].y !== null) return i;
    }

    return -1;
}

function nearestValidIndex(series, xMs) {
    let best = -1;
    let bestDistance = Infinity;

    series.forEach((point, i) => {
        if (point.y === null) return;
        const distance = Math.abs(point.x - xMs);
        if (distance < bestDistance) {
            best = i;
            bestDistance = distance;
        }
    });

    return best;
}

/** Garis ambang putus-putus, digambar di bawah kurva. */
const thresholdPlugin = {
    id: 'thresholds',
    beforeDatasetsDraw(chart, _args, options) {
        const { ctx, chartArea, scales } = chart;

        ctx.save();
        ctx.setLineDash([6, 4]);
        ctx.lineWidth = 1;
        ctx.font = '11px sans-serif';

        for (const line of options.lines) {
            const y = scales.y.getPixelForValue(line.value);
            if (y < chartArea.top || y > chartArea.bottom) continue;

            ctx.strokeStyle = line.color;
            ctx.beginPath();
            ctx.moveTo(chartArea.left, y);
            ctx.lineTo(chartArea.right, y);
            ctx.stroke();

            ctx.fillStyle = line.color;
            ctx.fillText(line.label, chartArea.left + 6, y - 4);
        }

        ctx.restore();
    },
};

async function init(section) {
    const canvas = section.querySelector('canvas');
    const message = section.querySelector('[data-chart-message]');
    const timeEl = section.querySelector('[data-selected-time]');
    const valueEl = section.querySelector('[data-selected-value]');
    const noteEl = section.querySelector('[data-chart-note]');

    const warning = Number(section.dataset.warningPpm);
    const danger = Number(section.dataset.dangerPpm);
    const intervalSeconds = Number(section.dataset.intervalSeconds);

    let data;
    try {
        const response = await fetch(section.dataset.historyUrl, {
            headers: { Accept: 'application/json' },
        });
        if (!response.ok) throw new Error(`HTTP ${response.status}`);
        data = await response.json();
    } catch (error) {
        console.error('Gagal memuat data riwayat:', error);
        message.textContent = 'Grafik gagal dimuat. Muat ulang halaman untuk mencoba lagi.';
        return;
    }

    const series = buildSeries(data.points, data.bucket_seconds, intervalSeconds);
    let selected = lastValidIndex(series);

    if (selected === -1) {
        message.textContent = 'Belum ada pembacaan pada periode ini.';
        return;
    }

    const isolated = series.map(
        (p, i) => p.y !== null && series[i - 1]?.y == null && series[i + 1]?.y == null,
    );
    const maxPpm = Math.max(...series.filter((p) => p.y !== null).map((p) => p.y));

    message.remove();
    canvas.classList.remove('hidden');
    noteEl.textContent =
        `Klik atau ketuk grafik untuk memilih titik. Tiap titik adalah puncak CO dalam ${formatBucket(data.bucket_seconds)}. ` +
        'Garis yang terputus berarti tidak ada data (perangkat offline atau sensor tidak valid).';

    function select(index) {
        selected = index;
        const point = series[index];

        timeEl.textContent = `${formatTime(point.x, 'd MMM yyyy, HH:mm')} WIB`;
        valueEl.textContent = `${formatPpm(point.y)} ppm · ${LEVEL_LABEL[point.level] ?? 'Status tidak diketahui'}`;
        valueEl.style.color = levelColor(point.level);
        chart.update('none');
    }

    const chart = new Chart(canvas, {
        type: 'line',
        data: {
            datasets: [
                {
                    label: 'Kadar CO (puncak per bucket)',
                    data: series,
                    parsing: false,
                    normalized: true,
                    spanGaps: false,
                    borderWidth: 2,
                    // 'monotone': kurva halus yang tidak pernah melewati nilai data (tanpa overshoot).
                    cubicInterpolationMode: 'monotone',
                    segment: { borderColor: (ctx) => levelColor(series[ctx.p1DataIndex].level) },
                    pointRadius: (ctx) => (ctx.dataIndex === selected ? 5 : isolated[ctx.dataIndex] ? 3 : 0),
                    pointHoverRadius: 5,
                    pointBackgroundColor: (ctx) => levelColor(series[ctx.dataIndex]?.level),
                    pointBorderColor: '#ffffff',
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            animation: false,
            interaction: { mode: 'nearest', axis: 'x', intersect: false },
            scales: {
                x: {
                    type: 'time',
                    min: Date.parse(data.from),
                    max: Date.parse(data.to),
                    adapters: { date: { zone: ZONE, locale: 'id' } },
                    time: { displayFormats: { minute: 'HH:mm', hour: 'HH:mm', day: 'd MMM' } },
                    ticks: { maxRotation: 0, autoSkipPadding: 24 },
                    grid: { display: false },
                },
                y: {
                    beginAtZero: true,
                    // Ruang di atas supaya garis ambang Bahaya selalu terlihat.
                    suggestedMax: Math.max(danger * 1.25, maxPpm * 1.1),
                    title: { display: true, text: 'Konsentrasi CO (ppm)' },
                },
            },
            plugins: {
                legend: { display: false },
                thresholds: {
                    lines: [
                        { value: warning, color: COLORS.waspada, label: `Waspada ${warning} ppm` },
                        { value: danger, color: COLORS.bahaya, label: `Bahaya ${danger} ppm` },
                    ],
                },
                tooltip: {
                    filter: (item) => item.raw.y !== null,
                    callbacks: {
                        title: (items) => `${formatTime(items[0].raw.x, 'd MMM yyyy, HH:mm')} WIB`,
                        label: (item) => `${formatPpm(item.raw.y)} ppm (puncak ${formatBucket(data.bucket_seconds)})`,
                        afterLabel: (item) => LEVEL_LABEL[item.raw.level] ?? '',
                    },
                },
            },
            onClick: (event) => {
                const { left, right } = chart.chartArea;
                if (event.x < left || event.x > right) return;

                const index = nearestValidIndex(series, chart.scales.x.getValueForPixel(event.x));
                if (index !== -1) select(index);
            },
        },
        plugins: [thresholdPlugin],
    });

    select(selected);
}

document.querySelectorAll('[data-history-url]').forEach(init);