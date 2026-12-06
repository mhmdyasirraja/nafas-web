<?php

return [
    // Jeda minimum antar pesan Telegram untuk status yang sama pada satu perangkat (D4).
    // Dipakai halaman Pemberitahuan sekarang dan AlertDispatcher di Tahap 7B.
    'alert_cooldown_seconds' => 300,

        // Interval pembaruan otomatis dashboard (detik). Mockup: 5 detik (NF-02).
    'dashboard_poll_seconds' => 5,
];