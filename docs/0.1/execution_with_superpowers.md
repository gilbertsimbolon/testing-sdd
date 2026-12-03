# Eksekusi SDD v0.1 dengan Superpowers

> **Cara pakai:** buka agen AI (Claude Code) di folder proyek, lalu kirim satu kalimat ini:
> `Silahkan baca dan eksekusi perintah yang ada di file execution_with_superpowers.`
>
> Agen membaca berkas ini dan mengerjakan tahap demi tahap. Berkas ini satu-satunya titik masuk; aturan, urutan, dan prompt tiap tahap ada di sini. Spesifikasi tiap tahap ada di foldernya masing-masing (`docs/0.1/T<n>-…/`).

## 0. Tujuan sistem

Menghubungkan **GoHighLevel (GHL)** dan **AI** dalam satu sistem: agen membaca percakapan langsung dari API GHL, lalu AI membantu **mengelola dan meringkas** percakapan itu (ringkasan menjadi alasan dan detail masalah kasus eskalasi). Stack: Laravel 13, PHP 8.3, Pest, Blade, Bootstrap 5.3 (CDN), JS biasa.

## 1. Pengaturan eksekusi (pemilik boleh mengubah nilainya)

| Pengaturan | Nilai sekarang | Arti |
|---|---|---|
| `MODE` | `tulis-kode-saja` | Agen hanya menulis kode dan tes. **Dilarang** menjalankan `php`, `composer`, `node`, `npm`, `artisan`, `pest`, `pint`, `docker` dan menyatakan tes lolos. Pemilik yang menjalankan. Ganti ke `jalankan-tes` bila lingkungan agen punya PHP; maka agen boleh menjalankan tes dan wajib menempel keluarannya. |
| `TITIK_HENTI` | `tiap-tahap` | Setelah satu tahap selesai agen berhenti dan menunggu pemilik berkata "lanjut". Ganti ke `tanpa-henti` agar agen langsung ke tahap berikutnya. |
| `CABANG` | `main` | Semua kerja di `main`; tanpa cabang atau worktree baru. |

## 2. Aturan yang berlaku di semua tahap

**Larangan**
1. Jangan commit, push, merge, atau menyentuh cabang `deploy`. Agen hanya mengubah working tree dan **mengusulkan** pesan komit berbahasa Inggris (satu tahap = satu komit), diakhiri baris `Co-Authored-By` yang diberikan harness.
2. Jangan menyentuh `CLAUDE.md`, `Dockerfile`, `entrypoint.sh`, `.github/workflows/ci.yml` tanpa izin eksplisit pemilik.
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
6. `Dockerfile`/`entrypoint.sh` identik di `main` dan `deploy`; promosi hanya `main` → `deploy` (relevan di T11).
7. Perubahan perilaku pada register cacat (`KEPUTUSAN.md`, D1–D19) adalah keputusan terpisah; jangan diperbaiki diam-diam.

**Konvensi**
- UI berbahasa Indonesia; identifier, komentar, dan pesan komit berbahasa Inggris.
- Ikuti konvensi Laravel dan preset Pint `laravel`; ikuti pola berkas sekitarnya dan `CLAUDE.md`.
- Tes Pest; `tests/Feature` memakai `RefreshDatabase` dengan sqlite in-memory; tanpa SQL khusus MySQL pada jalur yang diuji.
- Teks seeder disalin dari sumbernya, bukan ditulis dari ingatan.
- Bila spesifikasi ambigu atau bertentangan: **berhenti pada butir itu**, kutip bagiannya, catat di `KEPUTUSAN.md` ("Celah SDD"), lalu revisi berkas spesifikasi tahap itu langsung bila keputusannya jelas. Jangan menebak.

## 3. Format folder tahap

Folder yang sudah memakai format Spec-Driven Development berisi empat berkas:

| Berkas | Isi | Dibaca agen untuk |
|---|---|---|
| `spec.md` | requirement: lingkup, perilaku wajib, kontrak, keputusan | memahami **apa** yang dibangun |
| `implementation_plan.md` | keadaan awal, urutan langkah, keputusan desain, risiko | memahami **bagaimana** urutannya |
| `tasks.md` | daftar tugas bercentang | memilih pekerjaan berikutnya |
| `acceptance_criteria.md` | kriteria terukur + tes + bukti selesai | menulis tes dan menutup tahap |

Folder yang **belum** dimigrasi masih berisi `SDD.md` + berkas spesifikasi bernomor (mis. `01-…`, `09-…`). Untuk folder itu, `SDD.md` berperan sebagai `spec.md` + `tasks.md` + `acceptance_criteria.md` ("Yang dibangun", "Tes yang harus ada", "Selesai bila"), dan agen membuat `implementation_plan.md` sendiri di langkah 2 (lihat bagian 4).

## 4. Prosedur satu tahap (urutan skill Superpowers)

Ulangi untuk setiap tahap pada bagian 5. Panggil skill dengan alat Skill; jangan melewati skill proses.

1. **Orientasi** — baca `spec.md`, `implementation_plan.md`, `tasks.md`, `acceptance_criteria.md` folder tahap (atau `SDD.md` + spesifikasinya untuk format lama), rujukan silangnya, dan baris tahap itu di `KEPUTUSAN.md`. Pastikan prasyarat tahap sudah ada di repo; bila belum, **berhenti** dan lapor.
2. **`superpowers:brainstorming` (mode penegasan, bukan perancangan ulang)** — desain sudah final. Ringkas pemahaman dalam ≤10 baris, sebut celah/ambiguitas (kutip bagiannya). Hanya bila ada celah yang tak bisa diputuskan dari `KEPUTUSAN.md`, tanyakan kepada pemilik; selain itu lanjut.
3. **`superpowers:writing-plans`** — untuk folder format baru, `implementation_plan.md` + `tasks.md` **adalah** rencananya; jangan buat rencana kedua. Untuk format lama, buat keduanya di folder tahap itu (isi mengikuti T0 sebagai contoh) sebelum menulis kode.
4. **`superpowers:executing-plans`** (atau `superpowers:subagent-driven-development` bila tugasnya banyak dan mandiri) — kerjakan `tasks.md` berurutan; centang `[x]` hanya untuk yang benar-benar ditulis dan tambahkan catatan satu baris.
5. **`superpowers:test-driven-development`** — untuk tiap kriteria di `acceptance_criteria.md`: tulis tes Pest lebih dulu, lalu implementasi minimum. Pada `MODE=tulis-kode-saja` tes ditulis tetapi tidak dijalankan; tandai tes yang dimaksud agar pemilik menjalankannya.
6. **`superpowers:systematic-debugging`** — hanya bila pemilik menempelkan kegagalan atau `MODE=jalankan-tes` menemui kegagalan. Cari akar masalah dulu; laporkan apakah penyebabnya kode, tes, atau spesifikasi.
7. **`superpowers:verification-before-completion`** — cocokkan setiap butir `acceptance_criteria.md` dengan berkas yang ditulis. `MODE=tulis-kode-saja`: laporkan tiap butir sebagai "ditulis, belum dijalankan" dan beri daftar perintah untuk pemilik. `MODE=jalankan-tes`: jalankan dan tempel keluarannya.
8. **`superpowers:requesting-code-review`** — bandingkan hasil dengan `spec.md` tahap (bukan hanya gaya). Terapkan temuan yang sah; untuk temuan yang meragukan pakai `superpowers:receiving-code-review`.
9. **Catat dan laporkan** — tambah entri di `LAPORAN.md` (berkas dibuat/diubah, tes dan butir yang dicakup, perintah untuk pemilik, paket baru, asumsi, pernyataan "Belum dijalankan/diuji" bila berlaku, usulan pesan komit), blok "Langkah" di `JOURNEY.md` (prompt verbatim dari pemilik; kolom hasil uji `(diisi pemilik)`), dan baris keputusan di `KEPUTUSAN.md` bila ada. Perubahan spesifikasi dicatat dengan berkas dan bagiannya.
10. **Titik henti** — sesuai `TITIK_HENTI`. Pada `tiap-tahap`: berhenti, ringkas hasil dalam bahasa Indonesia, dan tunggu pemilik. Pemilik menjalankan perintah, mengisi "Bukti selesai" di `acceptance_criteria.md`, lalu berkata "lanjut".
11. **Penutupan seluruh rangkaian** — setelah tahap terakhir, pakai `superpowers:finishing-a-development-branch`: sajikan opsi (merge/PR/tahan) dan **jangan** merge sendiri.

## 5. Urutan tahap dan prompt

Kerjakan dari atas ke bawah; mulai tahap berikutnya hanya bila "Bukti selesai" tahap sebelumnya terisi pemilik (atau pemilik berkata "lanjut"). Folder format baru ditandai ✅.

| Tahap | Folder | Format | Prasyarat | Catatan |
|---|---|---|---|---|
| T0 | `T0-fondasi-deployment/` | ✅ 4 berkas | — | Kerangka dan konfigurasi dasar; deployment ada di T11. |
| T1 | `T1-model-data/` | lama | T0 | Migrasi, model, enum. |
| T2 | `T2-autentikasi/` | lama | T1 | Login, peran, izin, pengguna. |
| T3 | `T3-ai-provider/` | lama | T1 | Lapisan provider AI. |
| T4 | `T4-kerangka-antarmuka/` | lama | T0, T2 | Layout, sidebar, navbar, responsif. |
| T5 | `T5-ghl/` | lama | T1 | Integrasi GHL. |
| T6 | `T6-inbox-antarmuka/` | lama | T2–T5 | Halaman Conversations. Tahap 2 (composer) menunggu T7. |
| T7 | `T7-konfigurasi-ai/` | lama | T0, T3 | AI via `.env`, `ai:check`, ringkasan percakapan. |
| T8 | `T8-eskalasi/` | lama | T3 | Kasus eskalasi; AI hanya meringkas. |
| T11 | `T0-fondasi-deployment/10-konfigurasi-dan-deployment.md` | lama | T1–T8 | Dockerfile, compose prod, nginx, CI. Perlu izin pemilik untuk berkas terlindungi. |
| T12 | (bagian 6 di bawah) | — | T11 | Verifikasi akhir. |

T3, T4, T5 tidak berbagi state dan boleh paralel setelah T1 (`superpowers:dispatching-parallel-agents`). T10 dan T9 tidak ada (dihapus, V76; V69).

### Prompt tiap tahap

Setiap prompt di bawah berarti: jalankan prosedur bagian 4 untuk folder itu, dengan aturan bagian 1–3. Agen **tidak perlu menunggu pemilik menempelkannya**; agen membacanya dari sini dan memakainya sebagai instruksi tahap.

**T0**
```
Kerjakan tahap T0 sesuai docs/0.1/execution_with_superpowers.md bagian 4.
Folder: docs/0.1/T0-fondasi-deployment/ (spec.md, implementation_plan.md, tasks.md, acceptance_criteria.md).
Proyek Laravel sudah ada; audit lalu tutup celahnya, jangan buat ulang. Kerjakan tasks.md 1–8 berurutan.
Dockerfile, entrypoint, compose prod, nginx, dan CI BUKAN bagian T0 (itu T11).
Berhenti setelah laporan dan tunggu pemilik.
```

**T1 — Model data**
```
Kerjakan tahap T1 sesuai bagian 4. Folder: docs/0.1/T1-model-data/ (SDD.md + 01-model-data.md).
Prasyarat: T0 terisi bukti selesai. Migrasi, model, enum, factory sesuai 01; tanpa tabel Gmail dan tanpa tabel konfigurasi AI.
Cocokkan indeks unik dan kriteria 01 lewat tes; skema akhir harus sama dengan 01, bukan jumlah migrasinya.
Buat implementation_plan.md di folder itu dulu (format sama dengan T0). Berhenti setelah laporan.
```

**T2 — Autentikasi, peran, izin**
```
Kerjakan tahap T2 sesuai bagian 4. Folder: docs/0.1/T2-autentikasi/ (SDD.md + 09-autentikasi-dan-izin.md).
Prasyarat: T1. Keputusan D1, D9, D10 mengikuti KEPUTUSAN.md. Seeder hanya dua akun yang tertulis di SDD.md; jangan menulis password asli selain yang tertulis di sana.
Kriteria 09.6 menjadi tes. Berhenti setelah laporan.
```

**T3 — Lapisan provider AI**
```
Kerjakan tahap T3 sesuai bagian 4. Folder: docs/0.1/T3-ai-provider/ (SDD.md + 04-ai-provider-layer.md).
Prasyarat: T1. Konfigurasi AI hanya dari config/ai.php (.env); jangan membuat tabel/halaman pengaturan AI. Uji dengan Http::fake; jangan kunci nyata.
Kriteria 04.10 menjadi tes. Berhenti setelah laporan.
```

**T4 — Kerangka antarmuka**
```
Kerjakan tahap T4 sesuai bagian 4. Folder: docs/0.1/T4-kerangka-antarmuka/ (SDD.md + 02-kerangka-antarmuka.md).
Prasyarat: T0, T2. Bootstrap 5.3 CDN saja, tanpa Sneat; UI berbahasa Indonesia; item sidebar muncul hanya bila izin terpenuhi dan rutenya ada.
Kriteria 02.9 menjadi tes; pemeriksaan responsif 320/375/1024/1280 px dikerjakan pemilik. Berhenti setelah laporan.
```

**T5 — Integrasi GHL**
```
Kerjakan tahap T5 sesuai bagian 4. Folder: docs/0.1/T5-ghl/ (SDD.md + 03-ghl-integration.md).
Prasyarat: T1. GHL dibaca live; jangan mencerminkan pesan ke database. Semua panggilan di tes memakai Http::fake. Jangan menulis GHL_API_KEY ke berkas mana pun.
Kriteria 03.9 menjadi tes. Berhenti setelah laporan.
```

**T6 — Inbox dan antarmuka**
```
Kerjakan tahap T6 sesuai bagian 4. Folder: docs/0.1/T6-inbox-antarmuka/ (SDD.md + 08-antarmuka-dan-operasional.md).
Prasyarat: T2, T3, T4, T5. Kerjakan tahap 1 (daftar, thread, panel profil, pembaruan langsung, star/read); tahap 2 (composer) hanya setelah T7 selesai.
Kriteria 08.12 yang berlaku (lihat SDD.md) menjadi tes. Berhenti setelah laporan.
```

**T7 — Konfigurasi AI dan ringkasan**
```
Kerjakan tahap T7 sesuai bagian 4. Folder: docs/0.1/T7-konfigurasi-ai/SDD.md.
Prasyarat: T0, T3. AI dihubungkan lewat .env seperti GHL dan dipakai meringkas seluruh percakapan menjadi alasan + detail masalah. php artisan ai:check tidak pernah mencetak key. Uji dengan Http::fake.
Berhenti setelah laporan.
```

**T8 — Eskalasi**
```
Kerjakan tahap T8 sesuai bagian 4. Folder: docs/0.1/T8-eskalasi/ (SDD.md + 07-escalation.md).
Prasyarat: T3 (dan T7 bila memakai ringkasan AI). Kasus dibuat manual oleh agen; tidak ada jalur AI yang membuat kasus. Hanya tahap 1 yang dibangun; butir yang ditunda tetap ditunda sesuai SDD.md.
Konfirmasi dua kasus bersamaan ke tim yang sama harus ditolak (uji). Berhenti setelah laporan.
```

**T11 — Deployment dan CI**
```
Kerjakan tahap T11 sesuai bagian 4. Spesifikasi: docs/0.1/T0-fondasi-deployment/10-konfigurasi-dan-deployment.md (10.1–10.8).
Prasyarat: T1–T8 terisi bukti selesai. Dockerfile, entrypoint.sh, ci.yml dan CODEOWNERS berkas terlindungi: MINTA IZIN pemilik sebelum membuat atau mengubahnya.
Berhenti setelah laporan.
```

## 6. T12 — Verifikasi akhir

Pemilik menjalankan; agen menyusun daftar centang dan tabel lulus/gagal dari semua `acceptance_criteria.md` dan `SDD.md`:
1. `php artisan test` hijau (sqlite), `vendor/bin/pint --test` bersih, `npm run build` sukses.
2. `migrate:fresh` + `db:seed` berhasil.
3. Uji ujung-ke-ujung dengan akun admin dan agent: login → Conversations (data GHL) → ringkas percakapan dengan AI → buat kasus eskalasi manual → kelola kasus; `php artisan ai:check` OK.
4. Periksa batasan global (bagian 2) satu per satu; `grep -rni sneat resources public` kosong.

Setelah itu jalankan langkah 11 pada bagian 4 (penutupan).

## 7. Berkas pendamping (bukan titik masuk)

`KEPUTUSAN.md` (keputusan dan celah SDD, wajib dibaca per tahap), `LAPORAN.md`, `JOURNEY.md` (diisi per tahap), `REVISI.md` (butir lama yang menunggu informasi pemilik). `00-pendahuluan.md`, `11-rencana-implementasi.md`, `ATURAN-EKSEKUSI.md`, dan `cara-menjalankan-sdd-0.1.md` isinya sudah digabung ke berkas ini; akan dihapus setelah semua folder tahap memakai format baru, supaya tidak ada rujukan yang putus.
