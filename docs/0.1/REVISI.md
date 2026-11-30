# Revisi SDD yang belum dapat diselesaikan agen

> Sejak aturan 3.10 di `ATURAN-EKSEKUSI.md`, revisi SDD dilakukan langsung di berkas SDD/spesifikasi dan dicatat di `KEPUTUSAN.md`. Berkas ini hanya memuat butir lama yang membutuhkan informasi dari pemilik.
> R1–R3 dan R6–R9 sudah diterapkan ke SDD (T0 `SDD.md`; 04.9; 09.1–09.6; `T2/SDD.md`).

| # | Bagian | Masalah | Informasi yang dibutuhkan |
|---|---|---|---|
| R4 | 01 / T1 SDD | Tipe kolom banyak tabel tidak ditulis; jumlah 76 migrasi tak bisa direproduksi | Dump skema (`SHOW CREATE TABLE`) sebagai lampiran, lalu ganti "76 migrasi" dengan "migrasi yang menghasilkan skema akhir". |
| R5 | 01.9 | `RecommendedActionType` dan alias `coerce` tak tertulis lengkap | Daftar nilai enum dan tabel alias. |
