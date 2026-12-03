# T4 — Daftar Tugas (tasks)

> Prasyarat: T0 dan T2. UI berbahasa Indonesia; tampilan memakai template sistem lama (hasil pemetaan A2).

- [ ] **1. Layout** `layouts/app`: viewport, struktur sidebar/navbar/`main`/overlay/flash. (B1)
- [ ] **2. Sidebar** dari satu array menu: izin + `Route::has`, grup kosong tidak dirender, Conversations tanpa judul grup, menu Eskalasi satu tautan, logo bulat. (B2, B7, B9, B11)
- [ ] **3. Navbar**: nama + label peran, Profil, Logout (POST+CSRF), jam lokal, tombol tema. (B3, B10)
- [ ] **4. CSS dan responsif** `public/css/app.css` + `app-shell.js`: lipat sidebar (tersimpan), panel geser < 1200 px (Esc/latar/klik menu), tanpa scroll horizontal 320 px, `prefers-reduced-motion`. (B4, B5)
- [ ] **5. Halaman** Pengguna, Profil, `errors/*` memakai kerangka. (B8)
- [ ] **6. Template**: halaman memakai template sistem lama; kelas pengganti di `app.css` hanya untuk yang tidak disediakan template; tanpa galat konsol `bootstrap`/`Swal`. (B6)
- [ ] **7. Tes** sesuai `acceptance_criteria.md` bagian C; **8. Laporan** dan berhenti.

## Laporan tahap (diisi agen setelah selesai)

| Item | Isi |
|---|---|
| Berkas dibuat/diubah | |
| Tes ditulis dan butir yang dicakup | |
| Perintah untuk pemilik | `php artisan test --filter=Layout`, `npm run build` bila aset berubah, periksa manual 1280/1024/375/320 px, `vendor/bin/pint --test` |
| Paket baru | |
| Asumsi/celah baru | (catat juga di tabel celah `spec.md`) |
| Status | Belum dijalankan/diuji. |
| Usulan pesan komit (Inggris, satu tahap satu komit) | |

Setelah laporan: **jangan commit**, berhenti dan tunggu pemilik (`../exec_superpowers.md`, prompt T-4).
