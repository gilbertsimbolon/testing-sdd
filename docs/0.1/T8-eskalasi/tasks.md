# T8 — Daftar Tugas (tasks)

> Prasyarat: T2, T3, T5, T6, T7. Hanya tahap 1 dan revisi V71–V75; butir "Ditunda" tidak dikerjakan tanpa permintaan pemilik.

- [ ] **1. Template eskalasi + enum**: CRUD (`name`→key slug unik, tim, prioritas, `ai_instructions`, `enabled`, gabung `configuration`), hapus tidak menghapus kasus; `EscalationTeam::strict()`, `EscalationStatus`, `EscalationPriority`. (A1, A4)
- [ ] **2. Buka kasus**: `escalation-confirm` (200/404/409/422/502/403), tim+prioritas dari template, event `created`, aturan satu kasus belum selesai. (A2, A3)
- [ ] **3. Daftar, detail, aksi**: filter + urutan + paginate 15; status/prioritas/catatan/resolve/close; kasus final tak dibuka kembali; update ke customer lewat GHL. (A5, A6)
- [ ] **4. Template teks dan placeholder** (V71–V73): daftar template teks, tiga template email, renderer, halaman placeholder tabel + modal, bawaan tak dapat dihapus. (lihat tes `EscalationTextTemplateTest`, `EscalationPlaceholderTest`)
- [ ] **5. Seeder dan izin**: `BillingEscalationSeeder`, `EscalationPlaceholderSeeder` idempoten; 403 tanpa `manage escalations` (dan `manage ai center` untuk `types.*`). (A7)
- [ ] **6. Tes** sesuai `acceptance_criteria.md` bagian C; **7. Laporan** dan berhenti.

## Laporan tahap (diisi agen setelah selesai)

| Item | Isi |
|---|---|
| Berkas dibuat/diubah | |
| Tes ditulis dan butir yang dicakup | |
| Perintah untuk pemilik | `php artisan test --filter=Escalation`, uji konkurensi dua konfirmasi bersamaan pada MySQL (manual), `vendor/bin/pint --test` |
| Paket baru | |
| Asumsi/celah baru | (catat juga di tabel celah `spec.md`) |
| Status | Belum dijalankan/diuji. |
| Usulan pesan komit (Inggris, satu tahap satu komit) | |

Setelah laporan: **jangan commit**, berhenti dan tunggu pemilik (`../execution_with_superpowers.md` bagian 4, langkah 10).
