# T2 — Kriteria Penerimaan (acceptance_criteria)

> Dijalankan **pemilik**. Agen hanya menulis kode dan tes dan melapor "ditulis, belum dijalankan" (lihat `../execution_with_superpowers.md`). Tahap selesai bila semua butir lolos.

## A. Selesai bila

kriteria 09.6 lolos.


## B. Kriteria rinci


1. Pengguna `agent` login mendapat 403 pada `/ai-center/*`, `/users`, dan `POST /escalations/types`; dapat membuka `/inbox`, `/escalations`, `/reports`.
2. Pengguna `developer` lolos semua rute (termasuk bila izin tertentu dihapus dari role, karena `manage everything` + `Gate::before`).
3. Developer tidak dapat menghapus akunnya sendiri; email pengguna unik.
4. Login gagal menampilkan tepat pesan `Email atau password yang Anda masukkan salah.` dan mempertahankan input email.
5. Reset password dengan token salah/tidak ada/kedaluwarsa (>60 menit) gagal dengan pesan Indonesia di atas; token dihapus setelah dipakai.
6. Percakapan GHL tidak dibatasi per pengguna: semua pengguna ber-izin `inbox` dapat membukanya; tanpa izin → 403. *(Diuji di T6: butuh `AuthorizesConversationAccess`.)*
7. Membuka `/` sebagai tamu menampilkan halaman login; login sebagai developer/agent menampilkan "Anda berhasil login sebagai Admin"/"…Agent"; tombol Logout mengembalikan ke login; judul kartu login mengikuti `APP_NAME`; `db:seed` hanya membuat `administrator@katalis.app` dan `agent@katalis.app` (password `password`).
8. Login dibatasi 5 kegagalan/menit per email+IP.

> **Pembagian tahap:** T2 membangun rute auth, profil, `users`, dan `dashboard` sementara. Rute/izin area lain (`/ai-center`, `/inbox`, `/escalations`, `/reports`) dipasang oleh tahap masing-masing; di T2 butir 1–2 diuji dengan rute uji (*probe*) bermiddleware yang sama. View `users/*` dan form profil memakai `layouts/app` sehingga dibuat di T6.

## C. Tes Pest yang harus ada (ditulis lebih dulu)

- agent 403 di `/ai-center/*`, `/users`, `POST /escalations/types` (09.6 #1).
- developer lolos semua rute (#2); tidak dapat menghapus diri sendiri (#3).
- Login gagal: pesan persis `Email atau password yang Anda masukkan salah.` + input email dipertahankan (#4).
- Token reset salah → pesan Indonesia; token dihapus setelah dipakai (#5).
- Percakapan GHL tidak dibatasi per pengguna (#6; diuji di T6).
- `GET /` tamu → login; teks per role + tombol Logout; seeder hanya dua akun (password `password`); judul kartu dari `APP_NAME`; throttle login 5/menit; token reset >60 menit ditolak (#7–#8, #5).


## Bukti selesai (diisi pemilik)

| Butir | Hasil | Tanggal |
|---|---|---|
| A | (diisi pemilik) | |
| B | (diisi pemilik) | |
| C | (diisi pemilik) | |
