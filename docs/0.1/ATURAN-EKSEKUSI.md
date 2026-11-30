# Aturan Eksekusi untuk Agen AI (berlaku untuk semua fitur T0–T10)

> **Berkas ini menang atas instruksi lain** di `docs/0.1` (termasuk `SDD.md` tiap fitur, `11-rencana-implementasi.md`, dan `cara-menjalankan-sdd-0.1.md`) bila ada yang bertentangan, terutama yang menyuruh menjalankan tes, memasang alat, atau memverifikasi dengan keluaran perintah. Aturan 3.10 (agen boleh merevisi berkas SDD langsung) juga menang atas larangan mengubah spesifikasi di `SDD.md` tiap fitur. Aturan 3.8 (cabang `main`) juga menang atas anjuran cabang/worktree `rebuild/sdd-0.1` di `cara-menjalankan-sdd-0.1.md`.

## 1. Peran agen: hanya menulis kode

Agen **hanya menghasilkan kode dan berkas** berdasarkan SDD. Pengujian, instalasi, dan peninjauan hasil dikerjakan pemilik secara manual di lingkungan lokalnya.

## 2. Yang TIDAK boleh dilakukan agen

- Memasang atau memeriksa PHP, Composer, Node, npm, MySQL, Docker, atau alat lain. **Jangan** menjalankan `php -v`, `composer -V`, `node -v`, dan sejenisnya, dan jangan berhenti karena alat itu tidak ada.
- Menjalankan `composer install/require/update`, `npm install/run`, `php artisan …` (termasuk `migrate`, `test`, `key:generate`, `db:seed`), `vendor/bin/pest`, `vendor/bin/pint`, `docker …`.
- Membuat proyek Laravel (`composer create-project`). **Kerangka Laravel sudah dibuat pemilik** di folder kerja; agen melanjutkan dari kerangka itu.
- Menyatakan "tes lolos", "sudah terverifikasi", atau "selesai dan teruji". Yang boleh dinyatakan hanya: "kode dan tes ditulis, **belum dijalankan**".
- Melakukan panggilan jaringan nyata atau memakai kunci API/rahasia apa pun.
- Commit, push, merge, atau menyentuh cabang `deploy` (commit dan push hanya dilakukan pemilik; lihat 3.9).
- Menyentuh `Dockerfile`, `entrypoint.sh`, `CLAUDE.md`, `.github/workflows/ci.yml` tanpa izin eksplisit (tahap T0/T11 yang memang membuatnya tetap perlu konfirmasi pemilik).

## 3. Yang HARUS dilakukan agen

1. Baca `SDD.md` fitur yang ditugaskan, spesifikasi di foldernya, dan rujukan silangnya. Kerjakan **satu fitur per sesi** sesuai urutan di `11-rencana-implementasi.md`; jangan mulai fitur yang prasyaratnya belum ada di repo.
2. Tulis kode produksi **dan** berkas tes Pest (daftar "Tes yang harus ada" di `SDD.md` + "Kriteria penerimaan" spesifikasi) sebagai berkas biasa. Pemilik yang akan menjalankannya. Tes memakai `Http::fake`/fake client; tidak ada jaringan nyata.
3. Karena `pint` tidak dijalankan, tulis kode mengikuti preset `laravel` (PSR-12, impor terurut, trailing comma di array multibaris, `declare` dan namespace benar) agar `pint --test` minim temuan.
4. Dependensi: bila fitur butuh paket baru, **ubah `composer.json`/`package.json` secara teks** dan catat di laporan agar pemilik menjalankan `composer update`/`npm install`. Jangan membuat/mengubah `composer.lock`.
5. Migrasi, seeder, dan konfigurasi ditulis sebagai berkas; jangan dijalankan. Teks prompt, regex, dan seeder **disalin** dari sumbernya (`05a`, `database/seeders`), tidak ditulis dari ingatan.
6. Cacat D1–D19 mengikuti `KEPUTUSAN.md`. Bila SDD ambigu atau bertentangan: **berhenti pada butir itu**, jangan menebak diam-diam: catat di `KEPUTUSAN.md` ("Celah SDD") dan revisi berkas SDD/spesifikasinya (lihat butir 10).
7. Jangan menambah fitur, refaktor, atau "perbaikan" di luar SDD.
8. **Cabang kerja adalah `main`.** Jangan membuat cabang baru (termasuk `rebuild/sdd-0.1`) maupun worktree baru; semua pekerjaan dilakukan langsung di `main`.
9. **Jangan commit dan jangan push.** Agen hanya menulis/mengubah berkas di working tree; `git add`, `git commit`, dan `git push` dilakukan pemilik sendiri. Agen boleh mengusulkan pesan komit berbahasa Inggris (satu fitur = satu komit) di `LAPORAN.md`.
10. **Revisi SDD dilakukan langsung di berkas SDD/spesifikasi, bukan di `REVISI.md`.** Bila ada celah, pertentangan, atau revisi dari pemilik, agen boleh mengubah `SDD.md` fitur dan berkas spesifikasinya (`01`–`10`, dst.) agar sesuai keputusan/revisi itu. Setelah pemilik menyetujui (lewat review/komit), berkas SDD tersebut dianggap final. Tiap perubahan SDD wajib dicatat di `KEPUTUSAN.md` dan disebut di `LAPORAN.md` (berkas + bagian yang diubah). `REVISI.md` tidak lagi diisi untuk butir baru; butir lama yang belum bisa diselesaikan agen tetap di sana sampai pemilik memberi informasinya. Pengecualian: jangan mengubah isi `ATURAN-EKSEKUSI.md` kecuali diminta pemilik.

## 4. Laporan akhir tiap fitur (wajib, ditulis ke `docs/0.1/LAPORAN.md`)

- Daftar berkas yang dibuat/diubah.
- Daftar tes yang ditulis dan butir kriteria penerimaan yang dicakup masing-masing.
- Perintah yang perlu pemilik jalankan untuk menguji fitur itu (mis. `php artisan migrate:fresh`, `php artisan test --filter=…`, `vendor/bin/pint --test`), tanpa dijalankan agen.
- Paket baru yang harus dipasang.
- Butir SDD yang ambigu/bertentangan dan asumsi yang diambil.
- Pernyataan eksplisit: **"Belum dijalankan/diuji."**

Setelah laporan, **berhenti**. Pemilik menguji lokal, meninjau, dan memutuskan lanjut ke fitur berikutnya.

## 5. Mengisi `JOURNEY.md` (tugas agen)

Setelah menulis `LAPORAN.md` untuk sebuah fitur, agen **menambahkan satu blok "Catatan langkah" di `JOURNEY.md`** (format di berkas itu), lalu mencentang baris langkahnya di tabel alur.

- **Sumber hanya apa yang benar-benar terlihat:** prompt dari pemilik pada sesi ini (ditempel **verbatim**, termasuk prompt tambahan atau perbaikan), serta tindakan dan laporan agen sendiri. Jangan merekonstruksi prompt dari ingatan atau menebak prompt yang tidak terlihat. Bila sesi baru dan prompt sebelumnya tidak terlihat, tulis `(tidak tercatat di sesi ini)`; jangan mengarang.
- **Diisi agen:** tanggal, prompt verbatim, beda dari prompt baku (bila terlihat), ringkasan keluaran (berkas dibuat, asumsi, butir SDD ambigu, rujuk `LAPORAN.md`), keputusan baru, revisi SDD yang diusulkan.
- **Dibiarkan untuk pemilik (tulis `(diisi pemilik)`):** hasil pengujian lokal, review manual, dan catatan waktu. Agen tidak menjalankan tes, jadi tidak boleh menulis hasilnya.
- Agen **menambah** blok baru; tidak menghapus atau menulis ulang isi yang sudah diisi pemilik. Bagian "Ringkasan lingkungan", "Pelajaran dan perubahan prompt", dan "Hasil akhir" adalah milik pemilik.
