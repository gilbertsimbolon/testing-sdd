# T6 — Daftar Tugas (tasks)

> Prasyarat: T2, T3, T4, T5. Tahap 1 saja; tahap 2 (composer) hanya atas permintaan pemilik.

- [ ] **1. Kolom daftar** (08.3): sidebar kiri, tab ikon, urutan `sortBy`/`sort`, aksi massal, baris (inisial, amplop, bintang), nama pada filter lokal, pindah tab tanpa reload. (B10–B14)
- [ ] **2. Thread dan pembaruan**: kontrak AJAX `thread_html` + `ai_panel_html` tanpa `conversations/search`; buka = 8 entri + profil terpisah; muat pesan lama saat menggulir; SSE + cadangan polling single-flight; panel kanan dua tab, salin nilai. (B1, B2, B15, B16, B18)
- [ ] **3. Keamanan**: body email, image proxy (host internal, tanda tangan), Bearer GHL hanya ke host GHL, perilaku lampiran sesuai 08.3. (B4, B5, B6, B17)
- [ ] **4. Eskalasi dan akses**: ikon + modal template aktif (izin `manage escalations`), 403 tanpa izin `inbox`. (B19)
- [ ] **5. Tes** sesuai `acceptance_criteria.md` bagian C; **6. Laporan** dan berhenti.

## Laporan tahap (diisi agen setelah selesai)

| Item | Isi |
|---|---|
| Berkas dibuat/diubah | |
| Tes ditulis dan butir yang dicakup | |
| Perintah untuk pemilik | `php artisan test --filter=Inbox`, Ctrl+F5 di peramban, bandingkan daftar dengan UI GHL, `vendor/bin/pint --test` |
| Paket baru | |
| Asumsi/celah baru | (catat juga di tabel celah `spec.md`) |
| Status | Belum dijalankan/diuji. |
| Usulan pesan komit (Inggris, satu tahap satu komit) | |

Setelah laporan: **jangan commit**, berhenti dan tunggu pemilik (`../execution_with_superpowers.md` bagian 4, langkah 10).
