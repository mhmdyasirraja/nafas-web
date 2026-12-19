# Kontrak API perangkat (v1)

Status: level status dipercaya dari alat (disepakati 17 Desember 2026). Poin lain mengikuti usulan awal
dan **belum dicocokkan dengan firmware ESP32**.

## Kirim pembacaan

`POST /api/v1/readings`

Header wajib:

    Authorization: Bearer <token perangkat>
    Content-Type: application/json
    Accept: application/json

Body:

| Field | Tipe | Aturan |
|---|---|---|
| `kode_perangkat` | string | Wajib. Harus sama dengan kode milik token (selain itu 422). |
| `sensor_status` | string | Wajib: `ok`, `warming_up`, atau `error`. |
| `nilai_adc` | integer | 0 sampai 4095. Wajib bila `sensor_status` = `ok`. |
| `kadar_co_ppm` | number | 0 sampai 5000. Wajib bila `ok`; selain itu boleh null. |
| `status_level` | string | `aman`, `waspada`, atau `bahaya` (dari alat). Wajib bila `ok`; selain itu boleh null. |
| `config_version` | integer | Opsional. Versi pengaturan yang dipegang alat. |
| `firmware_version` | string | Opsional, maksimal 20 karakter. |

Bila `sensor_status` bukan `ok`, ppm dan level **tidak disimpan** (null), supaya tidak tampil sebagai Aman.
Waktu pembacaan = waktu server saat diterima (ESP32 tidak punya jam andal).

Contoh:

    { "kode_perangkat": "CO-7KQ2ZD", "nilai_adc": 450, "kadar_co_ppm": 12.5,
      "status_level": "aman", "sensor_status": "ok" }

## Respons

`201 Created`

    { "server_time": "2026-12-17T10:00:00+00:00",
      "config": { "config_version": 3, "warning_ppm": 18, "danger_ppm": 35,
                  "send_interval_seconds": 5, "buzzer_max_seconds": 60 } }

`config` hanya ada bila alat tidak mengirim `config_version` atau versinya berbeda dari server.
Setelah menerima, alat menyimpan config itu dan memakainya di pengiriman berikutnya.

## Error (selalu JSON)

| Status | Arti | Perilaku alat |
|---|---|---|
| 401 | Token tidak ada, salah, atau tidak dikenal (pesan sama untuk semuanya) | Berhenti; perlu dipasangkan ulang. |
| 422 | Validasi gagal: `{ "message": "...", "errors": { "field": ["..."] } }` | Jangan diulang dengan isi yang sama. |
| 429 | Terlalu sering; header `Retry-After` (detik) | Tunggu sesuai `Retry-After`. |
| 5xx | Gangguan server | Coba lagi dengan jeda yang makin lama (backoff). |

## Batas laju

| Lapis | Batas | Kunci |
|---|---|---|
| Per alamat IP (sebelum autentikasi) | 60 permintaan per menit | IP |
| Per perangkat (setelah autentikasi) | 20 permintaan per menit | perangkat |

Interval kirim minimum 5 detik (maksimal 12 per menit), jadi alat yang taat tidak pernah menyentuh batas.
Saat terkena batas, server menjawab `429` dengan header `Retry-After` (detik); alat menunggu selama itu
sebelum mengirim lagi, dan **tidak** mencoba berulang-ulang.

## Catatan

- HTTPS dan validasi sertifikat di ESP32 belum diputuskan (Tahap 9 sampai 10).
- Notifikasi Telegram dikirim server (bukan alat) setelah pembacaan diterima.