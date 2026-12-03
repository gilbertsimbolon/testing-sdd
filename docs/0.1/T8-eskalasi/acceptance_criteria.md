# T8 — Kriteria Penerimaan (acceptance_criteria)

> Dijalankan **pemilik**. Agen hanya menulis kode dan tes dan melapor "ditulis, belum dijalankan" (lihat `../execution_with_superpowers.md`). Tahap selesai bila semua butir lolos.

## A. Selesai bila

1. Template dapat dibuat/diubah/dihapus; tanpa tim/prioritas valid ditolak; key unik; kunci konfigurasi lain tetap.
2. Konfirmasi dari modal membuka tepat satu kasus `open` dengan tim dan prioritas dari template (klien yang mengirim `team` tidak berpengaruh), dan event `created`.
3. Konfirmasi kedua untuk (percakapan, tim) yang sama saat kasus belum selesai → 409 tanpa baris baru; tim lain → berhasil; setelah kasus pertama `resolved`/`closed` → berhasil dan kasus lama tidak berubah.
4. Template tanpa tim → 422 dan tidak ada kasus.
5. Kasus final tidak dapat dibuka kembali; tiap aksi (status, prioritas, catatan, resolve, close, update ke customer) menambah tepat satu event; tindakan tanpa perubahan tidak.
6. Update ke customer terkirim lewat GHL dan tercatat; GHL gagal → galat dan tidak tercatat.
7. Tanpa `manage escalations` → 403 di semua rute; tanpa `manage ai center` → 403 di `types.*`.


## C. Tes Pest yang harus ada (ditulis lebih dulu)

`tests/Feature/Escalation/EscalationCaseServiceTest.php` (tim/prioritas dari template, tanpa tim, satu kasus belum selesai per tim, final tak dibuka kembali + event, no-op), `EscalationPagesTest.php` (daftar + filter + urutan, kosong, detail, aksi, update ke customer sukses/gagal, izin), `EscalationTypeTest.php` (buat + key unik, validasi, gabung konfigurasi + nonaktif, hapus + daftar, izin), serta tiga tes konfirmasi di `tests/Feature/Inbox/EscalationSummaryTest.php`.


## Bukti selesai (diisi pemilik)

| Butir | Hasil | Tanggal |
|---|---|---|
| A | (diisi pemilik) | |
| C | (diisi pemilik) | |
