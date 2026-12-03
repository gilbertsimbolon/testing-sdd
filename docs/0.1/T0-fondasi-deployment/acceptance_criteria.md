# T0 — Kriteria Penerimaan (acceptance_criteria)

> T0 dianggap selesai bila **semua** butir lolos. Kolom "Cara cek" dijalankan **pemilik** (agen hanya menulis kode dan tes, lihat `../execution_with_superpowers.md`). Agen tidak boleh menyatakan "lolos"; ia hanya melapor "kode dan tes ditulis, belum dijalankan".

| # | Kriteria (dari `spec.md`) | Cara cek | Tes Pest |
|---|---|---|---|
| A1 | `GET /up` menjawab 200 (R1). | `php artisan test --filter=FoundationTest` | `health endpoint returns 200` |
| A2 | Permintaan dengan `X-Forwarded-Proto: https` menghasilkan URL `https://` (R2). | idem | `trusted proxy headers produce https urls` |
| A3 | Galat pada rute yang `expectsJson` dirender JSON (R4). | idem | `exceptions on web routes that expect json are rendered as json` |
| A4 | Galat pada rute web biasa tetap HTML (R4). | idem | `web routes without json expectation keep html error rendering` |
| A5 | Tamu yang membuka `/` diarahkan ke halaman login (R6, G4). | `php artisan test --filter=ExampleTest` | `the root url redirects guests to the login page` |
| A6 | Alias `admin`, `role`, `permission`, `nostore.json` terdaftar dan kelasnya ada (R5). | `php artisan test --filter=FoundationTest` | **tambahkan** `middleware aliases are registered` (lihat `tasks.md`, tugas 6) |
| A7 | Tes tidak bisa memanggil jaringan nyata dan `ghl.api_key`/`ghl.location_id` kosong di tes (R7). | `php artisan test --filter=FoundationTest` | **tambahkan** `tests never reach the real network` (tugas 6) |
| A8 | `config('ghl')` dan `config('ai')` memiliki semua kunci dan default di `spec.md` bagian 3 (R9, kontrak konfigurasi). | `php artisan config:show ghl` dan `config:show ai` (pemilik) | **tambahkan** `ghl and ai config expose the documented keys` (tugas 6) |
| A9 | `.env.example` memuat semua variabel di bagian 3, tanpa nilai rahasia (R9). | tinjau berkas; `grep -n "API_KEY=" .env.example` harus kosong nilainya | tidak ada |
| A10 | `grep -rni sneat resources public` kosong; UI tidak memakai template Sneat. | perintah grep (pemilik) | tidak ada |
| A11 | `docker compose config` valid untuk `docker-compose.yml` dev; `docker compose up` menghasilkan `app` dan `mysql` (healthcheck `mysqladmin ping`). | perintah docker (pemilik; memerlukan `Dockerfile` dari T11, jadi **ditunda ke T11**) | tidak ada |
| A12 | `composer test` hijau pada kerangka (sqlite in-memory, tanpa MySQL). | `composer test` | seluruh suite T0 |
| A13 | `vendor/bin/pint --test` bersih untuk berkas yang diubah T0. | `vendor/bin/pint --test` | tidak ada |

## Bukti selesai (diisi pemilik)

| Butir | Hasil | Tanggal |
|---|---|---|
| A1–A8, A12 | (diisi pemilik) | |
| A9–A11, A13 | (diisi pemilik) | |
