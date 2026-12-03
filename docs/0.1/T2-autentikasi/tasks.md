# T2 — Daftar Tugas (tasks)

> Prasyarat: T0 dan T1 punya bukti selesai. Centang `[x]` hanya untuk yang ditulis agen.

- [ ] **1. Audit izin dan seeder** terhadap `spec.md` 9.2 dan 9.4 (20 izin, role developer/agent, dua akun). (B1, B2, B7)
- [ ] **2. Audit autentikasi 9.1**: pesan login persis, input email dipertahankan, throttle 5/menit, token reset (hapus setelah dipakai, kedaluwarsa 60 menit), logout via POST. (B4, B5, B8)
- [ ] **3. Audit pengguna dan profil 9.3**: CRUD pengguna hanya developer, tidak bisa menghapus diri sendiri, email unik; ganti password. (B1–B3)
- [ ] **4. Audit rahasia 9.5**: password/token tidak dirender atau dilog. (B7)
- [ ] **5. Tes**: tutup celah terhadap daftar di `acceptance_criteria.md` bagian C (TDD).
- [ ] **6. Laporan** (di bawah) dan berhenti.

## Laporan tahap (diisi agen setelah selesai)

| Item | Isi |
|---|---|
| Berkas dibuat/diubah | |
| Tes ditulis dan butir yang dicakup | |
| Perintah untuk pemilik | `php artisan test --filter=Auth`, `php artisan db:seed --class=RolePermissionSeeder` (hanya DB dev), `vendor/bin/pint --test` |
| Paket baru | |
| Asumsi/celah baru | (catat juga di tabel celah `spec.md`) |
| Status | Belum dijalankan/diuji. |
| Usulan pesan komit (Inggris, satu tahap satu komit) | |

Setelah laporan: **jangan commit**, berhenti dan tunggu pemilik (`../execution_with_superpowers.md` bagian 4, langkah 10).
