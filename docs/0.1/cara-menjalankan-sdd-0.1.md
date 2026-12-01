# Cara Menjalankan SDD 0.1 (panduan + prompt siap tempel)

> **Bukan bagian SDD.** Berkas ini acuan alur kerja untuk membangun ulang sistem dari `docs/0.1`. Bagian I menjelaskan fase dan alasannya (skill Superpowers); Bagian II berisi prompt: 13.A satu prompt otomatis, atau 13.1–13.4 ditempel manual bertahap. Berkas ini ikut disalin ke folder bangun ulang supaya agen bisa membacanya; jangan dianggap spesifikasi perilaku sistem.
> Spesifikasi dipecah per fitur: folder `T0-…` sampai `T10-…` di `docs/0.1/`, masing-masing berisi `SDD.md` (lingkup, prasyarat, tes, kriteria selesai) dan berkas spesifikasinya. Urutan tugas, batasan global, dan T12 ada di `docs/0.1/11-rencana-implementasi.md`.
>
> **Mode eksekusi saat ini: agen hanya menulis kode; pengujian dan peninjauan dilakukan pemilik secara manual di lokal. Aturannya ada di `docs/0.1/ATURAN-EKSEKUSI.md` dan menang atas semua instruksi menjalankan tes/instalasi di berkas ini (mis. `php -v`, `php artisan test`, `pint`, `composer create-project`, "verification dengan bukti keluaran").**

# Bagian I — Panduan eksekusi

## 12.1 Prasyarat (cek dulu, jangan lewati)

1. **PHP 8.3 + Composer + Node 20/22 harus terpasang.** Lingkungan audit tidak punya PHP, sehingga tes tidak pernah dijalankan. Tanpa PHP, TDD dan verifikasi di bawah tidak bisa berjalan. Cek: `php -v && composer -V && node -v`.
2. **Repo kosong/terpisah untuk hasil bangun ulang.** Jangan membangun di atas `main` produksi. Buat repo atau cabang baru (mis. `rebuild/sdd-0.1`) dan salin hanya `docs/0.1/` ke dalamnya.
3. **Front-end: Bootstrap saja, tanpa template.** Tidak ada aset yang perlu disiapkan: Bootstrap 5.3, Boxicons, Chart.js, dan SweetAlert2 dimuat dari CDN, dan kelas pengganti Sneat ditulis sendiri di `public/css/app.css` (002.2 (T4)). Jangan menyalin template Sneat ke repo bangun ulang.
4. **Bahan data:** salin file seeder yang dirujuk di 06.10 (teks KB tidak diulang di SDD).
5. **Putuskan cacat D1–D19 lebih dulu** (`00-pendahuluan.md` 0.4): per cacat tulis "reproduksi" atau "perbaiki". Simpan keputusan di `docs/0.1/KEPUTUSAN.md`. Skill tidak boleh memutuskannya sendiri.
6. **Rahasia:** jangan masukkan `GHL_API_KEY`, kunci AI, atau `APP_KEY` produksi ke repo/percakapan. Jangan `key:generate` pada database berisi data.

## 12.2 Peta skill → fase

| Fase | Skill | Hasil |
|---|---|---|
| A. Persetujuan desain | `brainstorming` | SDD ditetapkan sebagai desain tersetujui (gerbang wajib) |
| B. Isolasi kerja | `using-git-worktrees` | worktree/cabang terpisah |
| C. Rencana | `writing-plans` | rencana bertahap T0–T12 dari `11-rencana-implementasi.md` |
| D. Eksekusi | `subagent-driven-development` (utama) atau `executing-plans` | kode per tugas |
| E. Tiap fitur | `test-driven-development` | tes Pest dari Kriteria penerimaan, lalu implementasi |
| F. Bila gagal | `systematic-debugging` | akar masalah sebelum perbaikan |
| G. Paralel (opsional) | `dispatching-parallel-agents` | T3/T4/T5 bersamaan |
| H. Penutupan tugas | `verification-before-completion`, `requesting-code-review` | bukti selesai + tinjauan |
| I. Selesai | `finishing-a-development-branch` | keputusan merge/PR |

Aturan Superpowers yang berlaku di sini: skill proses (`brainstorming`, `systematic-debugging`) dipanggil **sebelum** skill implementasi; dan **tidak ada kode produk ditulis sebelum desain disetujui**.

## 12.3 Langkah demi langkah

### Fase A — Setujui SDD sebagai desain (`brainstorming`)
Skill ini menahan semua pembangunan sampai ada dokumen desain yang disetujui. Karena SDD 0.1 *adalah* desainnya, jangan minta skill merancang ulang. Beri perintah:

```
Gunakan skill brainstorming. Desain sistem sudah final dan tertulis di docs/0.1/00-pendahuluan.md
sampai docs/0.1/11-rencana-implementasi.md (+ KEPUTUSAN.md untuk cacat D1–D19).
Jangan merancang ulang dan jangan mengajukan pendekatan baru. Tugasmu: baca seluruh docs/0.1,
ringkas ke saya cakupan, asumsi, dan hal yang masih ambigu, lalu minta persetujuan saya.
Setelah saya setuju, anggap docs/0.1 sebagai dokumen desain yang disetujui dan lanjut ke writing-plans.
```
Jika skill mengajukan pertanyaan, jawab dari SDD; bila jawabannya "tidak ada di SDD", itu celah SDD — catat di `KEPUTUSAN.md`, jangan ditebak.

### Fase B — Isolasi (`using-git-worktrees`)
```
Gunakan skill using-git-worktrees. Buat worktree baru dari cabang kosong rebuild/sdd-0.1.
Semua pekerjaan berikutnya hanya di worktree itu.
```

### Fase C — Rencana (`writing-plans`)
```
Gunakan skill writing-plans. Spesifikasi = docs/0.1/. Buat rencana implementasi per tugas T0–T12
sesuai docs/0.1/11-rencana-implementasi.md. Untuk tiap tugas cantumkan: bagian SDD yang dirujuk,
berkas yang dibuat, tes Pest yang ditulis lebih dulu (diambil dari "Kriteria penerimaan" bagian terkait),
dan perintah verifikasi. Simpan rencana di docs/superpowers/plans/. Jangan menulis kode produk.
```
Periksa rencana: setiap tugas harus punya tes dari Kriteria penerimaan dan menyebut batasan global 1–8 (11).

### Fase D — Eksekusi
Pilih **`subagent-driven-development`** (tiap tugas dikerjakan subagen segar, ditinjau sebelum lanjut) karena SDD besar dan tiap bagian mandiri. Gunakan `executing-plans` bila Anda ingin satu sesi mengerjakan sendiri.

```
Gunakan skill subagent-driven-development untuk rencana di docs/superpowers/plans/.
Kerjakan berurutan T0 → T12. Setiap subagen WAJIB: (1) membaca hanya bagian SDD yang dirujuk tugasnya,
(2) memakai test-driven-development, (3) tidak mengubah apa pun di luar lingkup tugas,
(4) berhenti dan melapor bila SDD ambigu/bertentangan dengan kode yang ada, alih-alih menebak.
Jangan lanjut ke tugas berikutnya sebelum tugas ini lolos verification-before-completion.
```
Opsional (`dispatching-parallel-agents`): setelah T1 selesai, T3, T4, dan T5 tidak berbagi state → boleh paralel (11, peta dependensi). T6–T10 berurutan.

### Fase E — Pola TDD per tugas (`test-driven-development`)
Untuk setiap butir **Kriteria penerimaan** di bagian terkait:
1. Tulis tes Pest yang gagal (`tests/Feature` memakai `RefreshDatabase`, sqlite in-memory; jaringan di-fake dengan `Http::fake`, embedding dengan fake client).
2. Jalankan, pastikan gagal karena alasan yang benar.
3. Implementasi minimum sampai lulus. 4. Refaktor. 5. `vendor/bin/pint`.

Contoh tes yang **harus** ada (dari SDD): `receipt_display="REC67342"` untuk transaksi `succeeded` (03.9 #6); transaksi `pending` tidak tampil (03.9 #6); prompt LLM #1 memuat urutan bagian 05.5; `NO_CUSTOMER_MESSAGE` tanpa panggilan LLM (05.17 #1); `escalate-dynamic` tidak membuat `escalation_cases` (07.6 #1); konfirmasi kedua ke tim sama → 409 (07.6 #3); agent 403 di `/ai-center/*` (09.6 #1).
Untuk teks prompt dan regex: **salin dari lampiran 05a**, lalu buat tes snapshot yang membandingkan keluaran pabrik prompt dengan lampiran.

### Fase F — Bila ada kegagalan (`systematic-debugging`)
Jangan menebak perbaikan. Perintah:
```
Gunakan skill systematic-debugging untuk kegagalan ini: <tempel keluaran>. Temukan akar masalah dulu,
rujuk bagian SDD terkait, dan laporkan apakah penyebabnya kode, tes, atau SDD yang kurang/salah.
Jika SDD yang salah, usulkan koreksi SDD — jangan mengubah perilaku tanpa persetujuan saya.
```

### Fase H — Penutupan tiap tugas
```
Gunakan skill verification-before-completion untuk T<n>: jalankan php artisan test, vendor/bin/pint --test
(dan npm run build bila menyentuh aset), cocokkan setiap Kriteria penerimaan bagian <x>, lalu tampilkan
keluaran perintahnya. Jangan menyatakan selesai tanpa bukti keluaran.
```
Lalu `requesting-code-review`: minta tinjauan yang membandingkan hasil dengan bagian SDD tugas itu (bukan hanya gaya kode). Terapkan temuan sah; bila temuan meragukan, pakai `receiving-code-review` (verifikasi teknis, bukan setuju otomatis).

### Fase T12 — Verifikasi menyeluruh
Jalankan seluruh daftar T12 di `11-rencana-implementasi.md`. Tambahkan uji perbandingan terhadap sistem asli bila tersedia: skema (`migrate:fresh` vs dump `db_ai_email_assistant.sql`), daftar rute (`php artisan route:list` vs `routes/web.php` asli), dan daftar izin.

### Fase I — Penutupan (`finishing-a-development-branch`)
```
Gunakan skill finishing-a-development-branch. Semua tugas T0–T12 lolos verifikasi. Sajikan opsi
(merge/PR/tahan) dan jangan merge sendiri. Cabang deploy tidak boleh disentuh; promosi hanya main → deploy.
```

## 12.4 Aturan keras selama eksekusi

1. **SDD adalah sumber kebenaran; bila berbeda dari kode asli, kode asli pada commit `d109a14` menang** (lampiran 05a khususnya). Subagen melapor perbedaan, bukan memutuskan.
2. Jangan menambah fitur, "perbaikan", atau refaktor di luar SDD. Cacat D1–D19 hanya diubah sesuai `KEPUTUSAN.md`.
3. Satu tugas = satu komit (atau satu PR kecil); pesan komit berbahasa Inggris; UI berbahasa Indonesia.
4. Jangan menyentuh `Dockerfile`, `entrypoint.sh`, `CLAUDE.md`, `.github/workflows/ci.yml` tanpa konfirmasi eksplisit (dilindungi CODEOWNERS).
5. Jangan jalankan `db:seed` pada database berisi data (mereset password dev — D9). Jangan `key:generate` pada database berisi data.
6. Tidak ada panggilan jaringan nyata di tes (GHL, LLM) — semuanya `Http::fake`/fake client.
7. Teks yang berasal dari seeder/lampiran disalin, tidak ditulis ulang dari ingatan.

## 12.5 Template tugas untuk subagen

```
Tugas: T<n> — <judul> (docs/0.1/11-rencana-implementasi.md).
Baca: docs/0.1/<folder fitur>/SDD.md + spesifikasi di folder itu. Jangan baca/ubah di luar itu.
Keputusan cacat terkait: lihat docs/0.1/KEPUTUSAN.md (D<x>: reproduksi|perbaiki).
Langkah: TDD dari "Kriteria penerimaan" bagian itu → implementasi → pint → php artisan test.
Keluaran wajib: daftar berkas, hasil tes (tempel keluaran), daftar butir SDD yang ambigu/bertentangan.
Larangan: menebak perilaku yang tidak tertulis; menambah fitur; menyentuh file terlindungi.
```

## 12.6 Yang tidak akan dijamin oleh cara ini

Sama seperti `00-pendahuluan.md` 0.6: UI hanya setingkat kontrak (hasil visual dapat berbeda), isi seeder harus disediakan (front-end tanpa Sneat, cukup Bootstrap — 002.2 (T4)), teks LLM tidak identik, dan perilaku API pihak ketiga dapat berubah. Hasil bangun ulang dianggap "sama" bila seluruh Kriteria penerimaan bagian 02–10 lolos dan batasan global (11) terpenuhi — bukan bila setiap baris kode identik.

---

# Bagian II — Prompt siap tempel

> Buka Claude Code di **folder Laravel baru** (bukan repo asli). Pilih 13.A (otomatis) atau tempel 13.1–13.4 berurutan. Ganti teks dalam `<…>` sebelum menempel.

## 13.A Prompt otomatis (satu prompt, dijalankan agen sampai selesai)

Dipakai bila Anda ingin agen menjalankan seluruh alur sendiri, fitur demi fitur. Syarat: persiapan 13.0 sudah selesai (termasuk `KEPUTUSAN.md` terisi dan berkas ini ikut tersalin di `docs/0.1/`). Tempel ini sekali di folder Laravel baru:

```
Baca docs/0.1/ATURAN-EKSEKUSI.md (menang atas semua yang lain), lalu docs/0.1/cara-menjalankan-sdd-0.1.md sebagai acuan alur. Spesifikasi sistem dipecah per fitur: tiap folder docs/0.1/T0-… sampai T10-… berisi SDD.md (lingkup, prasyarat, tes, kriteria selesai) dan berkas spesifikasinya. Aturan global ada di docs/0.1/11-rencana-implementasi.md dan keputusan cacat di docs/0.1/KEPUTUSAN.md.
Jalankan seluruh alur secara otomatis, satu fitur demi satu, tanpa menunggu saya:
1. Lakukan Prompt 1 (13.1), lalu Prompt 2 (13.2) — anggap persetujuan desain sudah saya berikan.
2. Untuk tiap folder berurutan T0, T1, T2, T3, T4, T5, T6, T7, T8, T9, T10: lakukan Prompt 3 (13.3) dengan <FITUR> = folder itu. Hanya mulai fitur bila prasyarat di SDD.md-nya sudah lolos verifikasi. Proyek Laravel sudah dibuat di folder ini; jangan buat ulang.
3. Setelah T10, kerjakan tahap T11 (deployment & CI; ada di docs/0.1/T0-fondasi-deployment/SDD.md), lalu verifikasi menyeluruh (13.4), lalu berhenti sebelum penutupan: jangan merge, jangan push; sajikan opsi merge/PR/tahan.
Semua aturan di bagian I (12.4, 12.5) dan 13.3 tetap berlaku: TDD, verifikasi dengan bukti keluaran, tinjauan kode, satu fitur satu komit (atau lebih kecil).
Berhenti dan lapor kepada saya HANYA bila: PHP/Composer/Node tidak memenuhi syarat; KEPUTUSAN.md kosong; SDD ambigu/bertentangan dan tidak bisa diputuskan dari KEPUTUSAN.md (catat di "Celah SDD" lalu lanjutkan fitur lain yang tidak bergantung padanya, bila ada); tes gagal setelah systematic-debugging; atau perlu menyentuh Dockerfile, entrypoint.sh, CLAUDE.md, .github/workflows/ci.yml.
Revisi spesifikasi: JANGAN ubah berkas spesifikasi di folder fitur. Semua temuan (celah, kesalahan, perbedaan SDD vs hasil) dicatat di docs/0.1/KEPUTUSAN.md bagian "Celah SDD" dan di docs/0.1/REVISI.md (folder fitur, bagian SDD, temuan, usulan teks koreksi). Saya yang akan memindahkan revisi final ke docs.
Di akhir tiap fitur tulis ringkasan satu paragraf ke docs/0.1/LAPORAN.md (berkas dibuat, hasil tes, celah, yang belum lolos), lalu langsung lanjut ke fitur berikutnya.
```

Hasil akhir yang Anda cek: kode di cabang `rebuild/sdd-0.1`, `LAPORAN.md`, `REVISI.md`, dan `KEPUTUSAN.md`. Revisi docs dipindahkan manual ke repo asli setelah Anda memeriksa sistemnya. Bila ingin mengecek hasil tiap fitur sebelum lanjut, jangan pakai 13.A: pakai 13.3 satu fitur per tempel.

## 13.0 Persiapan manual (dikerjakan Anda, bukan Claude)

```bash
# 1. Folder baru + git
mkdir ~/email-support-ai-rebuild && cd ~/email-support-ai-rebuild && git init

# 2. Salin spesifikasi dan seeder dari repo asli (SDD hanya merujuk judul seeder)
mkdir -p docs database/seeders
cp -r <path-repo-asli>/docs/0.1 docs/0.1
cp <path-repo-asli>/database/seeders/*.php database/seeders/
cp <path-repo-asli>/database/migrations/2026_08_18_000001_rework_refund_review_escalation_logic.php /tmp/   # teks instruksi refund; salin isinya saat T8

# 3. Pastikan PHP/Composer/Node ada
php -v && composer -V && node -v
```

Lalu buat `docs/0.1/KEPUTUSAN.md` dari template 13.5 (isi pilihan Anda untuk D1–D19). **Jangan lanjut sebelum file ini terisi.**

Opsional tetapi disarankan: **jangan** menyalin kode aplikasi asli (`app/`, `resources/`, `public/js/`) ke folder baru. Dengan begitu hasilnya benar-benar dibangun dari SDD, sehingga celah SDD terlihat.

---

## 13.1 Prompt 1 — Pemeriksaan awal (tempel pertama)

```
Baca docs/0.1/ATURAN-EKSEKUSI.md dulu; aturannya menang atas langkah di bawah. Kamu hanya menulis kode; saya yang menjalankan dan menguji secara lokal. Jangan menjalankan php, composer, node, npm, artisan, atau tes.
Kita akan membangun ulang sebuah aplikasi Laravel 13 (PHP 8.3) HANYA dari spesifikasi di docs/0.1/.
Ini folder baru; tidak ada kode aplikasi lama di sini.

Sebelum apa pun, lakukan pemeriksaan (tanpa menulis kode produk):
1. Periksa isi folder kerja ini (hanya baca berkas, tanpa menjalankan perintah PHP/Composer/Node): pastikan kerangka Laravel sudah ada (artisan, composer.json, app/, routes/, bootstrap/app.php) dan catat versi laravel/framework di composer.json. Jika kerangka belum ada, berhenti dan beri tahu saya.
2. Baca docs/0.1/00-pendahuluan.md dan docs/0.1/11-rencana-implementasi.md, lalu cek apakah berkas ini ada:
   folder docs/0.1/T0-… s.d. T10-… (tiap folder berisi SDD.md + spesifikasi), docs/0.1/KEPUTUSAN.md, database/seeders/*.php. Laporkan yang tidak ada.
3. Baca docs/0.1/KEPUTUSAN.md dan pastikan setiap cacat D1–D19 punya pilihan "reproduksi" atau "perbaiki".
   Laporkan yang masih kosong.
4. Rangkum dalam maksimal 15 baris: ruang lingkup, 5 risiko terbesar, dan apa saja yang belum jelas.
Jangan membuat proyek Laravel, jangan install apa pun, jangan menulis kode produk. Tunggu instruksi saya.
```

## 13.2 Prompt 2 — Persetujuan desain + isolasi + rencana (tempel setelah Prompt 1 beres)

```
Gunakan skill superpowers:brainstorming dalam mode penegasan, bukan perancangan ulang.
Desain sistem sudah final dan tertulis di docs/0.1/ (00, 11, dan folder T0 sampai T10 beserta SDD.md-nya) plus docs/0.1/KEPUTUSAN.md.
Jangan mengusulkan arsitektur, framework, atau pendekatan baru. Tugasmu hanya: menegaskan pemahamanmu,
menyebut celah/ambiguitas yang kamu temukan di SDD (kutip bagiannya), lalu meminta persetujuan saya.
Aturan yang berlaku: frontend memakai Bootstrap 5.3 CDN saja tanpa template (docs/0.1/T4-kerangka-antarmuka/02-kerangka-antarmuka.md, bagian 02.2);
bila SDD dan perilaku yang tertulis bertentangan, laporkan, jangan menebak.

Setelah saya menjawab "setuju":
1. Gunakan skill superpowers:using-git-worktrees untuk membuat worktree dari cabang rebuild/sdd-0.1.
2. Gunakan skill superpowers:writing-plans. Spesifikasi = docs/0.1/. Buat rencana per tugas T0–T12 sesuai
   docs/0.1/11-rencana-implementasi.md. Tiap tugas: bagian SDD yang dirujuk, berkas yang dibuat, tes Pest
   yang ditulis lebih dulu (diambil dari "Kriteria penerimaan" bagian terkait), perintah verifikasi.
   Simpan di docs/superpowers/plans/. Jangan menulis kode produk.
Berhenti setelah rencana jadi dan tunjukkan ringkasannya.
```

## 13.3 Prompt 3 — Eksekusi bertahap (tempel setelah rencana Anda setujui)

Kerjakan **satu fitur (satu folder) per tempel**, lalu cek hasilnya sebelum lanjut. Urutan folder: T0 → T1 → T2 → T3 → T4 → T5 → T6 → T7 → T8 → T9 → T10, lalu tahap T11 (di folder T0) dan verifikasi akhir. T3, T4, T5 boleh paralel setelah T1.

```
Aturan: docs/0.1/ATURAN-EKSEKUSI.md menang (hanya tulis kode+tes; jangan menjalankan tes/composer/artisan/pint; akhiri dengan laporan di LAPORAN.md lalu berhenti).
Gunakan skill superpowers:subagent-driven-development untuk rencana di docs/superpowers/plans/.
Kerjakan HANYA fitur: <FITUR>.   (nama folder di docs/0.1, mis. T2-autentikasi)
Mulai dengan membaca docs/0.1/<FITUR>/SDD.md, lalu berkas spesifikasi di folder itu dan rujukan silangnya (bagian bernomor di folder lain). Pastikan prasyarat di SDD.md sudah selesai.

Aturan untuk setiap subagen:
- Baca hanya folder fitur ini dan rujukan silangnya. Jangan membaca atau meniru kode lain.
- Pakai superpowers:test-driven-development: tulis tes Pest dari bagian "Tes yang harus ada" di SDD.md dan "Kriteria penerimaan" spesifikasinya, lihat gagal, implementasi minimum, lulus, lalu vendor/bin/pint.
- Teks prompt dan pola regex: SALIN dari docs/0.1/T7-pipeline-generate-reply/05a-lampiran-teks-prompt-dan-pola.md; buat tes snapshot yang membandingkan keluarannya dengan lampiran.
- Teks seeder: SALIN dari database/seeders; jangan menulis ulang dari ingatan.
- Perilaku yang tercantum di register cacat D1–D19 mengikuti docs/0.1/KEPUTUSAN.md (cacat terkait fitur ada di tabel SDD.md).
- Jaringan di tes selalu di-fake (Http::fake / fake client). Jangan memakai kunci API nyata.
- Jangan menambah fitur atau refaktor di luar SDD. Jangan menyentuh Dockerfile, entrypoint.sh, CLAUDE.md, .github/workflows/ci.yml tanpa izin saya.
- Jangan menjalankan db:seed pada database berisi data, jangan key:generate pada database berisi data.
- Jika SDD ambigu, kosong, atau bertentangan: BERHENTI dan laporkan (kutip bagiannya). Jangan menebak.

Setelah fitur selesai: gunakan superpowers:verification-before-completion. Jalankan php artisan test,
vendor/bin/pint --test, dan cocokkan bagian "Selesai bila" di SDD.md serta SETIAP "Kriteria penerimaan"-nya; tempel keluaran perintahnya.
Jangan menyatakan selesai tanpa bukti. Lalu superpowers:requesting-code-review membandingkan hasil dengan spesifikasi fitur.
Satu fitur = satu komit (pesan komit berbahasa Inggris). Berhenti dan laporkan:
berkas yang dibuat, hasil tes, butir SDD yang ambigu, dan apa yang belum lolos.
```

Untuk T0, tambahkan satu kalimat: `Proyek Laravel sudah dibuat di folder ini; lanjutkan dari kerangka yang ada, jangan buat ulang; ikuti SDD.md tahap T0.` (Bila belum ada proyek: `composer create-project laravel/laravel` versi ^13.)

## 13.4 Prompt pendukung

**Bila ada tes/kegagalan:**
```
Gunakan skill superpowers:systematic-debugging untuk kegagalan ini:
<tempel keluaran>
Temukan akar masalah dulu. Rujuk bagian SDD terkait dan laporkan penyebabnya: kode, tes, atau SDD yang kurang/salah.
Jika SDD yang salah, usulkan koreksi teksnya; jangan mengubah perilaku tanpa persetujuan saya.
```

**Bila subagen melapor SDD ambigu (celah spesifikasi):**
```
Dari laporan tadi, buat daftar celah SDD (bagian, pertanyaan, pilihan yang masuk akal, rekomendasi).
Jangan menerapkan apa pun. Setelah saya memutuskan, catat keputusannya di docs/0.1/KEPUTUSAN.md bagian "Celah SDD".
```

**Verifikasi menyeluruh (setelah semua kelompok):**
```
Gunakan skill superpowers:verification-before-completion untuk seluruh sistem (T12 di docs/0.1/11).
Jalankan: php artisan test; vendor/bin/pint --test; migrate:fresh pada sqlite dan MySQL bila tersedia;
php artisan route:list. Lalu cocokkan SEMUA "Kriteria penerimaan" bagian 02–10 satu per satu dan tampilkan tabel
lulus/gagal. Periksa batasan global 1–8 di docs/0.1/11. Tambahan: grep -rni sneat resources public harus kosong.
```

**Penutupan:**
```
Gunakan skill superpowers:finishing-a-development-branch. Sajikan opsi (merge/PR/tahan). Jangan merge sendiri.
```

## 13.5 Template `docs/0.1/KEPUTUSAN.md`

```markdown
# Keputusan atas register cacat (00-pendahuluan 0.4)
Isi tiap baris dengan: reproduksi | perbaiki (+ catatan singkat).

| # | Ringkasan | Keputusan | Catatan |
|---|---|---|---|
| D1 | View emails.lupa-password tidak ada (lupa password 500) | | |
| D2 | Aksi reset_password/lookup_order/send_invoice sukses palsu | | |
| D3 | Dua UI mengedit konfigurasi Escalation (AI Center menimpa config, tanpa team) | | |
| D4 | Agent dapat DELETE kasus eskalasi | | |
| D5 | Thread >8000 karakter memotong pesan terbaru | | |
| D6 | ReplyValidator memeriksa status 'waiting' yang tidak pernah ada | | |
| D7 | forbidden_actions & 3 kolom ai_center_settings tidak berpengaruh | | |
| D8 | Keunikan kasus aktif tanpa indeks unik DB | | |
| D9 | UserSeeder mereset password dev | | |
| D10 | Tanpa throttle login; token reset tanpa kedaluwarsa | | |
| D11 | DEPLOY.md vs config/database.php soal SSL verify | | |
| D12 | GHL_CONVERSATIONS_API_VERSION: default kode 2021-07-28 vs .env.example 2021-04-15 | perbaiki | default kode disamakan dengan .env.example (V12) |
| D13 | AiCenterSeeder/AiCenterEscalationSeeder tidak ikut DatabaseSeeder | | |
| D14 | Regenerate tanpa as_new_version menimpa draf | | |
| D15 | Receipt dipaksa berawalan REC pada beberapa jalur | | |
| D16 | Dashboard incoming/outgoing hanya dari Gmail (sumber Gmail dihapus, V9: perlu keputusan) | | |
| D17 | Kode mati (daftar di 00 0.4): bangun atau lewati | | |
| D18 | Event MessageReceived tanpa listener | | |
| D19 | AiConfigurationService::save() tanpa pemanggil | | |

## Celah SDD (diisi selama eksekusi)
| Bagian | Pertanyaan | Keputusan |
|---|---|---|
```

Saran isian cepat bila Anda ingin hasil yang **sama persis** dengan sistem lama: tulis `reproduksi` untuk semua kecuali D9 dan D17 (D9: `perbaiki` agar tidak ada password dev bawaan; D17: `lewati` kode mati). Untuk sistem yang **berfungsi benar**, pilih `perbaiki` pada D1, D2, D3, D4, D5, D6, D10.
