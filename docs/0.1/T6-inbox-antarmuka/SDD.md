# T6 — Inbox dan Antarmuka (kerangka UI)

> **Baca dulu `../ATURAN-EKSEKUSI.md` (agen hanya menulis kode; tidak menjalankan tes/instalasi; menang atas instruksi di bawah).**
>
> SDD fitur. Dikerjakan **sendirian**: baca berkas ini, spesifikasi di folder ini, dan rujukan silang yang tercantum. Aturan global (batasan 1–8) ada di `../11-rencana-implementasi.md`; keputusan cacat ada di `../KEPUTUSAN.md`.

| | |
|---|---|
| **Tugas** | T6 |
| **Prasyarat (harus selesai dulu)** | T2, T3, T4, T5 |
| **Spesifikasi di folder ini** | `08-antarmuka-dan-operasional.md` (Dashboard/Reports dipisah ke T10) |
| **Rujukan silang (bagian di folder lain)** | 05.4 (`ConversationThreadFormatter`), 09.3 (otorisasi percakapan), 07.5/08.10 (halaman Escalations dibangun di T9) |
| **Cacat terkait (lihat KEPUTUSAN.md)** | D17 (handler JS mati di `inbox-toolbar.js`) |

## Yang dibangun
Layout dasar lebih dulu (`layouts/app`, `partials/sidebar`, `partials/navbar`) memakai kontrak 08.1a (Bootstrap 5.3 CDN + Boxicons + Chart.js + SweetAlert2 + `public/css/app.css` + skrip sidebar); `InboxController`, `GmailInboxController`, `AuthorizesConversationAccess`, `PreventJsonResponseCaching`, `EmailBodyRenderer` + image proxy, `ConversationThreadFormatter`; view/JS `inbox/index`, `inbox-navigation.js`, `inbox-polling.js` (7 s/5 s, single-flight), `inbox-composer.js`, `inbox-toolbar.js`, `table-filter.js`.

## Selesai bila
kriteria 08.12 butir 1–6, 8, 9 lolos (butir 7 ada di T10); `grep -rni sneat resources public` kosong.

## Tes yang harus ada (Pest, ditulis lebih dulu)
- Kontrak AJAX `GET /inbox` (`thread_html` + `ai_panel_html`) tanpa memanggil `conversations/search`.
- Body email berisi `<script>`, `<iframe>`, `onerror=`, `javascript:` tidak mengeksekusi apa pun.
- Image proxy menolak host internal (`169.254.169.254`) dan tanda tangan salah → PNG 1×1; Bearer GHL hanya ke host `ghl.base_url`.
- Sidebar menampilkan grup sesuai izin; tanpa izin → 403.

## Aturan
- Salin teks/regex/seeder dari sumbernya (lampiran 05a, `database/seeders`); jangan menulis ulang dari ingatan. Jaringan di tes selalu di-fake.
- SDD ambigu atau bertentangan → catat di `../KEPUTUSAN.md` ("Celah SDD") dan `../REVISI.md`, jangan menebak dan jangan mengubah berkas spesifikasi.
- Di luar lingkup fitur ini: jangan diubah.
