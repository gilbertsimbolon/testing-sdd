# Prompt Eksekusi dengan Superpowers (salin → tempel ke agen AI)

> **Untuk pelaksana:** buka Claude Code di folder proyek (`/home/user/testing-sdd`), lalu salin blok prompt di bawah **satu per satu, berurutan**, dan tempel ke agen. Tunggu agen selesai sebelum menempel prompt berikutnya. Tiap prompt memanggil skill Superpowers dengan namanya (`superpowers:…`).
> Aturan dan konteks ada di `introduction.md`; spesifikasi tiap tahap ada di folder `T<n>-…/`.
> `MODE` di semua prompt = `tulis-kode-saja` (agen tidak menjalankan tes; Anda yang menjalankannya). Bila lingkungan agen punya PHP, ganti kalimat "MODE" pada tiap prompt menjadi `jalankan-tes`.
> Repo lama yang diadaptasi: jalankan A lalu A2 (pemetaan) sebelum T0.
> Urutan tiap tahap: **1 Orientasi → 2 Rencana → 3 Eksekusi → 4 Verifikasi dan tinjauan → (Anda menjalankan tes) → lanjut tahap berikutnya.**

## 0. Prompt tunggal (otomatis, satu tempel untuk semuanya)

Pakai ini bila Anda ingin agen mengerjakan T0 sampai T8 sendiri tanpa menunggu. Perhatikan: agen tidak menjalankan tes (`MODE=tulis-kode-saja`), jadi "Bukti selesai" tetap harus Anda isi sesudahnya, dan kesalahan satu tahap bisa terbawa ke tahap berikutnya. Untuk repo lama sebaiknya jalankan di cabang terpisah (`git switch -c adopsi-sdd`). Bila Anda lebih suka memeriksa tiap tahap, lewati bagian ini dan pakai bagian A, A2, B.

```
Baca docs/0.1/introduction.md sampai habis. Lalu kerjakan SELURUH SDD v0.1 secara otomatis, tahap demi tahap, tanpa menunggu persetujuan saya, kecuali pada kondisi berhenti di bawah.

Aturan: MODE=tulis-kode-saja. Kamu hanya menulis kode dan tes. Jangan menjalankan php, composer, node, npm, artisan, pest, pint, atau docker. Jangan commit, push, atau merge. Jangan menyentuh CLAUDE.md. Jangan mengubah dependensi (composer.json/package.json) tanpa persetujuan saya. Tidak ada jaringan nyata atau key API asli di tes. Jangan menyatakan tes lolos; yang boleh kamu nyatakan hanya "kode dan tes ditulis, belum dijalankan".

Langkah 1 - Persiapan: gunakan skill superpowers:using-superpowers. Bila repo ini sistem lama yang sudah berjalan, ikuti docs/0.1/introduction.md bagian 6: gunakan skill superpowers:brainstorming (mode penegasan) untuk memetakan repo terhadap T0-T8 dan template yang dipakai (prompt A2 di docs/0.1/exec_superpowers.md), lalu perbarui tabel "Keadaan awal" di tiap implementation_plan.md. Docs menang atas struktur dan perilaku; template mengikuti sistem lama; perubahan skema hanya migrasi tambahan; kode lama yang tidak ada di docs tidak dihapus.

Langkah 2 - Untuk setiap tahap T0, T1, ..., T8 berurutan (T3, T4, T5 boleh paralel setelah T1 dengan superpowers:dispatching-parallel-agents), kerjakan folder docs/0.1/<tahap>/ dengan urutan skill ini:
  a. superpowers:brainstorming (mode penegasan): baca spec.md, implementation_plan.md, tasks.md, acceptance_criteria.md dan rujukan silangnya; periksa prasyarat; catat celah.
  b. superpowers:writing-plans: implementation_plan.md dan tasks.md ADALAH rencananya; audit kode terhadap spec.md; perbarui keduanya bila ada selisih; catat celah di tabel "Celah dan asumsi" pada spec.md.
  c. superpowers:executing-plans (atau superpowers:subagent-driven-development bila tugasnya banyak dan mandiri) dengan superpowers:test-driven-development: tulis tes Pest dari acceptance_criteria.md lebih dulu, lalu implementasi minimum. Hanya kerjakan yang ada di spec.md tahap itu. Centang [x] di tasks.md hanya untuk yang benar-benar ditulis.
  d. superpowers:verification-before-completion: cocokkan setiap butir acceptance_criteria.md dengan berkas yang ditulis (laporkan "ditulis, belum dijalankan"). Lalu superpowers:requesting-code-review terhadap spec.md; terapkan temuan yang sah (superpowers:receiving-code-review untuk yang meragukan).
  e. Isi tabel "Laporan tahap" di akhir tasks.md (berkas, tes, perintah untuk saya, asumsi, usulan pesan komit berbahasa Inggris). Lanjut ke tahap berikutnya.

BERHENTI dan tanya saya HANYA bila: (1) spesifikasi ambigu atau bertentangan dan tidak bisa diputuskan dari spec.md; (2) perilaku sistem lama berbeda dari docs dan penyamaannya akan menghapus atau mengubah fitur yang berjalan; (3) perlu mengubah dependensi, CLAUDE.md, atau menghapus kolom/tabel/kode lama; (4) ada pertentangan antar tahap yang tak bisa kamu putuskan. Untuk hal lain, ambil asumsi paling konservatif (pertahankan kode lama), catat di tabel "Celah dan asumsi", dan lanjut.

Setelah T8: tampilkan ringkasan dalam bahasa Indonesia: tahap yang selesai ditulis, daftar perintah tes yang harus saya jalankan per tahap, semua asumsi dan celah, hal yang butuh keputusan saya. Gunakan superpowers:finishing-a-development-branch hanya untuk menyajikan opsi; jangan merge atau commit.
```

Sesudahnya: jalankan perintah tiap tahap, isi "Bukti selesai" di acceptance_criteria.md, dan bila ada kegagalan pakai prompt C-1.

## A. Persiapan (sekali di awal)

```
Baca docs/0.1/introduction.md sampai habis (tujuan sistem, pengaturan, aturan, format folder, urutan tahap).
Gunakan skill superpowers:using-superpowers. Jangan menulis kode apa pun dulu.
Jawab singkat dalam bahasa Indonesia: (1) tujuan sistem, (2) urutan tahap, (3) lima aturan terpenting, (4) apakah repo sudah berisi kode untuk T0–T8 (periksa app/, routes/, tests/ tanpa menjalankan perintah PHP). Lalu berhenti.
```

## A2. Pemetaan sistem lama dan template (hanya bila docs dimasukkan ke repo yang sudah berjalan)

Jalankan **sekali**, setelah A dan sebelum T0. Agen hanya membaca; tidak mengubah berkas apa pun.

```
Baca docs/0.1/introduction.md bagian 6 (adaptasi ke sistem lama). Gunakan skill superpowers:brainstorming dalam mode penegasan. MODE=tulis-kode-saja: hanya baca berkas, jangan jalankan php, composer, node, npm, artisan, pest, pint. Jangan mengubah, membuat, atau menghapus berkas dulu.
Petakan repo ini terhadap docs/0.1/T0 sampai T8. Untuk tiap tahap buat tabel: komponen di spec.md | status (sudah ada dan sesuai / ada tetapi berbeda / belum ada / ada tetapi tidak ada di docs) | berkas di repo | catatan perbedaan. Perhatikan nama rute, namespace model, struktur tabel, dan izin.
Buat juga inventaris TEMPLATE: template UI apa yang dipakai (nama, lokasi aset di public/, layout Blade induk, kelas shell layout/sidebar/navbar, komponen yang dipakai di halaman inbox), dan petakan kelas yang dibutuhkan docs (T4 bagian 2.2: shell layout, menu sidebar, bg-label-*, avatar*, btn-icon, app-brand*, skrip sidebar) ke padanannya di template itu. Tandai yang tidak disediakan template.
Tampilkan hasilnya, tandai hal yang butuh keputusan saya (mis. perbedaan perilaku, kode yang tidak ada di docs), lalu tunggu persetujuan. Setelah saya setuju, hasil pemetaan menggantikan tabel "Keadaan awal" di tiap implementation_plan.md.
```

## B. Prompt per tahap

### T0 — Fondasi

Folder: `docs/0.1/T0-fondasi/` · Prasyarat: —

**T0-1 · Orientasi (superpowers:brainstorming)**
```
Kerjakan tahap T0 dari docs/0.1/. Folder: docs/0.1/T0-fondasi/.
MODE=tulis-kode-saja: kamu hanya menulis kode dan tes; jangan menjalankan php, composer, node, npm, artisan, pest, pint, docker. Jangan commit, push, atau merge. Aturan lengkap ada di docs/0.1/introduction.md bagian 2.
Baca spec.md, implementation_plan.md, tasks.md, dan acceptance_criteria.md di folder itu, serta rujukan silangnya. Pastikan prasyarat (—) sudah ada di repo. Bila repo ini sistem lama yang diadaptasi, ikuti hasil pemetaan A2 dan aturan adaptasi di docs/0.1/introduction.md bagian 6.
Gunakan skill superpowers:brainstorming dalam mode penegasan, BUKAN perancangan ulang: desain sudah final. Ringkas pemahamanmu dalam maksimal 10 baris, sebut celah atau ambiguitas (kutip bagiannya), lalu tunggu persetujuan saya. Jangan menulis kode.
Catatan tahap: kerangka Laravel sudah ada; audit lalu tutup celah, jangan buat ulang. Topik container, server, dan penerapan tidak ada di tahap ini.
```

**T0-2 · Rencana (superpowers:writing-plans)** — tempel setelah Anda menyetujui ringkasan
```
Setuju. Gunakan skill superpowers:writing-plans untuk tahap T0. implementation_plan.md dan tasks.md di docs/0.1/T0-fondasi/ ADALAH rencananya; jangan buat rencana kedua.
Audit kode di repo terhadap spec.md (tugas 1 di tasks.md): bandingkan, jangan menulis ulang yang sudah sesuai. Perbarui implementation_plan.md dan tasks.md bila audit menemukan selisih (tabel "Keadaan awal" dan daftar tugas), dan catat celah di tabel "Celah dan asumsi" pada spec.md. Tampilkan daftar selisih dan tugas yang akan dikerjakan, lalu tunggu persetujuan saya. Jangan menulis kode produk.
```

**T0-3 · Eksekusi (superpowers:executing-plans + superpowers:test-driven-development)**
```
Setuju. Gunakan skill superpowers:executing-plans (atau superpowers:subagent-driven-development bila tugasnya banyak dan mandiri) untuk mengerjakan tasks.md di docs/0.1/T0-fondasi/ berurutan.
Gunakan skill superpowers:test-driven-development: untuk tiap butir di acceptance_criteria.md, tulis tes Pest lebih dulu (bagian "Tes Pest yang harus ada"), lalu implementasi minimum. Jaringan di tes selalu di-fake (Http::fake); jangan pakai kunci API asli; ikuti preset Pint laravel dan pola berkas sekitarnya.
Hanya kerjakan yang ada di spec.md tahap ini: jangan tambah fitur, jangan refaktor di luar lingkup, jangan ubah dependensi tanpa persetujuan saya. Bila spec ambigu atau bertentangan, berhenti pada butir itu dan tanyakan.
Centang [x] di tasks.md hanya untuk yang benar-benar ditulis, dengan catatan satu baris. Berhenti setelah semua tugas kode selesai.
```

**T0-4 · Verifikasi dan tinjauan (superpowers:verification-before-completion + superpowers:requesting-code-review)**
```
Gunakan skill superpowers:verification-before-completion untuk T0. Karena MODE=tulis-kode-saja, jangan menjalankan tes: cocokkan SETIAP butir acceptance_criteria.md (A, B, C) dengan berkas yang ditulis dan laporkan tiap butir sebagai "ditulis, belum dijalankan" atau "belum tercakup". Jangan menyatakan "lolos" atau "teruji".
Lalu gunakan skill superpowers:requesting-code-review: bandingkan hasil dengan spec.md tahap ini (bukan hanya gaya kode). Terapkan temuan yang sah; untuk temuan yang meragukan pakai superpowers:receiving-code-review (verifikasi teknis dulu).
Terakhir isi tabel "Laporan tahap" di akhir tasks.md (berkas dibuat/diubah, tes dan butir yang dicakup, perintah untuk saya jalankan, paket baru, asumsi, "Belum dijalankan/diuji", usulan pesan komit berbahasa Inggris). Jangan commit. Berhenti dan tunggu saya.
```

**Setelah T0-4 (Anda):** jalankan perintah di "Laporan tahap", isi "Bukti selesai" di `acceptance_criteria.md`, lalu lanjut. Bila ada kegagalan, tempel prompt C-1 (debugging).

---

### T1 — Model data

Folder: `docs/0.1/T1-model-data/` · Prasyarat: T0

**T1-1 · Orientasi (superpowers:brainstorming)**
```
Kerjakan tahap T1 dari docs/0.1/. Folder: docs/0.1/T1-model-data/.
MODE=tulis-kode-saja: kamu hanya menulis kode dan tes; jangan menjalankan php, composer, node, npm, artisan, pest, pint, docker. Jangan commit, push, atau merge. Aturan lengkap ada di docs/0.1/introduction.md bagian 2.
Baca spec.md, implementation_plan.md, tasks.md, dan acceptance_criteria.md di folder itu, serta rujukan silangnya. Pastikan prasyarat (T0) sudah ada di repo. Bila repo ini sistem lama yang diadaptasi, ikuti hasil pemetaan A2 dan aturan adaptasi di docs/0.1/introduction.md bagian 6.
Gunakan skill superpowers:brainstorming dalam mode penegasan, BUKAN perancangan ulang: desain sudah final. Ringkas pemahamanmu dalam maksimal 10 baris, sebut celah atau ambiguitas (kutip bagiannya), lalu tunggu persetujuan saya. Jangan menulis kode.
Catatan tahap: skema akhir yang dinilai, bukan jumlah migrasi. Tanpa tabel Gmail dan tabel konfigurasi AI. Jangan hapus tabel fitur yang dibatalkan tanpa keputusan saya; jangan vendor:publish migrasi Spatie.
```

**T1-2 · Rencana (superpowers:writing-plans)** — tempel setelah Anda menyetujui ringkasan
```
Setuju. Gunakan skill superpowers:writing-plans untuk tahap T1. implementation_plan.md dan tasks.md di docs/0.1/T1-model-data/ ADALAH rencananya; jangan buat rencana kedua.
Audit kode di repo terhadap spec.md (tugas 1 di tasks.md): bandingkan, jangan menulis ulang yang sudah sesuai. Perbarui implementation_plan.md dan tasks.md bila audit menemukan selisih (tabel "Keadaan awal" dan daftar tugas), dan catat celah di tabel "Celah dan asumsi" pada spec.md. Tampilkan daftar selisih dan tugas yang akan dikerjakan, lalu tunggu persetujuan saya. Jangan menulis kode produk.
```

**T1-3 · Eksekusi (superpowers:executing-plans + superpowers:test-driven-development)**
```
Setuju. Gunakan skill superpowers:executing-plans (atau superpowers:subagent-driven-development bila tugasnya banyak dan mandiri) untuk mengerjakan tasks.md di docs/0.1/T1-model-data/ berurutan.
Gunakan skill superpowers:test-driven-development: untuk tiap butir di acceptance_criteria.md, tulis tes Pest lebih dulu (bagian "Tes Pest yang harus ada"), lalu implementasi minimum. Jaringan di tes selalu di-fake (Http::fake); jangan pakai kunci API asli; ikuti preset Pint laravel dan pola berkas sekitarnya.
Hanya kerjakan yang ada di spec.md tahap ini: jangan tambah fitur, jangan refaktor di luar lingkup, jangan ubah dependensi tanpa persetujuan saya. Bila spec ambigu atau bertentangan, berhenti pada butir itu dan tanyakan.
Centang [x] di tasks.md hanya untuk yang benar-benar ditulis, dengan catatan satu baris. Berhenti setelah semua tugas kode selesai.
```

**T1-4 · Verifikasi dan tinjauan (superpowers:verification-before-completion + superpowers:requesting-code-review)**
```
Gunakan skill superpowers:verification-before-completion untuk T1. Karena MODE=tulis-kode-saja, jangan menjalankan tes: cocokkan SETIAP butir acceptance_criteria.md (A, B, C) dengan berkas yang ditulis dan laporkan tiap butir sebagai "ditulis, belum dijalankan" atau "belum tercakup". Jangan menyatakan "lolos" atau "teruji".
Lalu gunakan skill superpowers:requesting-code-review: bandingkan hasil dengan spec.md tahap ini (bukan hanya gaya kode). Terapkan temuan yang sah; untuk temuan yang meragukan pakai superpowers:receiving-code-review (verifikasi teknis dulu).
Terakhir isi tabel "Laporan tahap" di akhir tasks.md (berkas dibuat/diubah, tes dan butir yang dicakup, perintah untuk saya jalankan, paket baru, asumsi, "Belum dijalankan/diuji", usulan pesan komit berbahasa Inggris). Jangan commit. Berhenti dan tunggu saya.
```

**Setelah T1-4 (Anda):** jalankan perintah di "Laporan tahap", isi "Bukti selesai" di `acceptance_criteria.md`, lalu lanjut. Bila ada kegagalan, tempel prompt C-1 (debugging).

---

### T2 — Autentikasi, peran, izin

Folder: `docs/0.1/T2-autentikasi/` · Prasyarat: T1

**T2-1 · Orientasi (superpowers:brainstorming)**
```
Kerjakan tahap T2 dari docs/0.1/. Folder: docs/0.1/T2-autentikasi/.
MODE=tulis-kode-saja: kamu hanya menulis kode dan tes; jangan menjalankan php, composer, node, npm, artisan, pest, pint, docker. Jangan commit, push, atau merge. Aturan lengkap ada di docs/0.1/introduction.md bagian 2.
Baca spec.md, implementation_plan.md, tasks.md, dan acceptance_criteria.md di folder itu, serta rujukan silangnya. Pastikan prasyarat (T1) sudah ada di repo. Bila repo ini sistem lama yang diadaptasi, ikuti hasil pemetaan A2 dan aturan adaptasi di docs/0.1/introduction.md bagian 6.
Gunakan skill superpowers:brainstorming dalam mode penegasan, BUKAN perancangan ulang: desain sudah final. Ringkas pemahamanmu dalam maksimal 10 baris, sebut celah atau ambiguitas (kutip bagiannya), lalu tunggu persetujuan saya. Jangan menulis kode.
Catatan tahap: D1 reproduksi, D9 dan D10 diperbaiki. Seeder hanya dua akun yang tertulis di spec.md; jangan jalankan seeder pada DB berisi data.
```

**T2-2 · Rencana (superpowers:writing-plans)** — tempel setelah Anda menyetujui ringkasan
```
Setuju. Gunakan skill superpowers:writing-plans untuk tahap T2. implementation_plan.md dan tasks.md di docs/0.1/T2-autentikasi/ ADALAH rencananya; jangan buat rencana kedua.
Audit kode di repo terhadap spec.md (tugas 1 di tasks.md): bandingkan, jangan menulis ulang yang sudah sesuai. Perbarui implementation_plan.md dan tasks.md bila audit menemukan selisih (tabel "Keadaan awal" dan daftar tugas), dan catat celah di tabel "Celah dan asumsi" pada spec.md. Tampilkan daftar selisih dan tugas yang akan dikerjakan, lalu tunggu persetujuan saya. Jangan menulis kode produk.
```

**T2-3 · Eksekusi (superpowers:executing-plans + superpowers:test-driven-development)**
```
Setuju. Gunakan skill superpowers:executing-plans (atau superpowers:subagent-driven-development bila tugasnya banyak dan mandiri) untuk mengerjakan tasks.md di docs/0.1/T2-autentikasi/ berurutan.
Gunakan skill superpowers:test-driven-development: untuk tiap butir di acceptance_criteria.md, tulis tes Pest lebih dulu (bagian "Tes Pest yang harus ada"), lalu implementasi minimum. Jaringan di tes selalu di-fake (Http::fake); jangan pakai kunci API asli; ikuti preset Pint laravel dan pola berkas sekitarnya.
Hanya kerjakan yang ada di spec.md tahap ini: jangan tambah fitur, jangan refaktor di luar lingkup, jangan ubah dependensi tanpa persetujuan saya. Bila spec ambigu atau bertentangan, berhenti pada butir itu dan tanyakan.
Centang [x] di tasks.md hanya untuk yang benar-benar ditulis, dengan catatan satu baris. Berhenti setelah semua tugas kode selesai.
```

**T2-4 · Verifikasi dan tinjauan (superpowers:verification-before-completion + superpowers:requesting-code-review)**
```
Gunakan skill superpowers:verification-before-completion untuk T2. Karena MODE=tulis-kode-saja, jangan menjalankan tes: cocokkan SETIAP butir acceptance_criteria.md (A, B, C) dengan berkas yang ditulis dan laporkan tiap butir sebagai "ditulis, belum dijalankan" atau "belum tercakup". Jangan menyatakan "lolos" atau "teruji".
Lalu gunakan skill superpowers:requesting-code-review: bandingkan hasil dengan spec.md tahap ini (bukan hanya gaya kode). Terapkan temuan yang sah; untuk temuan yang meragukan pakai superpowers:receiving-code-review (verifikasi teknis dulu).
Terakhir isi tabel "Laporan tahap" di akhir tasks.md (berkas dibuat/diubah, tes dan butir yang dicakup, perintah untuk saya jalankan, paket baru, asumsi, "Belum dijalankan/diuji", usulan pesan komit berbahasa Inggris). Jangan commit. Berhenti dan tunggu saya.
```

**Setelah T2-4 (Anda):** jalankan perintah di "Laporan tahap", isi "Bukti selesai" di `acceptance_criteria.md`, lalu lanjut. Bila ada kegagalan, tempel prompt C-1 (debugging).

---

### T3 — Lapisan provider AI

Folder: `docs/0.1/T3-ai-provider/` · Prasyarat: T1

**T3-1 · Orientasi (superpowers:brainstorming)**
```
Kerjakan tahap T3 dari docs/0.1/. Folder: docs/0.1/T3-ai-provider/.
MODE=tulis-kode-saja: kamu hanya menulis kode dan tes; jangan menjalankan php, composer, node, npm, artisan, pest, pint, docker. Jangan commit, push, atau merge. Aturan lengkap ada di docs/0.1/introduction.md bagian 2.
Baca spec.md, implementation_plan.md, tasks.md, dan acceptance_criteria.md di folder itu, serta rujukan silangnya. Pastikan prasyarat (T1) sudah ada di repo. Bila repo ini sistem lama yang diadaptasi, ikuti hasil pemetaan A2 dan aturan adaptasi di docs/0.1/introduction.md bagian 6.
Gunakan skill superpowers:brainstorming dalam mode penegasan, BUKAN perancangan ulang: desain sudah final. Ringkas pemahamanmu dalam maksimal 10 baris, sebut celah atau ambiguitas (kutip bagiannya), lalu tunggu persetujuan saya. Jangan menulis kode.
Catatan tahap: konfigurasi AI hanya dari config/ai.php (.env), enam AI_*, satu AI_API_KEY; tanpa tabel atau halaman pengaturan AI. Key palsu di tes; kode embedding/biaya yang tak terpakai dibiarkan.
```

**T3-2 · Rencana (superpowers:writing-plans)** — tempel setelah Anda menyetujui ringkasan
```
Setuju. Gunakan skill superpowers:writing-plans untuk tahap T3. implementation_plan.md dan tasks.md di docs/0.1/T3-ai-provider/ ADALAH rencananya; jangan buat rencana kedua.
Audit kode di repo terhadap spec.md (tugas 1 di tasks.md): bandingkan, jangan menulis ulang yang sudah sesuai. Perbarui implementation_plan.md dan tasks.md bila audit menemukan selisih (tabel "Keadaan awal" dan daftar tugas), dan catat celah di tabel "Celah dan asumsi" pada spec.md. Tampilkan daftar selisih dan tugas yang akan dikerjakan, lalu tunggu persetujuan saya. Jangan menulis kode produk.
```

**T3-3 · Eksekusi (superpowers:executing-plans + superpowers:test-driven-development)**
```
Setuju. Gunakan skill superpowers:executing-plans (atau superpowers:subagent-driven-development bila tugasnya banyak dan mandiri) untuk mengerjakan tasks.md di docs/0.1/T3-ai-provider/ berurutan.
Gunakan skill superpowers:test-driven-development: untuk tiap butir di acceptance_criteria.md, tulis tes Pest lebih dulu (bagian "Tes Pest yang harus ada"), lalu implementasi minimum. Jaringan di tes selalu di-fake (Http::fake); jangan pakai kunci API asli; ikuti preset Pint laravel dan pola berkas sekitarnya.
Hanya kerjakan yang ada di spec.md tahap ini: jangan tambah fitur, jangan refaktor di luar lingkup, jangan ubah dependensi tanpa persetujuan saya. Bila spec ambigu atau bertentangan, berhenti pada butir itu dan tanyakan.
Centang [x] di tasks.md hanya untuk yang benar-benar ditulis, dengan catatan satu baris. Berhenti setelah semua tugas kode selesai.
```

**T3-4 · Verifikasi dan tinjauan (superpowers:verification-before-completion + superpowers:requesting-code-review)**
```
Gunakan skill superpowers:verification-before-completion untuk T3. Karena MODE=tulis-kode-saja, jangan menjalankan tes: cocokkan SETIAP butir acceptance_criteria.md (A, B, C) dengan berkas yang ditulis dan laporkan tiap butir sebagai "ditulis, belum dijalankan" atau "belum tercakup". Jangan menyatakan "lolos" atau "teruji".
Lalu gunakan skill superpowers:requesting-code-review: bandingkan hasil dengan spec.md tahap ini (bukan hanya gaya kode). Terapkan temuan yang sah; untuk temuan yang meragukan pakai superpowers:receiving-code-review (verifikasi teknis dulu).
Terakhir isi tabel "Laporan tahap" di akhir tasks.md (berkas dibuat/diubah, tes dan butir yang dicakup, perintah untuk saya jalankan, paket baru, asumsi, "Belum dijalankan/diuji", usulan pesan komit berbahasa Inggris). Jangan commit. Berhenti dan tunggu saya.
```

**Setelah T3-4 (Anda):** jalankan perintah di "Laporan tahap", isi "Bukti selesai" di `acceptance_criteria.md`, lalu lanjut. Bila ada kegagalan, tempel prompt C-1 (debugging).

---

### T4 — Kerangka antarmuka

Folder: `docs/0.1/T4-kerangka-antarmuka/` · Prasyarat: T0, T2

**T4-1 · Orientasi (superpowers:brainstorming)**
```
Kerjakan tahap T4 dari docs/0.1/. Folder: docs/0.1/T4-kerangka-antarmuka/.
MODE=tulis-kode-saja: kamu hanya menulis kode dan tes; jangan menjalankan php, composer, node, npm, artisan, pest, pint, docker. Jangan commit, push, atau merge. Aturan lengkap ada di docs/0.1/introduction.md bagian 2.
Baca spec.md, implementation_plan.md, tasks.md, dan acceptance_criteria.md di folder itu, serta rujukan silangnya. Pastikan prasyarat (T0, T2) sudah ada di repo. Bila repo ini sistem lama yang diadaptasi, ikuti hasil pemetaan A2 dan aturan adaptasi di docs/0.1/introduction.md bagian 6.
Gunakan skill superpowers:brainstorming dalam mode penegasan, BUKAN perancangan ulang: desain sudah final. Ringkas pemahamanmu dalam maksimal 10 baris, sebut celah atau ambiguitas (kutip bagiannya), lalu tunggu persetujuan saya. Jangan menulis kode.
Catatan tahap: struktur dan perilaku mengikuti docs; tampilan memakai template sistem lama (hasil pemetaan A2); UI berbahasa Indonesia. Pemeriksaan responsif 320/375/1024/1280 px saya kerjakan manual.
```

**T4-2 · Rencana (superpowers:writing-plans)** — tempel setelah Anda menyetujui ringkasan
```
Setuju. Gunakan skill superpowers:writing-plans untuk tahap T4. implementation_plan.md dan tasks.md di docs/0.1/T4-kerangka-antarmuka/ ADALAH rencananya; jangan buat rencana kedua.
Audit kode di repo terhadap spec.md (tugas 1 di tasks.md): bandingkan, jangan menulis ulang yang sudah sesuai. Perbarui implementation_plan.md dan tasks.md bila audit menemukan selisih (tabel "Keadaan awal" dan daftar tugas), dan catat celah di tabel "Celah dan asumsi" pada spec.md. Tampilkan daftar selisih dan tugas yang akan dikerjakan, lalu tunggu persetujuan saya. Jangan menulis kode produk.
```

**T4-3 · Eksekusi (superpowers:executing-plans + superpowers:test-driven-development)**
```
Setuju. Gunakan skill superpowers:executing-plans (atau superpowers:subagent-driven-development bila tugasnya banyak dan mandiri) untuk mengerjakan tasks.md di docs/0.1/T4-kerangka-antarmuka/ berurutan.
Gunakan skill superpowers:test-driven-development: untuk tiap butir di acceptance_criteria.md, tulis tes Pest lebih dulu (bagian "Tes Pest yang harus ada"), lalu implementasi minimum. Jaringan di tes selalu di-fake (Http::fake); jangan pakai kunci API asli; ikuti preset Pint laravel dan pola berkas sekitarnya.
Hanya kerjakan yang ada di spec.md tahap ini: jangan tambah fitur, jangan refaktor di luar lingkup, jangan ubah dependensi tanpa persetujuan saya. Bila spec ambigu atau bertentangan, berhenti pada butir itu dan tanyakan.
Centang [x] di tasks.md hanya untuk yang benar-benar ditulis, dengan catatan satu baris. Berhenti setelah semua tugas kode selesai.
```

**T4-4 · Verifikasi dan tinjauan (superpowers:verification-before-completion + superpowers:requesting-code-review)**
```
Gunakan skill superpowers:verification-before-completion untuk T4. Karena MODE=tulis-kode-saja, jangan menjalankan tes: cocokkan SETIAP butir acceptance_criteria.md (A, B, C) dengan berkas yang ditulis dan laporkan tiap butir sebagai "ditulis, belum dijalankan" atau "belum tercakup". Jangan menyatakan "lolos" atau "teruji".
Lalu gunakan skill superpowers:requesting-code-review: bandingkan hasil dengan spec.md tahap ini (bukan hanya gaya kode). Terapkan temuan yang sah; untuk temuan yang meragukan pakai superpowers:receiving-code-review (verifikasi teknis dulu).
Terakhir isi tabel "Laporan tahap" di akhir tasks.md (berkas dibuat/diubah, tes dan butir yang dicakup, perintah untuk saya jalankan, paket baru, asumsi, "Belum dijalankan/diuji", usulan pesan komit berbahasa Inggris). Jangan commit. Berhenti dan tunggu saya.
```

**Setelah T4-4 (Anda):** jalankan perintah di "Laporan tahap", isi "Bukti selesai" di `acceptance_criteria.md`, lalu lanjut. Bila ada kegagalan, tempel prompt C-1 (debugging).

---

### T5 — Integrasi GHL

Folder: `docs/0.1/T5-ghl/` · Prasyarat: T1

**T5-1 · Orientasi (superpowers:brainstorming)**
```
Kerjakan tahap T5 dari docs/0.1/. Folder: docs/0.1/T5-ghl/.
MODE=tulis-kode-saja: kamu hanya menulis kode dan tes; jangan menjalankan php, composer, node, npm, artisan, pest, pint, docker. Jangan commit, push, atau merge. Aturan lengkap ada di docs/0.1/introduction.md bagian 2.
Baca spec.md, implementation_plan.md, tasks.md, dan acceptance_criteria.md di folder itu, serta rujukan silangnya. Pastikan prasyarat (T1) sudah ada di repo. Bila repo ini sistem lama yang diadaptasi, ikuti hasil pemetaan A2 dan aturan adaptasi di docs/0.1/introduction.md bagian 6.
Gunakan skill superpowers:brainstorming dalam mode penegasan, BUKAN perancangan ulang: desain sudah final. Ringkas pemahamanmu dalam maksimal 10 baris, sebut celah atau ambiguitas (kutip bagiannya), lalu tunggu persetujuan saya. Jangan menulis kode.
Catatan tahap: GHL dibaca live, tidak dicerminkan ke DB. Jangan menulis GHL_API_KEY ke berkas mana pun. Perilaku GHL yang belum terbukti (PUT read/star) dilaporkan, bukan ditebak.
```

**T5-2 · Rencana (superpowers:writing-plans)** — tempel setelah Anda menyetujui ringkasan
```
Setuju. Gunakan skill superpowers:writing-plans untuk tahap T5. implementation_plan.md dan tasks.md di docs/0.1/T5-ghl/ ADALAH rencananya; jangan buat rencana kedua.
Audit kode di repo terhadap spec.md (tugas 1 di tasks.md): bandingkan, jangan menulis ulang yang sudah sesuai. Perbarui implementation_plan.md dan tasks.md bila audit menemukan selisih (tabel "Keadaan awal" dan daftar tugas), dan catat celah di tabel "Celah dan asumsi" pada spec.md. Tampilkan daftar selisih dan tugas yang akan dikerjakan, lalu tunggu persetujuan saya. Jangan menulis kode produk.
```

**T5-3 · Eksekusi (superpowers:executing-plans + superpowers:test-driven-development)**
```
Setuju. Gunakan skill superpowers:executing-plans (atau superpowers:subagent-driven-development bila tugasnya banyak dan mandiri) untuk mengerjakan tasks.md di docs/0.1/T5-ghl/ berurutan.
Gunakan skill superpowers:test-driven-development: untuk tiap butir di acceptance_criteria.md, tulis tes Pest lebih dulu (bagian "Tes Pest yang harus ada"), lalu implementasi minimum. Jaringan di tes selalu di-fake (Http::fake); jangan pakai kunci API asli; ikuti preset Pint laravel dan pola berkas sekitarnya.
Hanya kerjakan yang ada di spec.md tahap ini: jangan tambah fitur, jangan refaktor di luar lingkup, jangan ubah dependensi tanpa persetujuan saya. Bila spec ambigu atau bertentangan, berhenti pada butir itu dan tanyakan.
Centang [x] di tasks.md hanya untuk yang benar-benar ditulis, dengan catatan satu baris. Berhenti setelah semua tugas kode selesai.
```

**T5-4 · Verifikasi dan tinjauan (superpowers:verification-before-completion + superpowers:requesting-code-review)**
```
Gunakan skill superpowers:verification-before-completion untuk T5. Karena MODE=tulis-kode-saja, jangan menjalankan tes: cocokkan SETIAP butir acceptance_criteria.md (A, B, C) dengan berkas yang ditulis dan laporkan tiap butir sebagai "ditulis, belum dijalankan" atau "belum tercakup". Jangan menyatakan "lolos" atau "teruji".
Lalu gunakan skill superpowers:requesting-code-review: bandingkan hasil dengan spec.md tahap ini (bukan hanya gaya kode). Terapkan temuan yang sah; untuk temuan yang meragukan pakai superpowers:receiving-code-review (verifikasi teknis dulu).
Terakhir isi tabel "Laporan tahap" di akhir tasks.md (berkas dibuat/diubah, tes dan butir yang dicakup, perintah untuk saya jalankan, paket baru, asumsi, "Belum dijalankan/diuji", usulan pesan komit berbahasa Inggris). Jangan commit. Berhenti dan tunggu saya.
```

**Setelah T5-4 (Anda):** jalankan perintah di "Laporan tahap", isi "Bukti selesai" di `acceptance_criteria.md`, lalu lanjut. Bila ada kegagalan, tempel prompt C-1 (debugging).

---

### T6 — Inbox dan antarmuka

Folder: `docs/0.1/T6-inbox-antarmuka/` · Prasyarat: T2, T3, T4, T5

**T6-1 · Orientasi (superpowers:brainstorming)**
```
Kerjakan tahap T6 dari docs/0.1/. Folder: docs/0.1/T6-inbox-antarmuka/.
MODE=tulis-kode-saja: kamu hanya menulis kode dan tes; jangan menjalankan php, composer, node, npm, artisan, pest, pint, docker. Jangan commit, push, atau merge. Aturan lengkap ada di docs/0.1/introduction.md bagian 2.
Baca spec.md, implementation_plan.md, tasks.md, dan acceptance_criteria.md di folder itu, serta rujukan silangnya. Pastikan prasyarat (T2, T3, T4, T5) sudah ada di repo. Bila repo ini sistem lama yang diadaptasi, ikuti hasil pemetaan A2 dan aturan adaptasi di docs/0.1/introduction.md bagian 6.
Gunakan skill superpowers:brainstorming dalam mode penegasan, BUKAN perancangan ulang: desain sudah final. Ringkas pemahamanmu dalam maksimal 10 baris, sebut celah atau ambiguitas (kutip bagiannya), lalu tunggu persetujuan saya. Jangan menulis kode.
Catatan tahap: hanya tahap 1 (daftar, thread, panel profil, pembaruan langsung, star/read, modal eskalasi). Tahap 2 (composer) hanya bila saya minta. Tanpa cron job; SSE dengan cadangan polling.
```

**T6-2 · Rencana (superpowers:writing-plans)** — tempel setelah Anda menyetujui ringkasan
```
Setuju. Gunakan skill superpowers:writing-plans untuk tahap T6. implementation_plan.md dan tasks.md di docs/0.1/T6-inbox-antarmuka/ ADALAH rencananya; jangan buat rencana kedua.
Audit kode di repo terhadap spec.md (tugas 1 di tasks.md): bandingkan, jangan menulis ulang yang sudah sesuai. Perbarui implementation_plan.md dan tasks.md bila audit menemukan selisih (tabel "Keadaan awal" dan daftar tugas), dan catat celah di tabel "Celah dan asumsi" pada spec.md. Tampilkan daftar selisih dan tugas yang akan dikerjakan, lalu tunggu persetujuan saya. Jangan menulis kode produk.
```

**T6-3 · Eksekusi (superpowers:executing-plans + superpowers:test-driven-development)**
```
Setuju. Gunakan skill superpowers:executing-plans (atau superpowers:subagent-driven-development bila tugasnya banyak dan mandiri) untuk mengerjakan tasks.md di docs/0.1/T6-inbox-antarmuka/ berurutan.
Gunakan skill superpowers:test-driven-development: untuk tiap butir di acceptance_criteria.md, tulis tes Pest lebih dulu (bagian "Tes Pest yang harus ada"), lalu implementasi minimum. Jaringan di tes selalu di-fake (Http::fake); jangan pakai kunci API asli; ikuti preset Pint laravel dan pola berkas sekitarnya.
Hanya kerjakan yang ada di spec.md tahap ini: jangan tambah fitur, jangan refaktor di luar lingkup, jangan ubah dependensi tanpa persetujuan saya. Bila spec ambigu atau bertentangan, berhenti pada butir itu dan tanyakan.
Centang [x] di tasks.md hanya untuk yang benar-benar ditulis, dengan catatan satu baris. Berhenti setelah semua tugas kode selesai.
```

**T6-4 · Verifikasi dan tinjauan (superpowers:verification-before-completion + superpowers:requesting-code-review)**
```
Gunakan skill superpowers:verification-before-completion untuk T6. Karena MODE=tulis-kode-saja, jangan menjalankan tes: cocokkan SETIAP butir acceptance_criteria.md (A, B, C) dengan berkas yang ditulis dan laporkan tiap butir sebagai "ditulis, belum dijalankan" atau "belum tercakup". Jangan menyatakan "lolos" atau "teruji".
Lalu gunakan skill superpowers:requesting-code-review: bandingkan hasil dengan spec.md tahap ini (bukan hanya gaya kode). Terapkan temuan yang sah; untuk temuan yang meragukan pakai superpowers:receiving-code-review (verifikasi teknis dulu).
Terakhir isi tabel "Laporan tahap" di akhir tasks.md (berkas dibuat/diubah, tes dan butir yang dicakup, perintah untuk saya jalankan, paket baru, asumsi, "Belum dijalankan/diuji", usulan pesan komit berbahasa Inggris). Jangan commit. Berhenti dan tunggu saya.
```

**Setelah T6-4 (Anda):** jalankan perintah di "Laporan tahap", isi "Bukti selesai" di `acceptance_criteria.md`, lalu lanjut. Bila ada kegagalan, tempel prompt C-1 (debugging).

---

### T7 — Konfigurasi AI dan ringkasan eskalasi

Folder: `docs/0.1/T7-konfigurasi-ai/` · Prasyarat: T0, T3

**T7-1 · Orientasi (superpowers:brainstorming)**
```
Kerjakan tahap T7 dari docs/0.1/. Folder: docs/0.1/T7-konfigurasi-ai/.
MODE=tulis-kode-saja: kamu hanya menulis kode dan tes; jangan menjalankan php, composer, node, npm, artisan, pest, pint, docker. Jangan commit, push, atau merge. Aturan lengkap ada di docs/0.1/introduction.md bagian 2.
Baca spec.md, implementation_plan.md, tasks.md, dan acceptance_criteria.md di folder itu, serta rujukan silangnya. Pastikan prasyarat (T0, T3) sudah ada di repo. Bila repo ini sistem lama yang diadaptasi, ikuti hasil pemetaan A2 dan aturan adaptasi di docs/0.1/introduction.md bagian 6.
Gunakan skill superpowers:brainstorming dalam mode penegasan, BUKAN perancangan ulang: desain sudah final. Ringkas pemahamanmu dalam maksimal 10 baris, sebut celah atau ambiguitas (kutip bagiannya), lalu tunggu persetujuan saya. Jangan menulis kode.
Catatan tahap: AI via .env (enam AI_*); dipakai hanya untuk meringkas seluruh percakapan menjadi alasan + detail masalah eskalasi. ai:check tidak pernah mencetak key. Klien AI di-mock.
```

**T7-2 · Rencana (superpowers:writing-plans)** — tempel setelah Anda menyetujui ringkasan
```
Setuju. Gunakan skill superpowers:writing-plans untuk tahap T7. implementation_plan.md dan tasks.md di docs/0.1/T7-konfigurasi-ai/ ADALAH rencananya; jangan buat rencana kedua.
Audit kode di repo terhadap spec.md (tugas 1 di tasks.md): bandingkan, jangan menulis ulang yang sudah sesuai. Perbarui implementation_plan.md dan tasks.md bila audit menemukan selisih (tabel "Keadaan awal" dan daftar tugas), dan catat celah di tabel "Celah dan asumsi" pada spec.md. Tampilkan daftar selisih dan tugas yang akan dikerjakan, lalu tunggu persetujuan saya. Jangan menulis kode produk.
```

**T7-3 · Eksekusi (superpowers:executing-plans + superpowers:test-driven-development)**
```
Setuju. Gunakan skill superpowers:executing-plans (atau superpowers:subagent-driven-development bila tugasnya banyak dan mandiri) untuk mengerjakan tasks.md di docs/0.1/T7-konfigurasi-ai/ berurutan.
Gunakan skill superpowers:test-driven-development: untuk tiap butir di acceptance_criteria.md, tulis tes Pest lebih dulu (bagian "Tes Pest yang harus ada"), lalu implementasi minimum. Jaringan di tes selalu di-fake (Http::fake); jangan pakai kunci API asli; ikuti preset Pint laravel dan pola berkas sekitarnya.
Hanya kerjakan yang ada di spec.md tahap ini: jangan tambah fitur, jangan refaktor di luar lingkup, jangan ubah dependensi tanpa persetujuan saya. Bila spec ambigu atau bertentangan, berhenti pada butir itu dan tanyakan.
Centang [x] di tasks.md hanya untuk yang benar-benar ditulis, dengan catatan satu baris. Berhenti setelah semua tugas kode selesai.
```

**T7-4 · Verifikasi dan tinjauan (superpowers:verification-before-completion + superpowers:requesting-code-review)**
```
Gunakan skill superpowers:verification-before-completion untuk T7. Karena MODE=tulis-kode-saja, jangan menjalankan tes: cocokkan SETIAP butir acceptance_criteria.md (A, B, C) dengan berkas yang ditulis dan laporkan tiap butir sebagai "ditulis, belum dijalankan" atau "belum tercakup". Jangan menyatakan "lolos" atau "teruji".
Lalu gunakan skill superpowers:requesting-code-review: bandingkan hasil dengan spec.md tahap ini (bukan hanya gaya kode). Terapkan temuan yang sah; untuk temuan yang meragukan pakai superpowers:receiving-code-review (verifikasi teknis dulu).
Terakhir isi tabel "Laporan tahap" di akhir tasks.md (berkas dibuat/diubah, tes dan butir yang dicakup, perintah untuk saya jalankan, paket baru, asumsi, "Belum dijalankan/diuji", usulan pesan komit berbahasa Inggris). Jangan commit. Berhenti dan tunggu saya.
```

**Setelah T7-4 (Anda):** jalankan perintah di "Laporan tahap", isi "Bukti selesai" di `acceptance_criteria.md`, lalu lanjut. Bila ada kegagalan, tempel prompt C-1 (debugging).

---

### T8 — Eskalasi

Folder: `docs/0.1/T8-eskalasi/` · Prasyarat: T3, T5, T6, T7

**T8-1 · Orientasi (superpowers:brainstorming)**
```
Kerjakan tahap T8 dari docs/0.1/. Folder: docs/0.1/T8-eskalasi/.
MODE=tulis-kode-saja: kamu hanya menulis kode dan tes; jangan menjalankan php, composer, node, npm, artisan, pest, pint, docker. Jangan commit, push, atau merge. Aturan lengkap ada di docs/0.1/introduction.md bagian 2.
Baca spec.md, implementation_plan.md, tasks.md, dan acceptance_criteria.md di folder itu, serta rujukan silangnya. Pastikan prasyarat (T3, T5, T6, T7) sudah ada di repo. Bila repo ini sistem lama yang diadaptasi, ikuti hasil pemetaan A2 dan aturan adaptasi di docs/0.1/introduction.md bagian 6.
Gunakan skill superpowers:brainstorming dalam mode penegasan, BUKAN perancangan ulang: desain sudah final. Ringkas pemahamanmu dalam maksimal 10 baris, sebut celah atau ambiguitas (kutip bagiannya), lalu tunggu persetujuan saya. Jangan menulis kode.
Catatan tahap: kasus dibuat manual oleh agen; tidak ada jalur AI yang membuat kasus. Hanya tahap 1 dan revisi V71–V75; butir Ditunda tetap ditunda. Uji konkurensi pada MySQL saya kerjakan manual.
```

**T8-2 · Rencana (superpowers:writing-plans)** — tempel setelah Anda menyetujui ringkasan
```
Setuju. Gunakan skill superpowers:writing-plans untuk tahap T8. implementation_plan.md dan tasks.md di docs/0.1/T8-eskalasi/ ADALAH rencananya; jangan buat rencana kedua.
Audit kode di repo terhadap spec.md (tugas 1 di tasks.md): bandingkan, jangan menulis ulang yang sudah sesuai. Perbarui implementation_plan.md dan tasks.md bila audit menemukan selisih (tabel "Keadaan awal" dan daftar tugas), dan catat celah di tabel "Celah dan asumsi" pada spec.md. Tampilkan daftar selisih dan tugas yang akan dikerjakan, lalu tunggu persetujuan saya. Jangan menulis kode produk.
```

**T8-3 · Eksekusi (superpowers:executing-plans + superpowers:test-driven-development)**
```
Setuju. Gunakan skill superpowers:executing-plans (atau superpowers:subagent-driven-development bila tugasnya banyak dan mandiri) untuk mengerjakan tasks.md di docs/0.1/T8-eskalasi/ berurutan.
Gunakan skill superpowers:test-driven-development: untuk tiap butir di acceptance_criteria.md, tulis tes Pest lebih dulu (bagian "Tes Pest yang harus ada"), lalu implementasi minimum. Jaringan di tes selalu di-fake (Http::fake); jangan pakai kunci API asli; ikuti preset Pint laravel dan pola berkas sekitarnya.
Hanya kerjakan yang ada di spec.md tahap ini: jangan tambah fitur, jangan refaktor di luar lingkup, jangan ubah dependensi tanpa persetujuan saya. Bila spec ambigu atau bertentangan, berhenti pada butir itu dan tanyakan.
Centang [x] di tasks.md hanya untuk yang benar-benar ditulis, dengan catatan satu baris. Berhenti setelah semua tugas kode selesai.
```

**T8-4 · Verifikasi dan tinjauan (superpowers:verification-before-completion + superpowers:requesting-code-review)**
```
Gunakan skill superpowers:verification-before-completion untuk T8. Karena MODE=tulis-kode-saja, jangan menjalankan tes: cocokkan SETIAP butir acceptance_criteria.md (A, B, C) dengan berkas yang ditulis dan laporkan tiap butir sebagai "ditulis, belum dijalankan" atau "belum tercakup". Jangan menyatakan "lolos" atau "teruji".
Lalu gunakan skill superpowers:requesting-code-review: bandingkan hasil dengan spec.md tahap ini (bukan hanya gaya kode). Terapkan temuan yang sah; untuk temuan yang meragukan pakai superpowers:receiving-code-review (verifikasi teknis dulu).
Terakhir isi tabel "Laporan tahap" di akhir tasks.md (berkas dibuat/diubah, tes dan butir yang dicakup, perintah untuk saya jalankan, paket baru, asumsi, "Belum dijalankan/diuji", usulan pesan komit berbahasa Inggris). Jangan commit. Berhenti dan tunggu saya.
```

**Setelah T8-4 (Anda):** jalankan perintah di "Laporan tahap", isi "Bukti selesai" di `acceptance_criteria.md`, lalu lanjut. Bila ada kegagalan, tempel prompt C-1 (debugging).

---

## C. Prompt pendukung dan penutup

**C-1 · Ada kegagalan tes atau galat (superpowers:systematic-debugging)**
```
Gunakan skill superpowers:systematic-debugging untuk kegagalan ini:
<tempel keluaran perintah / galat di sini>
Temukan akar masalah dulu; jangan menebak perbaikan. Rujuk bagian spec.md tahap terkait dan laporkan penyebabnya: kode, tes, atau spesifikasi yang kurang/salah. Bila spesifikasi yang salah, usulkan koreksi teksnya dan tunggu persetujuan saya sebelum mengubah perilaku. Jangan commit.
```

**C-2 · Ada celah spesifikasi yang dilaporkan agen**
```
Dari laporan tadi, buat daftar celah spesifikasi: bagian, pertanyaan, pilihan yang masuk akal, rekomendasi. Jangan menerapkan apa pun. Setelah saya memutuskan, catat keputusannya di tabel "Celah dan asumsi" pada spec.md tahap itu dan revisi bagian spesifikasi yang terkait.
```

**C-3 · Verifikasi akhir seluruh sistem (setelah T8 punya bukti selesai)**
```
Gunakan skill superpowers:verification-before-completion untuk seluruh sistem. MODE=tulis-kode-saja: jangan menjalankan perintah; susun tabel lulus/gagal dari semua docs/0.1/T*/acceptance_criteria.md berdasarkan "Bukti selesai" yang sudah saya isi, dan daftar perintah yang harus saya jalankan: php artisan test, vendor/bin/pint --test, npm run build (bila aset berubah), php artisan migrate:fresh --seed (DB dev), php artisan ai:check. Periksa juga batasan global di docs/0.1/introduction.md bagian 2 satu per satu,. Laporkan hasil pemeriksaan statis.
```

**C-4 · Penutupan (superpowers:finishing-a-development-branch)**
```
Gunakan skill superpowers:finishing-a-development-branch. Semua tahap T0–T8 sudah punya bukti selesai. Sajikan opsi (merge/PR/tahan). Jangan merge, push, atau commit sendiri.
```

**C-5 · Mengerjakan T3, T4, T5 bersamaan (opsional, setelah T1)**
```
Gunakan skill superpowers:dispatching-parallel-agents untuk T3, T4, dan T5: tiga tahap ini tidak berbagi state. Tiap agen mengikuti prompt orientasi, rencana, eksekusi, dan verifikasi tahapnya sendiri (docs/0.1/exec_superpowers.md bagian B) dan hanya menyentuh folder serta berkas tahapnya. Laporkan hasil ketiganya terpisah.
```
