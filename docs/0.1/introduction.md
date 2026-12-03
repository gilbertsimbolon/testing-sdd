# Pengantar SDD v0.1

> Berkas ini menjelaskan **apa yang dibangun, aturannya, dan bagaimana folder tahap disusun**. Prompt untuk dieksekusi ada di `exec_superpowers.md`: dibuka oleh orang yang menjalankan, lalu disalin satu per satu ke agen AI (Claude Code). Spesifikasi tiap tahap ada di foldernya masing-masing (`docs/0.1/T<n>-…/`).

## 0. Tujuan sistem

Menghubungkan **GoHighLevel (GHL)** dan **AI** dalam satu sistem: agen membaca percakapan langsung dari API GHL, lalu AI membantu **mengelola dan meringkas** percakapan itu (ringkasan menjadi alasan dan detail masalah kasus eskalasi). Stack: Laravel 13, PHP 8.3, Pest, Blade, Bootstrap 5.3 (CDN), JS biasa.

## 1. Pengaturan eksekusi

| Pengaturan | Nilai sekarang | Arti |
|---|---|---|
| `MODE` | `tulis-kode-saja` | Agen hanya menulis kode dan tes. **Dilarang** menjalankan `php`, `composer`, `node`, `npm`, `artisan`, `pest`, `pint` dan menyatakan tes lolos. Perintah dijalankan oleh pemilik/pelaksana. Ganti ke `jalankan-tes` bila lingkungan agen punya PHP; maka agen boleh menjalankan tes dan wajib menempel keluarannya (ubah juga baris `MODE` di prompt `exec_superpowers.md`). |
| `CABANG` | `main` | Semua kerja di `main`; tanpa cabang atau worktree baru. |

Titik henti: karena prompt disalin manual, agen **selalu berhenti** setelah satu prompt selesai; orang yang menjalankan memutuskan kapan menempel prompt berikutnya.

## 2. Aturan yang berlaku di semua tahap

**Larangan**
1. Jangan commit, push, merge. Agen hanya mengubah working tree dan **mengusulkan** pesan komit berbahasa Inggris (satu tahap = satu komit), diakhiri baris `Co-Authored-By` yang diberikan harness.
2. Jangan menyentuh `CLAUDE.md` tanpa izin eksplisit pemilik.
3. Jangan menambah atau mengubah dependensi tanpa persetujuan; bila tahap membutuhkannya, ubah `composer.json`/`package.json` sebagai teks, **jangan** menyentuh `composer.lock`, dan minta pemilik menjalankan `composer update`.
4. Jangan menambah fitur, refaktor, atau "perbaikan" di luar spesifikasi tahap. Jangan jaringan nyata dan jangan kunci API nyata di tes (`Http::fake`).
5. Jangan menyatakan "selesai dan teruji" tanpa bukti. Pada `MODE=tulis-kode-saja` yang boleh dinyatakan hanya: **"kode dan tes ditulis, belum dijalankan."**
6. Jangan `key:generate` atau `db:seed` pada database berisi data.

**Batasan global (tidak boleh dilanggar)**
1. `GHL_API_KEY` dan `AI_API_KEY` tidak pernah di Blade, log, atau respons. Konfigurasi AI hanya di `.env` → `config/ai.php`; tidak ada tabel atau halaman pengaturan AI.
2. `bootstrap/app.php` `trustProxies(at: '*')` tidak boleh dihapus.
3. GHL tidak pernah dicerminkan ke database (kecuali anchor percakapan).
4. Tidak ada jalur AI yang membuat `EscalationCase` atau menandai `escalation_status='escalated'`; eskalasi dibuat manual oleh agen manusia (AI hanya meringkas).
5. Cadangan `.env` bernama `.env.backup`.
6. Perilaku yang sudah diputuskan (tabel "Celah dan asumsi" dan bagian "Keputusan yang mengikat" tiap tahap) tidak diubah diam-diam; perubahan butuh keputusan pemilik.

**Konvensi**
- UI berbahasa Indonesia; identifier, komentar, dan pesan komit berbahasa Inggris.
- Ikuti konvensi Laravel dan preset Pint `laravel`; ikuti pola berkas sekitarnya dan `CLAUDE.md`.
- Tes Pest; `tests/Feature` memakai `RefreshDatabase` dengan sqlite in-memory; tanpa SQL khusus MySQL pada jalur yang diuji.
- Teks seeder disalin dari sumbernya, bukan ditulis dari ingatan.
- Bila spesifikasi ambigu atau bertentangan: **berhenti pada butir itu**, kutip bagiannya, catat di tabel "Celah dan asumsi" pada `spec.md` tahap itu, lalu revisi `spec.md` langsung bila keputusannya jelas. Jangan menebak.

## 3. Format folder tahap

Setiap folder tahap `docs/0.1/T<n>-…/` berisi empat berkas (Spec-Driven Development):

| Berkas | Isi | Dibaca agen untuk |
|---|---|---|
| `spec.md` | requirement: lingkup, perilaku wajib, kontrak, keputusan yang berlaku, spesifikasi rinci bernomor, tabel "Celah dan asumsi selama eksekusi" | memahami **apa** yang dibangun |
| `implementation_plan.md` | keadaan awal repo, keputusan yang mengikat, urutan langkah, risiko | memahami **bagaimana** urutannya |
| `tasks.md` | tugas bercentang + tabel "Laporan tahap" | memilih pekerjaan berikutnya dan melapor |
| `acceptance_criteria.md` | kriteria terukur (A = selesai bila, B = kriteria rinci), tes Pest yang harus ada (C), tabel bukti selesai | menulis tes dan menutup tahap |

Spesifikasi rinci bernomor (mis. 01.x, 09.x) tetap ada **di dalam** `spec.md` karena saling dirujuk. Bila bertentangan, urutan prioritas: bagian "Lingkup"/"Kontrak"/"Revisi" di awal `spec.md` → `acceptance_criteria.md` → bagian rinci bernomor. Kode G/V/D (mis. G7, V66, D12) di dalam berkas adalah penanda keputusan lama; isinya sudah ditulis di tempatnya dan tidak perlu dicari di berkas lain.

Repo ini **sudah berisi kode** untuk T0–T8 yang ditulis sebelum format ini. Maka tiap tahap dimulai dengan **audit** (tugas 1 di `tasks.md`): bandingkan kode dengan `spec.md`, tutup celah, jangan menulis ulang yang sudah sesuai.

## 4. Urutan tahap

Kerjakan dari atas ke bawah; mulai tahap berikutnya hanya bila "Bukti selesai" tahap sebelumnya sudah diisi.

| Tahap | Folder | Prasyarat | Catatan khusus |
|---|---|---|---|
| T0 | `T0-fondasi/` | — | Kerangka, config GHL/AI, tes dasar. Tanpa topik container/penerapan. |
| T1 | `T1-model-data/` | T0 | Migrasi, model, enum. Skema akhir yang dinilai. |
| T2 | `T2-autentikasi/` | T1 | Login, peran, izin, pengguna. D1 reproduksi, D9 dan D10 diperbaiki. |
| T3 | `T3-ai-provider/` | T1 | Lapisan provider AI; enam `AI_*`, satu `AI_API_KEY`. |
| T4 | `T4-kerangka-antarmuka/` | T0, T2 | Layout, sidebar, navbar, responsif; memakai template sistem lama. |
| T5 | `T5-ghl/` | T1 | Integrasi GHL, live, tanpa cermin DB. |
| T6 | `T6-inbox-antarmuka/` | T2–T5 | Halaman Conversations tahap 1; tahap 2 hanya atas permintaan pemilik. |
| T7 | `T7-konfigurasi-ai/` | T0, T3 | AI via `.env`, `ai:check`, ringkasan eskalasi. |
| T8 | `T8-eskalasi/` | T3, T5–T7 | Kasus eskalasi manual; AI hanya meringkas. |
| Akhir | — | T8 | Verifikasi akhir dan penutupan (`exec_superpowers.md` bagian C). |

T3, T4, T5 tidak berbagi state dan boleh dikerjakan paralel setelah T1. Tidak ada T9 dan T10.

## 5. Skill Superpowers yang dipakai

| Skill | Dipakai untuk |
|---|---|
| `superpowers:brainstorming` | menegaskan pemahaman desain dan mencari celah (bukan merancang ulang) |
| `superpowers:writing-plans` | memeriksa dan memperbarui `implementation_plan.md` + `tasks.md` |
| `superpowers:executing-plans` / `superpowers:subagent-driven-development` | mengerjakan `tasks.md` |
| `superpowers:test-driven-development` | menulis tes dari `acceptance_criteria.md` lebih dulu |
| `superpowers:systematic-debugging` | akar masalah saat ada kegagalan |
| `superpowers:verification-before-completion` | mencocokkan hasil dengan kriteria penerimaan |
| `superpowers:requesting-code-review` / `superpowers:receiving-code-review` | tinjauan terhadap `spec.md` |
| `superpowers:finishing-a-development-branch` | penutupan seluruh rangkaian |

Cara pakai: buka `exec_superpowers.md`. Ada dua pilihan: satu prompt tunggal untuk semua tahap (bagian 0), atau prompt bertahap A, A2, B yang ditempel satu per satu.

## 6. Adaptasi ke sistem lama (bila docs dimasukkan ke repo yang sudah berjalan)

Docs ini boleh dimasukkan ke repo yang sudah ada. Tujuannya: **sistem lama mengikuti docs**, dengan menambah yang belum ada dan menyesuaikan yang berbeda, bukan membangun ulang.

1. **Docs menang** atas struktur, perilaku, nama rute/elemen, dan isi halaman: navbar, sidebar, kolom Inbox (halaman Conversations), eskalasi, pengguna, dan seterusnya. Kode lama diadaptasi ke docs.
2. **Template mengikuti sistem lama.** Tampilan memakai template yang sudah dipakai repo (menurut dokumen asli: Sneat; konfirmasi saat pemetaan). Jangan menyalin template kedua, jangan membangun kelas pengganti bila template sudah menyediakannya. Bagian docs yang menyebut "tanpa template / Bootstrap CDN / `app.css` pengganti" hanya berlaku bila repo tidak punya template; selain itu kelas di docs dipetakan ke padanannya di template.
3. **Pemetaan dulu, ubah kemudian.** Sebelum tahap T0, jalankan prompt A2 di `exec_superpowers.md`. Hasilnya (ada dan sesuai / ada tetapi berbeda / belum ada / ada tetapi tak ada di docs) menggantikan tabel "Keadaan awal" di tiap `implementation_plan.md`; tabel itu semula menggambarkan repo contoh dan **tidak boleh dipercaya** pada repo lain.
4. **Data aman.** Perubahan skema hanya berupa migrasi tambahan; jangan `migrate:fresh`, jangan menghapus kolom atau tabel, jangan menjalankan seeder pada DB berisi data.
5. **Kode yang tidak ada di docs tidak dihapus** tanpa persetujuan pemilik; catat di tabel "Celah dan asumsi" pada `spec.md` tahap terkait.
6. **Perbedaan yang tidak jelas arahnya** (mis. nama rute lama berbeda dari docs, namespace model, tipe kolom) dicatat dan ditanyakan; jangan diputuskan diam-diam.
