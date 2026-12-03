# T6 — Inbox dan Antarmuka Inbox

> **Baca dulu `../ATURAN-EKSEKUSI.md` (agen hanya menulis kode; tidak menjalankan tes/instalasi; menang atas instruksi di bawah).**
>
> SDD fitur. Dikerjakan **sendirian**: baca berkas ini, spesifikasi di folder ini, dan rujukan silang yang tercantum. Aturan global (batasan 1–8) ada di `../11-rencana-implementasi.md`; keputusan cacat ada di `../KEPUTUSAN.md`.
>
> **Revisi pemilik (V9):** kerangka tampilan (layout, sidebar, navbar, CSS, responsif) dipindah ke T4. Inbox Gmail dihapus: percakapan hanya dari GHL.
>
> **Revisi pemilik (V13–V65, rinci di 08.3):** halaman Conversations memakai sidebar kiri ala GHL (terbuka default 220 px: bar pencarian, menu Inbox, dropdown Daftar Eskalasi; tertutup 56 px: ikon; panah di tengah tepi kanan), lalu kolom daftar (judul "Inbox" + tombol filter dan urutkan, 4 tab ikon; V30–V31; baris dengan avatar inisial, ikon email, dan bintang yang dapat diklik; V32–V37; toolbar "N selected" + dropdown Actions termasuk hapus; V33), thread, dan profil. Tanpa huruf tebal di seluruh halaman (V29). Pencarian lewat Enter (`?q=`) memfilter kolom daftar. Dropdown hasil dan endpoint pencarian terpisah dibatalkan (V22).

| | |
|---|---|
| **Tugas** | T6 |
| **Prasyarat (harus selesai dulu)** | T2, T3, T4 (kerangka antarmuka), T5 |
| **Spesifikasi di folder ini** | `08-antarmuka-dan-operasional.md` (Dashboard/Reports dihapus dari lingkup, V70) |
| **Rujukan silang (bagian di folder lain)** | 02 (kerangka antarmuka, T4), 09.3 (otorisasi percakapan), 07.5/08.10 (halaman Escalations dibangun di T8) |
| **Cacat terkait (lihat KEPUTUSAN.md)** | D17 (handler JS mati di `inbox-toolbar.js`: toolbar AI dibatalkan, V66) |

## Yang dibangun
`InboxController` (menggantikan kerangka dari T4), `GhlInboxListService` (daftar, filter, urutan), `AuthorizesConversationAccess`, `PreventJsonResponseCaching`, `EmailBodyRenderer` + image proxy, `ConversationThreadFormatter`; view/JS `inbox/index` (mengisi `layouts.app` dari T4, kelas `lockViewport`), `inbox-navigation.js`, `inbox-polling.js` (7 s/5 s, single-flight), `inbox-selection.js` (Select all + Actions), `inbox-row-star.js` (bintang baris), `inbox-tabs.js` (pindah tab tanpa reload), `inbox-time.js`, `inbox-copy.js` (salin nilai panel kanan, V64), serta pada tahap 2 `inbox-composer.js` (balasan manual) dan `table-filter.js`; `inbox-toolbar.js` dibatalkan (V66). Pembaruan langsung lewat SSE (`GET /inbox/stream`, V58) dengan cadangan polling; thread dimuat bertahap (V57); lampiran hanya tombol disabled (V63); kolom kanan dua tab (V64); header thread berikon Eskalasi yang membuka modal (V65). Tampilan Inbox pada < 1200 px berupa **satu panel per layar** (daftar → thread → info) dengan tombol kembali, mengikuti kontrak responsif 02.6.

## Selesai bila
kriteria 08.12 butir 1, 2, 4, 5, 6, 10–19 lolos pada tahap 1 (butir 10–14 = kolom daftar, V31–V37; butir 15–19 = thread, panel kanan, dan ikon eskalasi, V42–V65; butir 3 composer di tahap 2; butir 7 dihapus (V70); butir 8–9 di T4).

## Tes yang harus ada (Pest, ditulis lebih dulu)
- Kontrak AJAX `GET /inbox` (`thread_html` + `ai_panel_html`) tanpa memanggil `conversations/search`.
- Body email berisi `<script>`, `<iframe>`, `onerror=`, `javascript:` tidak mengeksekusi apa pun.
- Image proxy menolak host internal (`169.254.169.254`) dan tanda tangan salah → PNG 1×1; Bearer GHL hanya ke host `ghl.base_url`.
- Percakapan GHL dapat dibuka semua pengguna ber-izin `inbox`; tanpa izin → 403.

## Aturan
- Salin teks/regex/seeder dari sumbernya (`database/seeders`); jangan menulis ulang dari ingatan. Jaringan di tes selalu di-fake.
- SDD ambigu atau bertentangan → catat di `../KEPUTUSAN.md` ("Celah SDD") dan revisi berkas SDD/spesifikasinya (aturan 3.10).
- Di luar lingkup fitur ini: jangan diubah.
- **Kolom daftar (V31–V37):** urutan (`sortBy`/`sort` ke GHL, default tanpa parameter, hanya All/Unread); aksi massal (Mark as read/unread, Add/Remove star, Delete: konfirmasi di skrip, hapus di GHL lalu anchor lokal, 404 = terhapus, gagal = utuh, tanpa izin → 403); baris (dua inisial, amplop untuk email, bintang yang dapat diklik); nama pada filter lokal (nilai kosong dari GHL diisi anchor/kontak); kontrak halaman tab untuk `inbox-tabs.js`; polling berhenti saat pindah tab; aset berversi `?v=`.
- **Thread dan panel kanan (V42–V65):** buka = 8 entri terbaru + profil terpisah; pesan lama saat menggulir; SSE dengan cadangan polling; lampiran hanya tombol `Lihat di GHL` disabled; panel kanan dua tab dengan nilai dapat disalin; ikon Eskalasi di header thread membuka modal tombol template aktif (izin `manage escalations`), kosong → "Belum ada eskalasi yang dikonfigurasi.". Tes `InboxPageTest` menjaga tiap butir (kriteria 08.12 butir 15–19).
