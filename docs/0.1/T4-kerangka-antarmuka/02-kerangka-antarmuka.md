# 02 — Kerangka Antarmuka (layout, sidebar, navbar, responsif)

> SDD 0.1 · Bagian ini **menggantikan** spesifikasi integrasi Gmail yang dulu menjadi T4 (revisi pemilik V9: sistem tidak menghubungkan Gmail; percakapan diambil langsung dari API GHL, lihat 03). Isinya dipindahkan dari `T6-inbox-antarmuka/08` (8.1, 8.1a, sidebar di 8.2) dan dilengkapi kontrak layout, navbar, sidebar, dan **responsif**.
>
> **Batas dokumen ini:** SDD menetapkan kontrak struktur dan perilaku kerangka halaman, bukan piksel. Warna, jarak, dan font boleh berbeda selama kelas, atribut, perilaku, dan aturan responsif 2.6 terpenuhi. Halaman isi (Inbox, Escalations, AI Center, Reports, Dashboard final) dibangun di tugas lain dan hanya **memakai** kerangka ini.
> **Keputusan front-end:** tanpa template Sneat. Hanya Bootstrap 5.3.x (CSS + JS bundle) + Boxicons + Chart.js + SweetAlert2 dari CDN + satu `public/css/app.css` kustom (2.2).

## 2.1 Stack front-end yang sebenarnya (koreksi terhadap CLAUDE.md)

CLAUDE.md menyebut "Blade + Tailwind 4 + Vite". **Fakta dari kode:**
- Layout asli `layouts/app.blade.php` memuat (kondisi kode asli; pengganti di 2.2): Bootstrap 5.3.3 (CDN jsDelivr), animate.css 4.1.1 (CDN cdnjs), font Google, **Sneat** (`public/sneat/assets/vendor/css/core.css`, `iconify-icons.css`, `demo.css`, perfect-scrollbar, apex-charts), `public/css/app.css`; skrip: jQuery, popper, Bootstrap, perfect-scrollbar, `menu.js`, apexcharts, Sneat `main.js` + `dashboards-analytics.js`, SweetAlert2 11 (CDN), `public/js/table-filter.js`.
- Vite + Tailwind hanya membangun `resources/css/app.css` (9 baris) dan `resources/js/app.js` (1 baris), yang hanya dipakai `welcome.blade.php` (`@vite`). `package.json`: `vite ^8`, `tailwindcss ^4`, `@tailwindcss/vite`, `laravel-vite-plugin ^3.1`, `concurrently`.
- JS tulisan tangan (vanilla, tanpa bundler) di `public/js/`: `inbox-navigation.js` (736), `inbox-polling.js` (196), `inbox-composer.js` (1213), `inbox-toolbar.js` (2212), `table-filter.js` (249), `workflow-editor.js` (1836).
- Ikon memakai kelas `bx-*` (Boxicons, disuplai Sneat) dan badge `bg-label-*` (Sneat). Pagination: `Paginator::useBootstrapFive()` (`AppServiceProvider`); dipasang oleh tugas pertama yang memakai paginasi (T6/T8), bukan di T4 karena kerangka tidak memiliki daftar berpaginasi.
- Teks UI berbahasa **Indonesia** (label, placeholder, validasi, flash), identifier kode dan komentar berbahasa Inggris.
- **Ketergantungan nyata pada Sneat (diverifikasi `grep` pada `resources/views` dan `public/js`):** hanya (a) kelas CSS shell layout dan menu sidebar, `bg-label-*`, `avatar*`, `btn-icon`, `app-brand*`; (b) ikon Boxicons (88 ikon `bx-*` berbeda dipakai); (c) skrip `menu.js` untuk perilaku sidebar. **Tidak bergantung** pada: jQuery (JS aplikasi tidak memakainya), ApexCharts (dimuat tetapi tidak dipakai; grafik dashboard memakai **Chart.js 4** dari CDN pada `<canvas id="emailAnalyticsChart">`), perfect-scrollbar, `main.js`, `dashboards-analytics.js`. JS aplikasi memakai API Bootstrap (`bootstrap.Modal` 12×, `bootstrap.Tooltip` 11×, `bootstrap.Dropdown` 2×, `bootstrap.Tab` 1×, plus `data-bs-toggle` untuk offcanvas/collapse) dan `Swal.fire` (SweetAlert2, 25×).

## 2.2 Kontrak front-end tanpa template (yang HARUS dibangun)

**Pustaka (semua dari CDN, tanpa build front-end):**

| Pustaka | Versi | Dipakai untuk |
|---|---|---|
| Bootstrap CSS + **`bootstrap.bundle.min.js`** (sudah memuat Popper) | 5.3.3 | seluruh komponen; JS bundle menyediakan `window.bootstrap` yang dibutuhkan `public/js/*` |
| Boxicons CSS | 2.1.x | kelas `bx bx-*` tetap dipakai apa adanya (88 ikon; daftar diambil dari view/JS saat membangun) |
| Chart.js | 4.x | grafik dashboard (`#emailAnalyticsChart`; data `email_chart`: `labels`, `incoming`, `outgoing`, `pending`, `replied`) |
| SweetAlert2 | 11.x | dialog konfirmasi/galat (`Swal.fire`) |
| Font Google (opsional) | — | tipografi |

Tidak ada Sneat, jQuery, ApexCharts, perfect-scrollbar, Tailwind, maupun Vite untuk UI. (Vite/Tailwind hanya boleh dipertahankan bila ingin mereproduksi halaman `welcome` bawaan Laravel; tidak berpengaruh pada fungsi.)

**CSS kustom yang wajib ditulis sendiri** (`public/css/app.css`) karena sebelumnya berasal dari Sneat — nama kelas dipertahankan agar Blade dan JS tidak berubah. Angka ukuran/opasitas di tabel adalah **nilai acuan, bukan kontrak** (tidak diverifikasi dari kode; yang diverifikasi adalah nama kelas dan perannya):

| Kelas | Perilaku yang harus dipenuhi |
|---|---|
| `bg-label-{primary,secondary,success,danger,warning,info,dark}` | badge/latar "lembut": latar berwarna transparan (±16% opasitas warna tema Bootstrap) + teks warna tema penuh. Dipakai sebagai badge status (mis. `EscalationStatus::badgeClass()` → `bg-label-primary/info/warning/secondary/success/dark`), dan sebagai highlight item aktif daftar (`bg-label-primary`). Bobot pemakaian di view: primary 26, secondary 21, success 17, warning 7, danger 7, info 6 |
| `avatar`, `avatar-initial`, `avatar-sm`, `avatar-online` | lingkaran berinisial (ukuran dasar ±40 px, `-sm` ±32 px), `-online` menambah titik hijau |
| `btn-icon` | tombol persegi/bulat berisi satu ikon (padding seragam, tanpa teks) |
| `layout-wrapper`, `layout-container`, `layout-page`, `layout-menu`, `layout-navbar`, `layout-menu-fixed`, `layout-navbar-fixed`, `layout-compact`, `layout-menu-collapsed`, `layout-menu-hover`, `layout-menu-toggle` | shell: sidebar kiri tetap (lebar ±260 px; ±78 px saat `layout-menu-collapsed`, kembali melebar saat `layout-menu-hover`), navbar atas tetap, area konten menyisa. Di bawah 1200 px sidebar tersembunyi dan dibuka lewat tombol (`layout-menu-toggle`) sebagai panel geser |
| `menu-vertical`, `menu-inner`, `menu-item`, `menu-link`, `menu-icon`, `menu-header`, `menu-header-text`, `menu-toggle`, `menu-sub`, `menu-divider`, `menu-inner-shadow`, `menu-inner-bottom`, `menu-theme`, `menu-start`, `menu-end` | gaya daftar menu: item dengan ikon + teks, judul grup huruf kapital kecil, submenu yang dapat dilipat (`menu-toggle` membuka/menutup `menu-sub`), status `.active`/`.open` |
| `app-brand`, `app-brand-link`, `app-brand-logo`, `app-brand-text` | blok logo/nama aplikasi di kepala sidebar (logo bulat 36 px) |
| `layout-overlay`, `layout-menu-open` (pada `<html>`), `layout-navbar-logo`, `layout-navbar-title`, `layout-navbar-clock`, `content-wrapper`, `skip-link` | latar penutup sidebar geser; penanda sidebar geser terbuka; logo, judul, dan jam di navbar; area konten; tautan lompat yang tampil saat fokus |
| `conversations`, `conversations-panel`, `conversations-panel-header`, `conversations-panel-body`, `conversations-panel-footer`, `conversations-empty`, `inbox-rail`, `inbox-rail-icons`, `inbox-rail-btn`, `inbox-rail-panel`, `inbox-rail-handle` | bingkai sidebar kiri + tiga kolom halaman Conversations (2.7): grid `var(--inbox-rail-width)` (220 px saat `data-rail="open"`, default; 56 px saat tertutup), 320 px, fleksibel, 340 px di ≥ 1200 px; di < 1200 px satu panel per layar (`data-view`) dan sidebar tampil di atas daftar; kelas menu `inbox-rail-links`, `inbox-rail-link`, `inbox-rail-group`, `inbox-rail-sub`; panel dengan header, badan yang menggulir, footer, dan keadaan kosong |
| `lockViewport` (`vh-100 overflow-hidden`) | halaman Inbox mengunci tinggi viewport; hanya panel (daftar, thread, info) yang menggulir |

**Perilaku skrip (menggantikan `menu.js`/`main.js`; vanilla, tanpa jQuery; file `public/js/app-shell.js`, ditambah `app-clock.js`, `app-theme.js` — 02.10 — dan `confirm-forms.js` — 02.7):**
1. Tombol toggle sidebar: di ≥ 1200 px menambah/mencabut kelas `layout-menu-collapsed` pada `<html>` dan menyimpan `localStorage.sidebarCollapsed` (`'true'`); skrip kecil di `<head>` memulihkan kelas itu **sebelum render pertama** bila nilainya `'true'` (agar tidak berkedip).
2. Di < 1200 px tombol yang sama membuka/menutup sidebar sebagai panel geser dengan latar penutup.
3. `menu-toggle` melipat/membuka `menu-sub` dan memperbarui `aria-expanded`; item yang rute-nya aktif otomatis terbuka (diatur di Blade, 02.5).
4. Inisialisasi tooltip Bootstrap untuk `[data-bs-toggle="tooltip"]` (juga dipanggil ulang oleh `inbox-navigation.js` setelah tiap penggantian panel).

**Aturan kesetiaan antarmuka (penentu "sama" untuk front-end):** yang wajib identik adalah **struktur dan perilaku**: rute, data yang dirender, id/kelas/atribut `data-*` yang dibaca JS (08.3–08.5, T6), kontrak JSON, interval polling, aturan keamanan render (08.6–08.7, T6), teks Indonesia untuk label/pesan, dan hierarki menu per-izin (2.5). Yang **boleh berbeda**: warna persis, jarak, bayangan, dan font — selama kelas di atas terpenuhi dan kontrak responsif 2.6 dipenuhi.

## 2.3 Layout aplikasi (`resources/views/layouts/app.blade.php`)

Layout untuk semua halaman **setelah login** (halaman tamu tetap `layouts/guest`, T2). Halaman mengisi layout lewat `@extends('layouts.app')`, `@section('title')`, `@section('content')`, dan `@push('styles')` / `@push('scripts')`.

**`<head>`** (urutan): `<meta charset="utf-8">`; **`<meta name="viewport" content="width=device-width, initial-scale=1">`** (wajib, tanpa `maximum-scale`/`user-scalable=no`); `<meta name="csrf-token">`; `<title>{{ judul }} - {{ config('app.name') }}</title>`; ikon (`public/img/logo-profil.jpg`, logo bulat); CDN CSS (Bootstrap, Boxicons); `public/css/app.css`; `@stack('styles')`. **Skrip kecil sinkron** (di `<head>`, **sebelum CSS dimuat**) yang sebelum render pertama (a) memulihkan `layout-menu-collapsed` dari `localStorage.sidebarCollapsed` (hanya bila ≥ 1200 px, 2.2 butir 1) dan (b) memasang `data-bs-theme` dari `localStorage.theme` atau `prefers-color-scheme` (02.10).

**`<body>` / struktur** (nama kelas dari 2.2):
```
<html lang="id" data-bs-theme="light|dark" class="layout-menu-fixed layout-navbar-fixed layout-compact [layout-menu-collapsed]">
  <a class="visually-hidden-focusable skip-link" href="#main-content">Lewati ke konten</a>
  <div class="layout-wrapper">
    <div class="layout-container">
      @include('partials.sidebar')      {{-- aside.layout-menu.menu-vertical --}}
      <div class="layout-page">
        @include('partials.navbar')     {{-- nav.layout-navbar --}}
        <main id="main-content" class="content-wrapper" tabindex="-1">
          <div class="container-fluid">  {{-- flash + @yield('content') --}}
      </div>
    </div>
    <div class="layout-overlay"></div>  {{-- latar penutup sidebar geser (< 1200 px) --}}
  </div>
  CDN JS: bootstrap.bundle, Chart.js, SweetAlert2; skrip kerangka (2.2); @stack('scripts')
```
- **Flash**: `session('success')` → `alert-success`, `session('error')` → `alert-danger`, `$errors` → daftar dalam `alert-danger`; semuanya `dismissible`, di atas `@yield('content')`.
- **Halaman penuh-viewport** (Inbox, T6) menambah kelas `lockViewport`; kerangka tidak boleh memunculkan scroll ganda pada halaman biasa.
- **Tanpa ketergantungan** pada jQuery/Sneat/Vite; `window.bootstrap` dan `window.Swal` tersedia di semua halaman.

## 2.4 Navbar (`partials/navbar`, `nav.layout-navbar`)

Isi dari kiri ke kanan:
1. **Tombol toggle sidebar** (`layout-menu-toggle`, ikon `bx-menu`, `type="button"`, `aria-controls="layout-menu"`, `aria-expanded`, `aria-label="Buka/tutup menu"`). Perilaku di 2.2 dan 2.6.
2. **Judul halaman** (`@yield('page-title')`, opsional; bila kosong tidak dirender). Di < 768 px dipotong satu baris (`text-truncate`).
3. (kanan, `ms-auto`) **Jam lokal** (`#app-clock`, 02.10), **tombol mode gelap/terang** (`#theme-toggle`, 02.10), lalu **Menu pengguna**: dropdown Bootstrap berisi avatar inisial (`avatar avatar-initial`), nama, **label peran** (`Admin` untuk role `developer`, `Agent` untuk `agent`; nama role di sistem tetap `developer`/`agent`, V2), tautan **Profil** (`profil.*`, bila rute ada), dan tombol **Logout** (`<form method="POST" action="{{ route('logout') }}">` + `@csrf`).
- Logo **`public/img/logo-profil.jpg`** (ikon bulat "K") dipakai di panel sidebar (`app-brand`, di samping nama aplikasi; hanya ikon saat sidebar terlipat) dan di navbar pada < 1200 px bila sidebar tersembunyi, serta sebagai ikon tab. Logo lebar `public/img/logo.png` hanya untuk halaman tamu (login/reset) dan halaman galat.
- Navbar `layout-navbar-fixed` (tetap di atas); isi tidak boleh membungkus ke dua baris pada lebar ≥ 320 px (nama dan label peran disembunyikan di < 768 px, hanya avatar yang tampil).

## 2.5 Sidebar (`partials/sidebar`, `aside#layout-menu.layout-menu.menu-vertical`)

Kepala: `app-brand` (logo + `config('app.name')`; teks disembunyikan saat `layout-menu-collapsed`). Isi: `ul.menu-inner` berisi grup (`menu-header` + `menu-item`). **Hierarki menu per izin** (Gmail dan AI Configuration tidak ada):

| Grup | Item (rute) | Syarat |
|---|---|---|
| *(tanpa judul grup)* | Dashboard (`dashboard`) | **hanya role `developer` (Admin)**; disembunyikan dari agent |
| | **Conversations** (`inbox.index`) | `inbox` |
| | **Eskalasi** adalah satu menu tanpa dropdown (V24) (V71: tautan ke **konfigurasi template** `escalations.types.index`, aktif pada `escalations.types.*`, izin `manage escalations` + `manage ai center`, jadi tidak tampil untuk agent; daftar kasus dibuka dari "Daftar Eskalasi" di sidebar Conversations). [Teks lama V24:] (`escalations.index`; tombol hanya terlihat bila punya `manage ai center`; halaman itu punya tautan "Kembali ke Eskalasi") | `manage escalations`; template: `manage escalations` **dan** `manage ai center` |
| *AI Knowledge* | Knowledge Base, Reply Templates, AI Instructions | `manage ai center` |
| *Automation* | Workflows | `manage workflow` |
| *Advanced* | Template Variables, AI Logs | `manage ai center` |
| *Reports* | Reports (`reports.index`) | `view reports` |
| *Administration* | Users (`users.index`) | `manage users` |

- **Conversations adalah menu (tautan), bukan judul grup.** Tiga menu utama (Dashboard, Conversations, Eskalasi) berada di bagian paling atas tanpa teks judul grup. Conversations membuka halaman tiga kolom ala GoHighLevel (2.7; isi diisi T6, 08.3).
- Grup tanpa satu pun item yang boleh dilihat **tidak dirender** (judul grup ikut hilang).
- **Rute yang belum ada dilewati:** setiap item memiliki nama rute; item dirender hanya bila `Route::has(nama)` dan izin terpenuhi. Dengan begitu kerangka T4 berfungsi sebelum tugas pemilik halaman (T6, T8, T8, T10) selesai, dan menu "menyala" otomatis saat rutenya ada. Daftar menu disimpan sebagai satu array di `partials/sidebar` (bukan tersebar di Blade).
- **Eskalasi** (V24, direvisi V71) adalah menu biasa tanpa submenu yang membuka **konfigurasi template eskalasi** (`escalations.types.index`; tim, prioritas, petunjuk AI, template teks, template email), hanya untuk pengguna dengan `manage escalations` **dan** `manage ai center`. Daftar kasus ada di sidebar Conversations → Daftar Eskalasi (T6 08.3).
- Item `role` (Dashboard) dan `can` (satu izin atau daftar izin, semuanya wajib) dicek bersama pengecekan `Route::has`.
- Item aktif: `menu-item active` bila `request()->routeIs(pola)`; grup dengan item aktif otomatis terbuka (`open`) bila memakai submenu.
- Mengakses URL tanpa izin tetap **403** (dijaga middleware T2); menyembunyikan menu bukan pengamanan.
- Saat `layout-menu-collapsed` (≥ 1200 px): hanya ikon yang tampil; label muncul sebagai tooltip (`data-bs-toggle="tooltip"`, `data-bs-placement="right"`) dan sidebar melebar sementara saat hover (`layout-menu-hover`).
- Setiap `menu-link` memakai ikon Boxicons (`bx bx-*`) + teks Indonesia.

## 2.6 Kontrak responsif (WAJIB)

Kerangka harus dapat dipakai penuh dari lebar **320 px** sampai desktop. Breakpoint memakai Bootstrap 5.3 (`md` 768, `lg` 992, `xl` 1200).

| Lebar | Sidebar | Navbar | Konten |
|---|---|---|---|
| **≥ 1200 px** (`xl`) | tetap di kiri (±260 px), dapat dilipat ke ikon (±78 px); status tersimpan di `localStorage.sidebarCollapsed` | toggle melipat/membuka sidebar; jam + tanggal, tombol tema, nama + label peran tampil | area konten menyisa lebar setelah sidebar; padding ±1.5 rem |
| **768–1199 px** (`md`/`lg`) | **panel geser (off-canvas)**, tersembunyi secara bawaan | toggle membuka panel; logo tampil di navbar; jam (+ tanggal di ≥ 992 px), tombol tema, nama + label peran | konten selebar layar; padding ±1.5 rem |
| **< 768 px** (`sm`/`xs`) | panel geser yang sama | toggle, logo, jam (tanpa ikon dan tanggal), tombol tema, dan avatar (nama/label peran/judul disembunyikan) | padding ±1 rem; tabel dibungkus `.table-responsive` (gulir horizontal **di dalam** tabel); grup tombol boleh membungkus (`flex-wrap`); kartu menumpuk satu kolom |

Aturan perilaku panel geser (< 1200 px):
1. Lebar panel `min(280px, 85vw)`; latar penutup `layout-overlay` menutupi konten; **scroll halaman dikunci** selama panel terbuka.
2. Panel menutup bila: klik latar penutup, klik item menu (navigasi), tombol **Esc**, atau jendela diperbesar hingga ≥ 1200 px (status direset ke sidebar tetap).
3. Tombol toggle memperbarui `aria-expanded`; fokus berpindah ke panel saat dibuka dan kembali ke tombol toggle saat ditutup.
4. Transisi geser dimatikan bila `prefers-reduced-motion: reduce`.

Aturan umum:
- **Tidak ada scroll horizontal pada halaman** pada 320 px (`document.documentElement.scrollWidth <= innerWidth`); elemen lebar (tabel, `pre`, grafik) menggulir atau mengecil **di dalam wadahnya**.
- Target sentuh menu dan tombol ikon ≥ **44×44 px** pada < 992 px.
- Tinggi layar penuh memakai `100dvh` (bukan `100vh`) agar bilah alamat peramban seluler tidak memotong konten; `lockViewport` mengikuti aturan ini.
- Teks dasar ≥ 16 px pada input (mencegah zoom otomatis iOS saat fokus).
- Semua media query ditulis di `public/css/app.css` dengan pendekatan **desktop-first yang eksplisit** pada batas `1199.98px` dan `767.98px`; tidak ada gaya yang bergantung pada user-agent.

## 2.7 Halaman yang dibangun di T4 (pemakai pertama kerangka)

Agar kerangka dapat dilihat dan diuji sendiri, T4 menyediakan halaman berikut (kecuali Conversations, controller/rutenya sudah ada dari T2):
- **Conversations (kerangka)** (`GET /inbox`, `inbox.index`, `permission:inbox`; `InboxController` + `inbox/index.blade.php`): bingkai **sidebar ikon + tiga kolom** seperti GHL (V18–V30: `#inboxRail` di paling kiri, terbuka default 220 px berisi bar pencarian, menu Inbox dan dropdown Daftar Eskalasi, tertutup 56 px berisi ikon, tombol panah di tengah tepi kanannya; rinci di T6 08.3; grid `var(--inbox-rail-width)` | 320 px | fleksibel | 340 px), masing-masing dengan keadaan kosong: **(a)** `#conversationListPanel` daftar customer (judul "Inbox" + tombol filter dan urutkan, tab, Select all / "N selected" + Actions, daftar; V30–V33), **(b)** `#threadPanel` percakapan dengan customer terpilih (area pesan + kotak balasan), **(c)** `#infoPanel` detail profil customer. Di ≥ 1200 px ketiganya berdampingan (320 px | fleksibel | 340 px) setinggi layar; di < 1200 px panel menumpuk dan masing-masing menggulir di dalamnya. **T4 hanya bingkai statis tanpa data**; isi, polling, dan navigasi per panel dibangun di T6 (08.3), yang menggantikan `InboxController`.
- **Dashboard sementara** (`dashboard.blade.php`): memakai `layouts.app`; isi "Anda berhasil login sebagai Admin"; tombol Logout ada di menu pengguna navbar. **Hanya untuk role `developer`**: agent yang membuka `/dashboard` dialihkan ke Conversations (lihat 02.11). T10 mengganti isinya.
- **Eskalasi (kerangka)**: `GET /escalations` (`escalations.index`, `manage escalations`; `EscalationCaseController`, view `escalations/index`) dan `GET /escalations/types` (`escalations.types.index`, `manage escalations` + `manage ai center`; `EscalationTypeController`, view `escalations/types`, judul "Template Eskalasi"). Keduanya halaman kosong ber-keadaan-kosong; T8 menggantikannya dengan daftar kasus dan form template (07.1).
- **Pengguna** (`users/index`, `users/form`; `UserController` T2): daftar (tabel responsif, tombol Tambah/Ubah/Hapus dengan konfirmasi SweetAlert2) dan form tambah/ubah; menggantikan penundaan G13.
- **Profil** (`profile/index`; `ProfilController` T2): form profil dan ganti password; rute `GET /profil` (`profil.index`) ditambahkan di T4.
Konfirmasi hapus memakai `<form data-confirm="...">` + `public/js/confirm-forms.js` (SweetAlert2).
Halaman 403/404/419/500 memakai tampilan sederhana yang konsisten dengan kerangka (`errors/*`, tanpa bocoran jejak tumpukan di produksi).

## 2.8 Aksesibilitas minimum

`<html lang="id">`; landmark `<aside>`, `<nav>`, `<main>`; tautan lompat "Lewati ke konten" (`visually-hidden-focusable`) sebelum sidebar; kontras teks memenuhi WCAG AA pada warna tema; semua tombol ikon punya `aria-label`; menu dapat dioperasikan dengan keyboard (Tab/Enter/Esc).

## 2.9 Kriteria penerimaan (kerangka antarmuka)

1. Halaman setelah login memakai `layouts.app` dengan `<meta name="viewport">` dan struktur 2.3 (sidebar, navbar, `main`, overlay, flash).
2. Menu sidebar menampilkan hanya grup/item yang diizinkan; **Conversations adalah menu tanpa judul grup** dan membuka halaman tiga kolom (daftar customer, percakapan, detail profil); developer melihat grup administrasi, agent tidak; grup kosong tidak dirender; item dengan rute yang belum ada dilewati tanpa galat; tanpa izin → 403 (butir 8 lama di 08.12).
3. Navbar menampilkan nama pengguna dan label peran (`Admin`/`Agent`), tautan Profil, dan Logout yang berfungsi (POST + CSRF) untuk kedua role.
4. `public/css/app.css` mendefinisikan semua kelas tabel 2.2 dan media query pada `1199.98px` dan `767.98px`; ada aturan `prefers-reduced-motion`.
5. **Responsif:** pada 1280 px sidebar tetap dan dapat dilipat (tersimpan, pulih tanpa berkedip); pada 1024 px dan 375 px sidebar tersembunyi dan terbuka sebagai panel geser yang menutup lewat latar/Esc/klik menu; pada 320 px tidak ada scroll horizontal halaman; tabel Pengguna menggulir di dalam wadahnya.
6. `grep -rni sneat resources public` kosong; tidak ada folder `public/sneat`; tidak ada galat konsol karena `bootstrap`/`Swal` tidak terdefinisi.
7. Logo bulat `logo-profil.jpg` tampil di panel sidebar. Halaman Conversations (kerangka) memuat tiga panel dan tertutup untuk pengguna tanpa izin `inbox`.
8. Halaman Pengguna dan Profil dapat dipakai dengan kerangka ini (CRUD pengguna dan ganti password berfungsi seperti kriteria 09.6).
9. (V71) Menu **Eskalasi** adalah satu tautan tanpa dropdown ke konfigurasi template (`escalations.types.index`), tersembunyi bagi agent; menu aktif di halaman itu; daftar kasus dibuka dari Daftar Eskalasi di sidebar Conversations.
10. Navbar menampilkan **jam lokal** perangkat (zona waktu perangkat, tiap detik, berhenti saat tab tersembunyi, tanpa permintaan ke server) dan **tombol mode gelap/terang** yang menyimpan pilihan di `localStorage.theme`, diterapkan sebelum render pertama (tanpa berkedip), dan mengikuti `prefers-color-scheme` bila belum ada pilihan.
11. **Agent langsung ke Conversations** setelah login; menu dan halaman Dashboard tidak tersedia untuk agent (`/dashboard` dialihkan); Admin tetap ke Dashboard.

## 2.10 Jam lokal dan mode gelap/terang (navbar)

**Jam lokal** (`#app-clock`, `public/js/app-clock.js`):
- Menampilkan **waktu perangkat pengguna** dalam zona waktu perangkat (`Intl.DateTimeFormat('id-ID', …)`; zona dari `Intl.DateTimeFormat().resolvedOptions().timeZone`), format `HH:mm:ss` (24 jam) pada `<time id="app-clock-time" datetime="ISO8601">`, dan tanggal singkat (mis. `Sel, 1 Des 2026`) pada `#app-clock-date`. Tooltip (`title`) memuat nama zona waktu.
- **Murni sisi klien**: tidak ada permintaan ke server dan tidak memakai waktu server. Diperbarui tiap 1 detik, **berhenti saat tab tersembunyi** (`visibilitychange`) dan lanjut saat terlihat.
- Responsif: ≥ 992 px jam + tanggal; 768–991 px jam saja dengan ikon; < 768 px jam saja tanpa ikon (ukuran lebih kecil). Tidak boleh membuat navbar membungkus (2.4).
- Aksesibilitas: `role="timer"`, `aria-live="off"` (tidak diumumkan tiap detik).

**Mode gelap/terang** (`#theme-toggle`, `public/js/app-theme.js`):
- Tombol ikon di navbar (`bx-moon` saat terang, `bx-sun` saat gelap), `aria-pressed`, dan `aria-label` ("Aktifkan mode gelap"/"Aktifkan mode terang").
- Tema disimpan di `localStorage.theme` (`'light'` | `'dark'`) dan diterapkan sebagai `data-bs-theme` pada `<html>` (Bootstrap 5.3 mengatur komponennya sendiri). Tanpa pilihan tersimpan dipakai preferensi perangkat (`prefers-color-scheme`) dan mengikuti perubahannya.
- **Diterapkan sebelum render pertama** oleh skrip kecil sinkron di `<head>` (sebelum CSS dimuat) agar tidak berkedip.
- `public/css/app.css` memakai variabel `--app-surface`, `--app-body-bg`, `--app-border-color`, `--app-menu-color`, `--app-muted` dengan nilai khusus di `[data-bs-theme="dark"]`; tidak ada warna latar tetap (`#fff`) pada kerangka. Dialog SweetAlert2 mengikuti tema aktif.
- Berlaku untuk halaman setelah login (`layouts/app`); halaman tamu dan halaman galat tetap tema terang.

## 2.11 Halaman tujuan setelah login (agent tidak melihat dashboard)

- Setiap pengguna punya **halaman tujuan** (`User::homeRoute()`): role `developer` (Admin) → `dashboard`; pengguna ber-izin `inbox` (agent) → `inbox.index` (Conversations); selain itu → `dashboard`.
- Setelah login sukses, pengguna **langsung** diarahkan ke halaman tujuannya (satu redirect). Pengguna yang sudah login dan membuka `/login` juga dialihkan ke halaman tujuannya. Logo/nama di kepala sidebar menaut ke halaman tujuan.
- **Dashboard disembunyikan dari agent**: tanpa menu Dashboard, dan `GET /dashboard` oleh pengguna yang halaman tujuannya bukan dashboard dialihkan ke halaman tujuannya (bukan 403). `GET /` tetap dialihkan ke `/dashboard` (lalu ke halaman tujuan bagi agent).

