# Laporan Fitur

## T0 — Fondasi dan deployment (tahap kerangka)

**Berkas dibuat/diubah**
- Diubah: `composer.json`, `bootstrap/app.php`, `app/Providers/AppServiceProvider.php`, `.env.example`, `tests/Pest.php`.
- Dibuat: `routes/api.php`, `config/{ghl,gmail,ai,ai_pricing}.php`, `docker-compose.yml`, `public/css/app.css`, `tests/Feature/FoundationTest.php`, `docs/0.1/{KEPUTUSAN,REVISI,LAPORAN}.md`.
- Ditunda atas keputusan pemilik: `Dockerfile`, `entrypoint.sh` (ke T11), beserta compose prod dan vhost nginx.

**Tes (`tests/Feature/FoundationTest.php`)**
- `/up` → 200 (SDD: "GET /up → 200").
- `X-Forwarded-Proto: https` → `url()` berskema `https` (SDD: trustProxies aktif; 10.8 butir 3).
- Exception pada rute web yang `expectsJson` → JSON 500 (SDD 08.11).
- Rute web tanpa `expectsJson` tidak dirender JSON (pembeda untuk tes sebelumnya).
- `RefreshDatabase` diaktifkan untuk `tests/Feature` di `tests/Pest.php`.

**Perintah untuk pemilik (tidak dijalankan agen)**
- `composer update spatie/laravel-permission`
- `composer test` (atau `php artisan test --filter=FoundationTest`)
- `vendor/bin/pint --test`

**Paket baru:** `spatie/laravel-permission ^6.0` (hanya diubah di `composer.json`; `composer.lock` tidak disentuh). `dompdf`/`excel` tidak ditambahkan (tanpa pemakai, D17).

**Asumsi dan butir ambigu:** lihat `KEPUTUSAN.md` G1–G6 dan `REVISI.md`. Khususnya `ExampleTest` bawaan (G4) dapat membuat `composer test` merah sampai pemilik memutuskan.

**Belum dijalankan/diuji.**
