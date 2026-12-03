# T5 — Daftar Tugas (tasks)

> Prasyarat: T0 dan T1. Semua panggilan di tes memakai `Http::fake`; jangan menulis `GHL_API_KEY` ke berkas mana pun.

- [ ] **1. Konfigurasi dan klien**: `config/ghl.php` ↔ `.env.example`; header, versi per keluarga, retry, pool. (B11; tes konfigurasi, retry)
- [ ] **2. Parser dan DTO**: arah pesan tak dikenal → `null`; email multi-id → satu pesan per id; lampiran objek; `starred`, `lastMessageDirection`. (B4, B5)
- [ ] **3. Thread loader**: `lastMessageId`, >100 pesan penuh, >5.000 terpotong + log warning; paginasi per halaman (`next_cursor`). (B3)
- [ ] **4. Anchor**: satu anchor per `ghl_conversation_id`; tidak menimpa `status`/`is_starred`; `is_read` disinkronkan dari GHL. (B1, B2)
- [ ] **5. Pembayaran**: rantai receipt, `pending` tersembunyi, `failed` tanpa panggilan receipt, `REC67342`. (B6, B7, B8)
- [ ] **6. Pengiriman**: kanal anchor bila `TYPE_ACTIVITY`; kanal tak dikenal tanpa provider id → pesan Indonesia. (B9, B10)
- [ ] **7. Tes** sesuai `acceptance_criteria.md` bagian C; **8. Laporan** dan berhenti.

## Laporan tahap (diisi agen setelah selesai)

| Item | Isi |
|---|---|
| Berkas dibuat/diubah | |
| Tes ditulis dan butir yang dicakup | |
| Perintah untuk pemilik | `php artisan test --filter=Ghl`, `php artisan ghl:list-report`, `php artisan ghl:thread-report` (memakai key GHL asli di `.env` lokal), `vendor/bin/pint --test` |
| Paket baru | |
| Asumsi/celah baru | (catat juga di tabel celah `spec.md`) |
| Status | Belum dijalankan/diuji. |
| Usulan pesan komit (Inggris, satu tahap satu komit) | |

Setelah laporan: **jangan commit**, berhenti dan tunggu pemilik (`../execution_with_superpowers.md` bagian 4, langkah 10).
