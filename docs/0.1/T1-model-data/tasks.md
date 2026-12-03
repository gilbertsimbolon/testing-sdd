# T1 — Daftar Tugas (tasks)

> Centang `[x]` hanya untuk yang ditulis agen; hasil tes diisi pemilik di `acceptance_criteria.md`.

- [ ] **1. Audit skema**: bandingkan tiap tabel/kolom/indeks di `spec.md` 1.1–1.7 dengan migrasi. Selisih yang disebabkan SDD dicatat di tabel "Celah dan asumsi"; selisih yang disebabkan kode diperbaiki. (A1, A3)
- [ ] **2. Audit enum**: nilai tepat sesuai 1.9; `RecommendedActionType` tidak dibuat (G10). (A2)
- [ ] **3. Audit indeks unik dan relasi**: `conversations.ghl_conversation_id`, `messages.ghl_message_id`, `analyses.conversation_id`, `conversation_cases.conversation_id`, `workflow_executions.conversation_id`; `cascadeOnDelete`/`nullOnDelete` sesuai 1.x. (A3)
- [ ] **4. Binding rute `Conversation`** (`resolveRouteBinding`) bekerja untuk id GHL. (A4)
- [ ] **5. Tes**: pastikan `SchemaTest`, `EnumValuesTest`, `ConversationRouteBindingTest` mencakup A1–A4; tinjau `EncryptedCastsTest` (lihat risiko). Tambah tes yang kurang (TDD).
- [ ] **6. Laporan**: tulis bagian "Laporan tahap" di bawah, usulkan satu pesan komit berbahasa Inggris, **jangan commit**, lalu berhenti.

## Laporan tahap (diisi agen setelah selesai)

| Item | Isi |
|---|---|
| Berkas dibuat/diubah | |
| Tes ditulis dan butir yang dicakup | |
| Perintah untuk pemilik | `php artisan migrate:fresh`, `php artisan test --filter=ModelData`, `vendor/bin/pint --test` |
| Paket baru | |
| Asumsi/celah baru | (catat juga di tabel celah `spec.md`) |
| Status | Belum dijalankan/diuji. |
| Usulan pesan komit | |
