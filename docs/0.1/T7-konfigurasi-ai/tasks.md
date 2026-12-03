# T7 — Daftar Tugas (tasks)

> Prasyarat: T0, T2, T3, T5, T6. Klien AI di-mock dan jaringan di-fake; tanpa key asli.

- [ ] **1. Konfigurasi**: `config/ai.php` membaca enam `AI_*`; `.env.example` hanya enam itu; `AiProvider::apiKey()` memakai `ai.api_key`. (A1–A3)
- [ ] **2. `php artisan ai:check`**: cetak provider/model/base URL/max tokens efektif dan `terisi|kosong`; kirim satu pesan uji; exit code 0/1; tidak pernah mencetak key. (A4)
- [ ] **3. `EscalationSummaryService`**: seluruh percakapan → transkrip (≤60.000 karakter) → `reason`, `problem_details` + terjemahan; prompt memuat nama/deskripsi/`ai_instructions` template; percakapan sebagai data. (A5)
- [ ] **4. Endpoint** `POST /inbox/{conversation}/escalation-summary`: semua baris tabel respons (200/404/422/502/503/403). (A6)
- [ ] **5. UI modal** `inbox-escalation.js`: tombol per template, spinner, hasil + Salin, galat + coba lagi, `textContent` (bukan HTML). (A5, A7)
- [ ] **6. Tes** sesuai `acceptance_criteria.md` bagian C; **7. Laporan** dan berhenti.

## Laporan tahap (diisi agen setelah selesai)

| Item | Isi |
|---|---|
| Berkas dibuat/diubah | |
| Tes ditulis dan butir yang dicakup | |
| Perintah untuk pemilik | `php artisan test --filter=Ai`, `php artisan test --filter=EscalationSummary`, `php artisan ai:check` (memakai key asli di `.env` lokal), `vendor/bin/pint --test` |
| Paket baru | |
| Asumsi/celah baru | (catat juga di tabel celah `spec.md`) |
| Status | Belum dijalankan/diuji. |
| Usulan pesan komit (Inggris, satu tahap satu komit) | |

Setelah laporan: **jangan commit**, berhenti dan tunggu pemilik (`../execution_with_superpowers.md` bagian 4, langkah 10).
