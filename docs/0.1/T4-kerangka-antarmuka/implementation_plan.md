# T4 — Rencana Implementasi (implementation_plan)

## Keadaan awal (diaudit statis, belum dijalankan)

| Komponen | Berkas di repo | Status |
|---|---|---|
| Layout | `resources/views/layouts/{app,guest}.blade.php` | ada |
| Partial | `resources/views/partials/{navbar,sidebar}.blade.php` | ada |
| Halaman | `dashboard`, `users/*`, `profile/*`, `errors/*`, `inbox/index` (kerangka, kini diisi T6) | ada |
| JS kerangka | `public/js/{app-shell,app-clock,app-theme,confirm-forms}.js` | ada |
| CSS | `public/css/app.css` (kelas pengganti; pada sistem lama diganti pemakaian template) | ada |
| Tes | `tests/Feature/Layout/{AppLayoutTest,AppPagesTest,HomeRedirectTest}.php` | ada |

## Keputusan yang mengikat (dari eksekusi)

- **Template**: sistem lama memakai template-nya sendiri (menurut docs asli: Sneat); halaman baru mengikuti struktur docs dengan template itu. Kelas pengganti di `app.css` dan CDN Bootstrap hanya dipakai bila repo tidak punya template.
- Tidak ada Gmail; Conversations adalah menu tanpa judul grup (V9, V10).
- Sidebar dibangun dari satu array menu; item muncul hanya bila izin terpenuhi **dan** `Route::has(nama)` (G27). Nama rute yang dipakai tugas lain: `inbox.index`, `escalations.index`, dst. (G30).
- Menu **Eskalasi** satu tautan ke konfigurasi template, tersembunyi bagi agent; daftar kasus dari rail Conversations (V71). Menu **Placeholder** terpisah (V72).
- Agent login langsung ke Conversations; Dashboard hanya Admin (V11). Dashboard/Reports final **dihapus dari lingkup** (V76): `DashboardController` tetap placeholder.
- Jam lokal dan mode gelap/terang di navbar (`localStorage.theme`, diterapkan sebelum render pertama).
- Breakpoint, lebar panel (`min(280px,85vw)`), target sentuh 44 px, dan `100dvh` adalah nilai acuan agen (G27); perilaku JS responsif tidak diuji Pest, diperiksa manual pada 1280/1024/375/320 px.

## Urutan langkah

1. Audit layout dan struktur 2.3 (tugas 1), sidebar 2.5 (tugas 2), navbar dan jam/tema 2.10 (tugas 3).
2. Audit CSS dan responsif 2.2, 2.6 (tugas 4); aksesibilitas 2.8.
3. Halaman Pengguna/Profil/galat memakai kerangka (tugas 5); tes dan laporan (tugas 6–7).

## Risiko

| Risiko | Mitigasi |
|---|---|
| Aset template ganda atau kelas yang tidak ada di template | dipetakan di tugas 1; jangan menyalin template baru ke repo |
| Item sidebar mengacu rute yang belum ada | dilewati lewat `Route::has` |
| JS tak teruji Pest | daftar periksa manual 1280/1024/375/320 px oleh pemilik |
