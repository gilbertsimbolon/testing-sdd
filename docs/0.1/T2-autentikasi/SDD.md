# T2 — Autentikasi, Peran, Izin, Pengguna

> **Baca dulu `../ATURAN-EKSEKUSI.md` (agen hanya menulis kode; tidak menjalankan tes/instalasi; menang atas instruksi di bawah).**
>
> SDD fitur. Dikerjakan **sendirian**: baca berkas ini, spesifikasi di folder ini, dan rujukan silang yang tercantum. Aturan global (batasan 1–8) ada di `../11-rencana-implementasi.md`; keputusan cacat ada di `../KEPUTUSAN.md`.

| | |
|---|---|
| **Tugas** | T2 |
| **Prasyarat (harus selesai dulu)** | T0, T1 |
| **Spesifikasi di folder ini** | `09-autentikasi-dan-izin.md` |
| **Rujukan silang (bagian di folder lain)** | 02 di T4 (layout/sidebar tempat menu), 01.1 (tabel pengguna & izin) |
| **Cacat terkait (lihat KEPUTUSAN.md)** | D1 (view `lupa-password`), D9 (UserSeeder), D10 (throttle & kedaluwarsa token), D4 (izin `manage escalations` dipakai agent) |

## Yang dibangun
> **Revisi V11:** agent yang login langsung ke Conversations dan tidak melihat Dashboard (T4 02.11); Admin tetap ke Dashboard.
> **Revisi (disetujui pemilik):** `GET /` → `/dashboard`; dashboard sementara dengan teks per role + tombol Logout; seeder hanya `administrator@katalis.app` dan `agent@katalis.app` (password `password`); halaman tamu bergaya dengan logo `public/img/logo.png` dan judul dari `APP_NAME`; keputusan D1 reproduksi, D9 dan D10 diperbaiki. Rincian di 09.1, 09.4, 09.6. View `users/*` dan form profil dibuat di T6.

Login/logout/profil/reset password (9.1), `RolePermissionSeeder` dan peta rute→izin (9.2), `Gate::before` (`manage everything`), `UserController` + `StoreUserRequest`/`UpdateUserRequest` (9.3), akun bawaan seeder (9.4), aturan rahasia (9.5). Manajemen pengguna dibangun di sini, bukan di T10.

## Selesai bila
kriteria 09.6 lolos.

## Tes yang harus ada (Pest, ditulis lebih dulu)
- agent 403 di `/ai-center/*`, `/users`, `POST /escalations/types` (09.6 #1).
- developer lolos semua rute (#2); tidak dapat menghapus diri sendiri (#3).
- Login gagal: pesan persis `Email atau password yang Anda masukkan salah.` + input email dipertahankan (#4).
- Token reset salah → pesan Indonesia; token dihapus setelah dipakai (#5).
- Percakapan GHL tidak dibatasi per pengguna (#6; diuji di T6).
- `GET /` tamu → login; teks per role + tombol Logout; seeder hanya dua akun (password `password`); judul kartu dari `APP_NAME`; throttle login 5/menit; token reset >60 menit ditolak (#7–#8, #5).

## Aturan
- Salin teks/regex/seeder dari sumbernya (lampiran 05a, `database/seeders`); jangan menulis ulang dari ingatan. Jaringan di tes selalu di-fake.
- SDD ambigu atau bertentangan → catat di `../KEPUTUSAN.md` ("Celah SDD") dan `../REVISI.md`, jangan menebak dan jangan mengubah berkas spesifikasi.
- Di luar lingkup fitur ini: jangan diubah.
