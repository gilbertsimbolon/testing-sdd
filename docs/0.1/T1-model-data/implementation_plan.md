# T1 — Rencana Implementasi (implementation_plan)

## Keadaan awal (diaudit statis, belum dijalankan)

| Komponen | Berkas di repo | Status |
|---|---|---|
| Migrasi kerangka | `0001_01_01_000000..2_*` (users, cache, jobs) | ada |
| Migrasi Spatie | `2026_07_30_000000_create_permission_tables` (ditulis tangan, G12) | ada; jangan `vendor:publish` |
| `users.is_admin` | `2026_07_01_000000_add_is_admin_to_users_table` | ada |
| Migrasi terkonsolidasi per kelompok | `2026_08_01_000002..8_*` (AI Center, konfigurasi AI, percakapan+pesan, ai_logs+drafts, analyses+kasus, workflow, eskalasi) dan `2026_12_02_000001_create_escalation_placeholders_table` | ada (G7: 13 berkas, bukan 76) |
| Model | `app/Models/*` (27 model, namespace datar `App\Models`, G11) | ada |
| Enum | `app/Enums/*` | ada; `RecommendedActionType` sengaja tidak dibuat (G10) |
| Tes | `tests/Feature/ModelData/{SchemaTest,EnumValuesTest,EncryptedCastsTest,ConversationRouteBindingTest}.php` | ada |

## Prinsip

1. **Skema akhir yang dinilai, bukan jumlah migrasi.** Hasil `migrate:fresh` harus sama dengan bagian 1.1–1.7 spec (G7).
2. **Tipe kolom mengikuti asumsi G8** sampai pemilik menyediakan dump skema; selisih dicatat di tabel celah spec.
3. **Tidak ada tabel Gmail dan tidak ada tabel konfigurasi AI** (V8, V9). Kolom `ai_logs.provider`/`model` menggantikan FK ke model AI.
4. **Tabel untuk fitur yang dibatalkan (V66)** (`conversation_cases`, `drafts`, KB, workflow, `ai_logs`, dst.) tetap di skema selama belum ada keputusan pemilik untuk memangkasnya; jangan dihapus diam-diam.
5. GHL tidak dicerminkan: `messages` tidak punya penulis (G28), dibiarkan di skema.

## Urutan langkah

1. Audit migrasi dan model terhadap spec 1.1–1.9 (tugas 1).
2. Cocokkan enum dengan 1.9 (tugas 2).
3. Cocokkan indeks unik dan relasi (tugas 3).
4. Pastikan binding rute `Conversation` (tugas 4).
5. Rapikan/tambah tes yang kurang (tugas 5), laporan (tugas 6).

## Risiko

| Risiko | Mitigasi |
|---|---|
| Migrasi Spatie ganda bila `vendor:publish` dijalankan | larangan di spec; periksa `ls database/migrations` |
| Kolom enum MySQL tidak jalan di sqlite | jangan `DB::statement` MODIFY ENUM pada `up()`; pakai string |
| `EncryptedCastsTest` menguji perilaku yang sudah dibatalkan (tanpa `casts` terenkripsi, G25) | audit di tugas 5; hapus/ubah **hanya dengan persetujuan pemilik** |
