# Revisi SDD yang diusulkan

| # | Bagian | Masalah | Usulan |
|---|---|---|---|
| R1 | `T0/SDD.md` vs `11-rencana` | Dockerfile, entrypoint, compose prod, nginx disebut di T0 dan T11 | Tegaskan satu tahap pemilik per berkas (lihat KEPUTUSAN G1). |
| R2 | 10.7 | Nama kelas middleware `admin`/`nostore.json` tanpa namespace | Tulis FQCN. |
| R3 | 04.9 | Bentuk `config/ai_pricing.php` tidak ditulis | Tulis contoh array. |
| R4 | 01 / T1 SDD | Tipe kolom banyak tabel tidak ditulis; jumlah 76 migrasi tak bisa direproduksi | Sertakan dump skema (`SHOW CREATE TABLE`) sebagai lampiran; ganti "76 migrasi" dengan "migrasi yang menghasilkan skema akhir". |
| R5 | 01.9 | `RecommendedActionType` dan alias `coerce` tak tertulis lengkap | Tulis daftar nilai enum dan tabel alias. |
| R6 | 09.1 / T2 | Redirect login ke `dashboard` (T10) dan view `users/*` (layout T6) mendahului tahapnya | Pindahkan view/halaman ke T6/T10 atau tulis stub tahap T2 di SDD. |
| R7 | 09.2 | Peta rute→izin mencakup rute yang belum ada di T2; 09.6 #6 butuh T4/T6 | Pisahkan kriteria 09.6 per tahap. |
| R8 | 09.4 / 08.2 | Setelah revisi pemilik V1–V3: akun bawaan menjadi `administrator@katalis.app` dan `agent@katalis.app` (password `password`); `/` menuju login/dashboard | Perbarui 09.4 (dan 00.4 D9 bila perlu) agar sesuai; berkas spesifikasi tidak diubah agen. |
