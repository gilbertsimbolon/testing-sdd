# T4 — Kerangka Antarmuka (layout, sidebar, navbar, responsif)

> **Baca dulu `../ATURAN-EKSEKUSI.md` (agen hanya menulis kode; tidak menjalankan tes/instalasi; menang atas instruksi di bawah).**
>
> SDD fitur. Dikerjakan **sendirian**: baca berkas ini, spesifikasi di folder ini, dan rujukan silang yang tercantum. Aturan global (batasan 1–8) ada di `../11-rencana-implementasi.md`; keputusan cacat ada di `../KEPUTUSAN.md`.
>
> **Revisi pemilik (V9):** T4 yang dulu "Integrasi Gmail" diganti. Sistem tidak menghubungkan Gmail; percakapan diambil langsung dari API GHL (T5). T4 kini membangun kerangka tampilan.

| | |
|---|---|
| **Tugas** | T4 |
| **Prasyarat (harus selesai dulu)** | T0, T2 (login, peran, izin, controller pengguna/profil) |
| **Spesifikasi di folder ini** | `02-kerangka-antarmuka.md` |
| **Rujukan silang (bagian di folder lain)** | 09.2 (peta izin → menu), 09.1 (login/logout), 08.3–08.7 di T6 (halaman isi yang memakai kerangka) |
| **Cacat terkait (lihat KEPUTUSAN.md)** | — |

## Yang dibangun
`layouts/app` (head + viewport, struktur layout, flash, overlay), `partials/navbar` (jam lokal + tombol mode gelap/terang), `partials/sidebar` (menu per izin; Conversations adalah menu, bukan judul grup; **Eskalasi** adalah menu induk (Kasus Eskalasi, Template Eskalasi); Dashboard hanya untuk Admin; melewati rute yang belum ada), logo bulat `logo-profil.jpg` di panel, kerangka halaman Conversations tiga kolom (`InboxController`, `inbox/index`), `public/css/app.css` (kelas pengganti Sneat + media query responsif), skrip kerangka `public/js/app-shell.js` (toggle sidebar, panel geser, tooltip, submenu; vanilla), `public/js/app-clock.js` (jam lokal), `public/js/app-theme.js` (mode gelap/terang) dan `public/js/confirm-forms.js` (konfirmasi hapus SweetAlert2), CDN Bootstrap 5.3 + Boxicons + Chart.js + SweetAlert2, halaman Dashboard sementara, Pengguna (`users/*`), dan Profil (`profile/index`) memakai kerangka ini, halaman galat `errors/*`.

## Selesai bila
kriteria 02.9 lolos; `grep -rni sneat resources public` kosong.

## Tes yang harus ada (Pest, ditulis lebih dulu)
- Conversations tampil sebagai menu (bukan judul grup); halaman `/inbox` memuat tiga panel dan 403 tanpa izin `inbox`.
- Panel sidebar memakai `logo-profil.jpg`.
- Halaman terautentikasi memuat `viewport`, sidebar, navbar, `main`, overlay, dan form Logout.
- Sidebar: developer melihat grup administrasi, agent tidak; grup tanpa item tidak dirender; item dengan rute yang belum ada dilewati (tidak error); URL tanpa izin tetap 403.
- Jam lokal dan tombol tema ada di navbar; skrip `app-clock.js` dan `app-theme.js` berjalan di sisi klien (tema diterapkan sebelum render pertama).
- Menu Eskalasi satu tautan tanpa dropdown (V24); konfigurasi template lewat tombol di halaman Eskalasi; halaman template 403 untuk agent.
- Agent yang login diarahkan langsung ke Conversations dan tidak melihat Dashboard (`HomeRedirectTest`).
- Navbar menampilkan nama dan label peran `Admin`/`Agent` sesuai role.
- `public/css/app.css` memuat semua kelas tabel 02.2 dan media query `1199.98px`/`767.98px`.
- Halaman Pengguna dan Profil dirender dengan kerangka (CRUD tetap lolos tes T2).
- Perilaku JS (panel geser, Esc, lipat) diperiksa manual di peramban pada 1280/1024/375/320 px (dicatat di `LAPORAN.md`); Pest tidak menguji JS.

## Aturan
- Salin teks/regex/seeder dari sumbernya (lampiran 05a, `database/seeders`); jangan menulis ulang dari ingatan. Jaringan di tes selalu di-fake.
- SDD ambigu atau bertentangan → catat di `../KEPUTUSAN.md` ("Celah SDD") dan revisi berkas SDD/spesifikasinya (aturan 3.10).
- Di luar lingkup fitur ini: jangan diubah. Halaman isi Inbox, Escalations, AI Center, Reports, dan Dashboard final bukan bagian T4.
