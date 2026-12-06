// Memperbarui bagian dashboard (banner, kartu CO, status perangkat, aktivitas) tanpa reload.
// Server merender HTML dari komponen Blade yang sama dengan halaman (dashboard/live.blade.php),
// jadi tidak ada markup atau class Tailwind yang diduplikasi di sini.

const root = document.querySelector('[data-dashboard-live]');

if (root) {
    const url = root.dataset.liveUrl;
    const baseSeconds = Math.max(2, Number(root.dataset.pollSeconds) || 5);
    const maxBackoffSeconds = 60;

    // Isi awal tiap bagian. Bagian yang isinya tidak berubah tidak diganti, supaya banner
    // role="alert" tidak dibacakan ulang pembaca layar setiap polling.
    const lastHtml = {};
    document.querySelectorAll('[data-live]').forEach((el) => {
        lastHtml[el.dataset.live] = el.outerHTML;
    });

    let failures = 0;
    let timer = null;
    let controller = null;
    let stopped = false;
    let noteKind = 'idle';

    const notes = {
        ok: `Diperbarui setiap ${baseSeconds} detik`,
        retry: 'Gagal memperbarui. Mencoba lagi…',
        stale: 'Koneksi ke server terputus. Data di layar mungkin sudah usang.',
        session: 'Sesi berakhir. Muat ulang halaman.',
        missing: 'Perangkat tidak ditemukan. Muat ulang halaman.',
    };


    function renderNote() {
        const el = document.querySelector('[data-poll-note]');
        if (!el) return;
        const text = notes[noteKind];
        if (!text) {
            el.classList.add('hidden');
            return;
        }
        el.textContent = text;
        el.classList.toggle('font-semibold', noteKind === 'stale');
        el.classList.toggle('text-status-waspada', noteKind === 'stale');
        el.classList.remove('hidden');
    }

    function applyHtml(html) {
        const template = document.createElement('template');
        template.innerHTML = html.trim();

        template.content.querySelectorAll('[data-live]').forEach((next) => {
            const name = next.dataset.live;
            const current = document.querySelector(`[data-live="${name}"]`);
            if (!current || lastHtml[name] === next.outerHTML) return;

            lastHtml[name] = next.outerHTML;
            current.replaceWith(next);
        });
    }

    function stop(kind) {
        stopped = true;
        clearTimeout(timer);
        noteKind = kind;
        renderNote();
    }

    function schedule() {
        clearTimeout(timer);
        if (stopped || document.hidden) return;

        // Gagal berturut-turut: jeda melebar (5, 10, 20, 40, 60 detik) lalu pulih sendiri.
        const seconds = Math.min(baseSeconds * 2 ** failures, maxBackoffSeconds);
        timer = setTimeout(poll, seconds * 1000);
    }

    async function poll() {
        if (stopped) return;

        controller?.abort();
        controller = new AbortController();

        try {
            const response = await fetch(url, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
                cache: 'no-store',
                signal: controller.signal,
            });

            if (response.status === 401 || response.status === 419) return stop('session');
            if (response.status === 404) return stop('missing');
            if (!response.ok) throw new Error(`HTTP ${response.status}`);

            const payload = await response.json();
            applyHtml(payload.html);
            failures = 0;
            noteKind = 'ok';
        } catch (error) {
            if (error.name === 'AbortError') return;
            failures += 1;
            noteKind = failures >= 3 ? 'stale' : 'retry';
        }

        renderNote();
        schedule();
    }

    // Tab tidak terlihat: berhenti. Kembali terlihat: langsung ambil data terbaru.
    document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
            clearTimeout(timer);
            controller?.abort();
        } else if (!stopped) {
            poll();
        }
    });

    schedule();
}