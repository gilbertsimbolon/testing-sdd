# T4 — Kriteria Penerimaan (acceptance_criteria)

> Dijalankan **pemilik**. Agen hanya menulis kode dan tes dan melapor "ditulis, belum dijalankan" (lihat `../introduction.md`). Tahap selesai bila semua butir lolos.

## A. Selesai bila

kriteria 02.9 lolos.


## B. Kriteria rinci


1. Halaman setelah login memakai `layouts.app` dengan `<meta name="viewport">` dan struktur 2.3 (sidebar, navbar, `main`, overlay, flash).
2. Menu sidebar menampilkan hanya grup/item yang diizinkan; **Conversations adalah menu tanpa judul grup** dan membuka halaman tiga kolom (daftar customer, percakapan, detail profil); developer melihat grup administrasi, agent tidak; grup kosong tidak dirender; item dengan rute yang belum ada dilewati tanpa galat; tanpa izin → 403 (butir 8 lama di 08.12).
3. Navbar menampilkan nama pengguna dan label peran (`Admin`/`Agent`), tautan Profil, dan Logout yang berfungsi (POST + CSRF) untuk kedua role.
4. Semua kelas tabel 2.2 tersedia, dari template sistem lama atau `public/css/app.css` bila template tidak menyediakannya; media query pada `1199.98px` dan `767.98px` berlaku; ada aturan `prefers-reduced-motion`.
5. **Responsif:** pada 1280 px sidebar tetap dan dapat dilipat (tersimpan, pulih tanpa berkedip); pada 1024 px dan 375 px sidebar tersembunyi dan terbuka sebagai panel geser yang menutup lewat latar/Esc/klik menu; pada 320 px tidak ada scroll horizontal halaman; tabel Pengguna menggulir di dalam wadahnya.
6. Halaman memakai template yang sama dengan sistem lama (aset dimuat dari lokasi aslinya, tidak ada salinan ganda); tidak ada galat konsol karena `bootstrap`/`Swal` tidak terdefinisi.
7. Logo bulat `logo-profil.jpg` tampil di panel sidebar. Halaman Conversations (kerangka) memuat tiga panel dan tertutup untuk pengguna tanpa izin `inbox`.
8. Halaman Pengguna dan Profil dapat dipakai dengan kerangka ini (CRUD pengguna dan ganti password berfungsi seperti kriteria 09.6).
9. (V71) Menu **Eskalasi** adalah satu tautan tanpa dropdown ke konfigurasi template (`escalations.types.index`), tersembunyi bagi agent; menu aktif di halaman itu; daftar kasus dibuka dari Daftar Eskalasi di sidebar Conversations.
10. Navbar menampilkan **jam lokal** perangkat (zona waktu perangkat, tiap detik, berhenti saat tab tersembunyi, tanpa permintaan ke server) dan **tombol mode gelap/terang** yang menyimpan pilihan di `localStorage.theme`, diterapkan sebelum render pertama (tanpa berkedip), dan mengikuti `prefers-color-scheme` bila belum ada pilihan.
11. **Agent langsung ke Conversations** setelah login; menu dan halaman Dashboard tidak tersedia untuk agent (`/dashboard` dialihkan); Admin tetap ke Dashboard.


## C. Tes Pest yang harus ada (ditulis lebih dulu)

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
- Perilaku JS (panel geser, Esc, lipat) diperiksa manual di peramban pada 1280/1024/375/320 px (dicatat di laporan tahap `tasks.md`); Pest tidak menguji JS.


## Bukti selesai (diisi pemilik)

| Butir | Hasil | Tanggal |
|---|---|---|
| A | (diisi pemilik) | |
| B | (diisi pemilik) | |
| C | (diisi pemilik) | |
