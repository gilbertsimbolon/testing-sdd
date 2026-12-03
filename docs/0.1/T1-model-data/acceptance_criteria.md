# T1 — Kriteria Penerimaan (acceptance_criteria)

> Dijalankan **pemilik**. Agen hanya menulis kode dan tes (lihat `../execution_with_superpowers.md`).

| # | Kriteria | Cara cek | Tes Pest |
|---|---|---|---|
| A1 | `php artisan migrate:fresh` menghasilkan skema yang sama dengan `spec.md` 1.1–1.7: semua tabel dan kolom ada dengan tipe menurut asumsi G8. | `php artisan migrate:fresh` + tes | `SchemaTest` (membandingkan daftar tabel dan kolom) |
| A2 | Nilai tiap enum persis seperti 1.9. | `php artisan test --filter=EnumValuesTest` | `EnumValuesTest` |
| A3 | Indeks unik ada: `conversations.ghl_conversation_id`, `messages.ghl_message_id`, `analyses.conversation_id`, `conversation_cases.conversation_id`, `workflow_executions.conversation_id`. | tes skema | `SchemaTest` |
| A4 | `Conversation` di-resolve rute lewat id GHL. | `php artisan test --filter=ConversationRouteBindingTest` | `ConversationRouteBindingTest` |
| A5 | Tidak ada tabel Gmail dan tidak ada tabel konfigurasi AI (`ai_models`, `ai_settings`); `ai_logs` punya `provider` dan `model`. | tes skema | `SchemaTest` |
| A6 | Tidak ada `casts` terenkripsi untuk kunci AI (key AI hanya di `.env`, G25). | tinjau model; tes bila relevan | `EncryptedCastsTest` perlu ditinjau (lihat `implementation_plan.md` risiko) |
| A7 | `vendor/bin/pint --test` bersih untuk berkas yang diubah. | `vendor/bin/pint --test` | — |

## Bukti selesai (diisi pemilik)

| Butir | Hasil | Tanggal |
|---|---|---|
| A1–A7 | (diisi pemilik) | |
