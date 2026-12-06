

import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();
// Modul grafik hanya diunduh di halaman yang membutuhkannya (code-splitting Vite).
if (document.querySelector('[data-history-url]')) {
    import('./history-chart.js');
}

if (document.querySelector('[data-dashboard-live]')) {
    import('./dashboard-live.js');
}
