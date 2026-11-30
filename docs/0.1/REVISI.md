# Revisi SDD yang diusulkan

| # | Bagian | Masalah | Usulan |
|---|---|---|---|
| R1 | `T0/SDD.md` vs `11-rencana` | Dockerfile, entrypoint, compose prod, nginx disebut di T0 dan T11 | Tegaskan satu tahap pemilik per berkas (lihat KEPUTUSAN G1). |
| R2 | 10.7 | Nama kelas middleware `admin`/`nostore.json` tanpa namespace | Tulis FQCN. |
| R3 | 04.9 | Bentuk `config/ai_pricing.php` tidak ditulis | Tulis contoh array. |
| R4 | 01 / T1 SDD | Tipe kolom banyak tabel tidak ditulis; jumlah 76 migrasi tak bisa direproduksi | Sertakan dump skema (`SHOW CREATE TABLE`) sebagai lampiran; ganti "76 migrasi" dengan "migrasi yang menghasilkan skema akhir". |
| R5 | 01.9 | `RecommendedActionType` dan alias `coerce` tak tertulis lengkap | Tulis daftar nilai enum dan tabel alias. |
