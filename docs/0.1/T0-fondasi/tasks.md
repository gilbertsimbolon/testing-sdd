# T0 — Daftar Tugas (tasks)

> Kerjakan berurutan. Centang dilakukan agen **hanya untuk apa yang ditulis**; hasil tes diisi pemilik. Tiap tugas menunjuk kriteria di `acceptance_criteria.md`.
> Status awal: `[ ]` = belum diaudit/ditulis. Agen mengubahnya menjadi `[x]` dan menulis catatan satu baris di bawah tugas.

- [ ] **1. Audit awal** (rencana langkah 1)
  - Baca `spec.md`, lalu cek tiap komponen pada tabel "Keadaan awal" di `implementation_plan.md` terhadap berkas aslinya.
  - Keluaran: daftar selisih. Selisih tentang SDD dicatat di tabel "Celah dan asumsi" `spec.md`; selisih tentang kode dikerjakan di tugas 2–7.
  - Kriteria: dasar untuk semua butir.

- [ ] **2. Paket Composer** (R: lingkup 1)
  - Pastikan `require` memuat `php ^8.3`, `laravel/framework ^13`, `laravel/tinker`, `spatie/laravel-permission ^6.0`; `require-dev` memuat `pestphp/pest ^4.7`, `pestphp/pest-plugin-laravel ^4.1`, `laravel/pint`.
  - Tidak ada dompdf/excel. Jangan membuat atau mengubah `composer.lock`; bila paket berubah, tulis di laporan agar pemilik menjalankan `composer update`.
  - Kriteria: A11.

- [ ] **3. Konfigurasi dan `.env.example`** (R9, bagian 3 spec)
  - Cocokkan `config/ghl.php` dan `config/ai.php` dengan tabel kunci/env/default di `spec.md` bagian 3.
  - `.env.example`: semua variabel ada, tanpa nilai rahasia, catatan `LOG_CHANNEL=stderr` untuk produksi, catatan `key:generate`.
  - Kriteria: A8, A9.

- [ ] **4. `bootstrap/app.php`, middleware, provider** (R1–R6)
  - Cocokkan dengan R1–R6: health `/up`, `trustProxies(at: '*')`, redirect tamu/pengguna, alias (`admin`, `role`, `permission`, `nostore.json`), `shouldRenderJsonWhen`.
  - `EnsureUserIsAdmin` dan `PreventJsonResponseCaching` di `app/Http/Middleware/`; `URL::forceScheme('https')` di `AppServiceProvider` (production atau `HTTP_X_FORWARDED_PROTO=https`).
  - Kriteria: A1–A6.

- [ ] **5. Pengaman tes** (R7, R8)
  - `tests/TestCase.php`: `Http::preventStrayRequests()` dan kosongkan `ghl.api_key`/`ghl.location_id`. `phpunit.xml`: sqlite `:memory:`, `CACHE_STORE=array`, `QUEUE_CONNECTION=sync`, `SESSION_DRIVER=array`, `MAIL_MAILER=array`, `BCRYPT_ROUNDS=4`. `tests/Pest.php`: `RefreshDatabase` untuk `Feature`.
  - Kriteria: A7, A11.

- [ ] **6. Tes yang kurang** (TDD; tambahkan ke `tests/Feature/FoundationTest.php`)
  - `middleware aliases are registered`: ambil alias dari `app('router')->getMiddleware()`; empat alias ada dan kelasnya `class_exists`. (A6)
  - `tests never reach the real network`: `Http::get('https://example.test')` melempar `StrayRequestException`; `config('ghl.api_key')` dan `config('ghl.location_id')` null. (A7)
  - `ghl and ai config expose the documented keys`: kunci dan default dari `spec.md` bagian 3, memakai `array_keys(config('ghl'))` dan `config('ai')`. (A8)
  - Ikuti gaya tes yang sudah ada (fungsi `test()` Pest). Tanpa jaringan nyata.

- [ ] **7. Kebersihan**
  - `.gitignore` memuat `.env`, `.env.backup`, `/vendor`, `/node_modules`, `/public/build`. Tidak ada rahasia di berkas yang dilacak. `grep -rni sneat resources public` kosong.
  - Kriteria: A9, A10.

- [ ] **8. Laporan dan berhenti**
  - Isi bagian "Laporan tahap" di bawah: berkas yang dibuat/diubah, tes yang ditulis beserta butir yang dicakup, perintah untuk pemilik (`php artisan test --filter=FoundationTest`, `php artisan test --filter=ExampleTest`, `vendor/bin/pint --test`), paket baru (bila ada), dan asumsi. Tulis **"Belum dijalankan/diuji."**
  - Usulkan satu pesan komit berbahasa Inggris. **Jangan commit.** Berhenti dan tunggu pemilik.

## Laporan tahap (diisi agen setelah selesai)

| Item | Isi |
|---|---|
| Berkas dibuat/diubah | |
| Tes ditulis dan butir yang dicakup | |
| Perintah untuk pemilik | `php artisan test --filter=FoundationTest`, `vendor/bin/pint --test` |
| Paket baru | |
| Asumsi/celah baru | (catat juga di tabel celah `spec.md`) |
| Status | Belum dijalankan/diuji. |
| Usulan pesan komit | |

## Setelah T0

Pemilik menjalankan perintah di tugas 8 dan mengisi "Bukti selesai" di `acceptance_criteria.md`. Hanya setelah itu T1 boleh dimulai.
