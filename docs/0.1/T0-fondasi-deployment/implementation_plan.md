# T0 — Rencana Implementasi (implementation_plan)

> Cara membangun T0 dari kerangka Laravel yang sudah ada. Ikuti urutan ini; tiap langkah menunjuk tugas di `tasks.md` dan kriteria di `acceptance_criteria.md`.

## Keadaan awal (diaudit statis, belum dijalankan)

Repo `main` sudah memuat sebagian besar T0. Jadi T0 di repo ini adalah **audit lalu menutup celah**, bukan membangun dari nol. Yang sudah terlihat ada:

| Komponen | Berkas | Status |
|---|---|---|
| Paket | `composer.json` (laravel/framework ^13.17, spatie/laravel-permission ^6, pest ^4.7, pest-plugin-laravel ^4.1, pint, tinker) | ada |
| Bootstrap aplikasi | `bootstrap/app.php` (health `/up`, `trustProxies('*')`, alias, `shouldRenderJsonWhen`) | ada |
| Middleware | `app/Http/Middleware/EnsureUserIsAdmin.php`, `PreventJsonResponseCaching.php` | ada |
| Config | `config/ghl.php`, `config/ai.php`, `config/inbox.php` | ada |
| HTTPS di proxy | `URL::forceScheme('https')` di `AppServiceProvider` | ada |
| Tes | `tests/Feature/FoundationTest.php` (4 tes), `ExampleTest.php`, `tests/TestCase.php` (pengaman jaringan) | ada; 3 tes baru ditambahkan di tugas 6 |
| Compose dev | `docker-compose.yml` (app + mysql) | ada; membutuhkan `Dockerfile` dari T11 |
| CSS | `public/css/app.css` | ada |
| Sisa | `config/ai_pricing.php` | sisa fitur biaya AI (V66, V76); **tidak** bagian T0 |

## Urutan langkah

1. **Audit** (tugas 1). Bandingkan tiap komponen di atas dengan `spec.md`. Catat selisih ke `../KEPUTUSAN.md` ("Celah SDD") bila SDD yang salah, atau perbaiki kode bila kode yang menyimpang.
2. **Paket dan konfigurasi** (tugas 2 dan 3). Pastikan `composer.json` sesuai bagian 1 spec (tanpa dompdf/excel). Pastikan `config/ghl.php`, `config/ai.php`, dan `.env.example` sesuai kontrak di bagian 3 spec.
3. **Bootstrap dan middleware** (tugas 4). Cocokkan `bootstrap/app.php` dan dua middleware dengan R2–R6.
4. **Keamanan tes** (tugas 5). Pastikan `tests/TestCase.php` memenuhi R7 dan `phpunit.xml` memenuhi R8.
5. **Tes yang kurang** (tugas 6), ditulis dengan TDD: tulis tes, minta pemilik melihatnya gagal bila perlu, lalu perbaiki kodenya. Tiga tes baru: alias middleware, pengaman jaringan, kunci config.
6. **Kebersihan** (tugas 7): `.gitignore`, tidak ada rahasia, `grep sneat` kosong.
7. **Laporan** (tugas 8): `LAPORAN.md` dan `JOURNEY.md`, lalu berhenti.

## Keputusan desain

- **Tidak ada pengaturan di database.** GHL dan AI dibaca dari `.env` lewat `config()`; ini menyederhanakan penerapan dan mencegah kunci tersimpan di DB (V8, V66).
- **Jaringan terkunci di tes secara global**, bukan per tes, agar tes baru otomatis aman (G45).
- **T0 tidak menyentuh Docker produksi.** Pemisahan T0/T11 mengikuti G1; `docker-compose.yml` dev tetap di T0 meski baru bisa dijalankan setelah `Dockerfile` ada.

## Risiko

| Risiko | Mitigasi |
|---|---|
| `tests/Feature/ExampleTest` gagal bila `/` merender view yang butuh Vite (G4) | tes sudah mengikuti `/` yang dialihkan; jangan kembalikan view `welcome` |
| `route:cache` di produksi gagal bila ada closure di rute | rute memakai controller; `routes/console.php` boleh `Artisan::command` |
| Nilai `GHL_CONVERSATIONS_API_VERSION` salah membuat GHL menolak permintaan | default `2021-04-15` di `config/ghl.php` dan `.env.example` (D12) |
| `key:generate` di DB berisi data membuat nilai terenkripsi tak terbaca | larangan di spec bagian 4; catatan di `.env.example` |

## Diluar rencana ini

Dockerfile, entrypoint, compose prod, nginx, `DEPLOY.md`, CI, dan `CODEOWNERS` dikerjakan di T11 setelah T8.
