# T0 + T11 — Fondasi dan Deployment

> **Baca dulu `../ATURAN-EKSEKUSI.md` (agen hanya menulis kode; tidak menjalankan tes/instalasi; menang atas instruksi di bawah).**
>
> SDD fitur. Dikerjakan **sendirian**: baca berkas ini, spesifikasi di folder ini, dan rujukan silang yang tercantum. Aturan global (batasan 1–8) ada di `../11-rencana-implementasi.md`; keputusan cacat ada di `../KEPUTUSAN.md`.

| | |
|---|---|
| **Tugas** | T0 (kerangka) lalu T11 (deployment & CI; dikerjakan setelah T10) |
| **Prasyarat (harus selesai dulu)** | tidak ada (T0); T11 butuh T1–T10 |
| **Spesifikasi di folder ini** | `10-konfigurasi-dan-deployment.md` |
| **Rujukan silang (bagian di folder lain)** | 08.11 (galat umum), 08.1a (front-end: CDN + `public/css/app.css`), 04.8–04.9 (`config/ai*.php`), 03.2 (`config/ghl.php`), 02.1 (`config/gmail.php`) |
| **Cacat terkait (lihat KEPUTUSAN.md)** | D11, D12 |

## Yang dibangun
> **Revisi (G1):** `Dockerfile`, `entrypoint.sh`, compose prod, dan vhost nginx dibangun di **T11**; T0 hanya `docker-compose.yml` (dev) dan sisanya di bawah.

**Tahap T0:** proyek Laravel 13/PHP 8.3 dengan paket `spatie/laravel-permission ^6`, `pestphp/pest ^4.7`, `pest-plugin-laravel ^4.1`, `laravel/pint`, `laravel/tinker` (`dompdf`/`excel` opsional — tanpa pemakai); `bootstrap/app.php` (rute web/api/console/health `/up`, alias middleware `admin`, `role`, `permission`, `nostore.json`, `trustProxies('*')`, `shouldRenderJsonWhen`); `Dockerfile`, `entrypoint.sh`, compose dev/prod, nginx; `config/{ghl,gmail,ai,ai_pricing}.php`; `.env.example`; `public/css/app.css` kosong-berstruktur (isinya dibangun di T6).
**Tahap T11 (terakhir):** `docker-compose.prod.yml` (app/queue/scheduler), vhost nginx, `DEPLOY.md`, `.github/workflows/ci.yml`, `CODEOWNERS`.

## Selesai bila
- T0: `composer test` hijau pada kerangka kosong; container `app` healthy di `/up`.
- T11: kriteria penerimaan 10.8 lolos.

## Tes yang harus ada (Pest, ditulis lebih dulu)
- `GET /up` → 200.
- `trustProxies` aktif: permintaan dengan `X-Forwarded-Proto: https` menghasilkan URL `https://`.
- Jawaban JSON untuk exception pada rute web yang `expectsJson`.

## Aturan
- Salin teks/regex/seeder dari sumbernya (lampiran 05a, `database/seeders`); jangan menulis ulang dari ingatan. Jaringan di tes selalu di-fake.
- SDD ambigu atau bertentangan → catat di `../KEPUTUSAN.md` ("Celah SDD") dan `../REVISI.md`, jangan menebak dan jangan mengubah berkas spesifikasi.
- Di luar lingkup fitur ini: jangan diubah.
