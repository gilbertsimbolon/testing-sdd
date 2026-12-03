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
| `MODE` | `tulis-kode-saja` | Agen hanya menulis kode dan tes. **Dilarang** menjalankan `php`, `composer`, `node`, `npm`, `artisan`, `pest`, `pint` dan menyatakan tes lolos. Pemilik yang menjalankan. Ganti ke `jalankan-tes` bila lingkungan agen punya PHP; maka agen boleh menjalankan tes dan wajib menempel keluarannya. |
| `TITIK_HENTI` | `tiap-tahap` | Setelah satu tahap selesai agen berhenti dan menunggu pemilik berkata "lanjut". Ganti ke `tanpa-henti` agar agen langsung ke tahap berikutnya. |
| `CABANG` | `main` | Semua kerja di `main`; tanpa cabang atau worktree baru. |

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

## 4. Prosedur satu tahap (urutan skill Superpowers)

Ulangi untuk setiap tahap pada bagian 5. Panggil skill dengan alat Skill; jangan melewati skill proses.

1. **Orientasi** — baca keempat berkas folder tahap beserta rujukan silangnya. Pastikan prasyarat tahap sudah ada di repo dan "Bukti selesai" tahap sebelumnya terisi; bila belum, **berhenti** dan lapor.
2. **`superpowers:brainstorming` (mode penegasan, bukan perancangan ulang)** — desain sudah final. Ringkas pemahaman dalam ≤10 baris, sebut celah/ambiguitas (kutip bagiannya). Hanya bila ada celah yang tak bisa diputuskan dari `spec.md`, tanyakan kepada pemilik; selain itu lanjut.
3. **`superpowers:writing-plans`** — `implementation_plan.md` + `tasks.md` **adalah** rencananya; jangan buat rencana kedua. Perbarui bila audit menemukan selisih.
4. **`superpowers:executing-plans`** (atau `superpowers:subagent-driven-development` bila tugasnya banyak dan mandiri) — kerjakan `tasks.md` berurutan; centang `[x]` hanya untuk yang benar-benar ditulis dan tambahkan catatan satu baris.
5. **`superpowers:test-driven-development`** — untuk tiap kriteria di `acceptance_criteria.md`: tulis tes Pest lebih dulu, lalu implementasi minimum. Pada `MODE=tulis-kode-saja` tes ditulis tetapi tidak dijalankan.
6. **`superpowers:systematic-debugging`** — hanya bila pemilik menempelkan kegagalan atau `MODE=jalankan-tes` menemui kegagalan. Cari akar masalah dulu; laporkan apakah penyebabnya kode, tes, atau spesifikasi.
7. **`superpowers:verification-before-completion`** — cocokkan setiap butir `acceptance_criteria.md` dengan berkas yang ditulis. `MODE=tulis-kode-saja`: laporkan tiap butir sebagai "ditulis, belum dijalankan" dan beri daftar perintah untuk pemilik. `MODE=jalankan-tes`: jalankan dan tempel keluarannya.
8. **`superpowers:requesting-code-review`** — bandingkan hasil dengan `spec.md` tahap (bukan hanya gaya). Terapkan temuan yang sah; untuk temuan yang meragukan pakai `superpowers:receiving-code-review`.
9. **Laporkan** — isi tabel "Laporan tahap" di akhir `tasks.md` (berkas dibuat/diubah, tes dan butir yang dicakup, perintah untuk pemilik, paket baru, asumsi, "Belum dijalankan/diuji" bila berlaku, usulan pesan komit). Celah atau keputusan baru ditambahkan ke tabel "Celah dan asumsi" di `spec.md`; perubahan spesifikasi dilakukan langsung di `spec.md`.
10. **Titik henti** — sesuai `TITIK_HENTI`. Pada `tiap-tahap`: berhenti, ringkas hasil dalam bahasa Indonesia, dan tunggu pemilik. Pemilik menjalankan perintah, mengisi "Bukti selesai" di `acceptance_criteria.md`, lalu berkata "lanjut".
11. **Penutupan seluruh rangkaian** — setelah tahap terakhir, pakai `superpowers:finishing-a-development-branch`: sajikan opsi (merge/PR/tahan) dan **jangan** merge sendiri.

## 5. Urutan tahap dan prompt

Kerjakan dari atas ke bawah; mulai tahap berikutnya hanya bila "Bukti selesai" tahap sebelumnya terisi pemilik (atau pemilik berkata "lanjut").

| Tahap | Folder | Prasyarat | Catatan khusus |
|---|---|---|---|
| T0 | `T0-fondasi/` | — | Kerangka, config GHL/AI, tes dasar. Tanpa topik container/penerapan. |
| T1 | `T1-model-data/` | T0 | Migrasi, model, enum. Skema akhir yang dinilai. |
| T2 | `T2-autentikasi/` | T1 | Login, peran, izin, pengguna. D1 reproduksi, D9 dan D10 diperbaiki. |
| T3 | `T3-ai-provider/` | T1 | Lapisan provider AI; enam `AI_*`, satu `AI_API_KEY`. |
| T4 | `T4-kerangka-antarmuka/` | T0, T2 | Layout, sidebar, navbar, responsif; Bootstrap CDN. |
| T5 | `T5-ghl/` | T1 | Integrasi GHL, live, tanpa cermin DB. |
| T6 | `T6-inbox-antarmuka/` | T2–T5 | Halaman Conversations tahap 1; tahap 2 hanya atas permintaan pemilik. |
| T7 | `T7-konfigurasi-ai/` | T0, T3 | AI via `.env`, `ai:check`, ringkasan eskalasi. |
| T8 | `T8-eskalasi/` | T3, T5–T7 | Kasus eskalasi manual; AI hanya meringkas. |
| Akhir | (bagian 6) | T8 | Verifikasi akhir. |

T3, T4, T5 tidak berbagi state dan boleh paralel setelah T1 (`superpowers:dispatching-parallel-agents`). Tidak ada T9 dan T10.

### Prompt tiap tahap

Prompt berikut dipakai agen sebagai instruksi tahap (agen membacanya dari sini; pemilik tidak perlu menempelkannya). Semuanya berarti: jalankan prosedur bagian 4 untuk folder itu dengan aturan bagian 1–3.

**T0**
```
Kerjakan tahap T0 sesuai docs/0.1/execution_with_superpowers.md bagian 4.
Folder: docs/0.1/T0-fondasi/ (spec.md, implementation_plan.md, tasks.md, acceptance_criteria.md).
Kerangka Laravel sudah ada; audit lalu tutup celahnya, jangan buat ulang. Kerjakan tasks.md berurutan. Topik container, server, dan penerapan tidak ada di tahap ini.
Berhenti setelah laporan tahap dan tunggu pemilik.
```

**T1 — Model data**
```
Kerjakan tahap T1 sesuai bagian 4. Folder: docs/0.1/T1-model-data/. Prasyarat: bukti selesai T0 terisi.
Audit migrasi, model, enum terhadap spec.md; skema akhir yang dinilai, bukan jumlah migrasi. Tanpa tabel Gmail dan tanpa tabel konfigurasi AI. Jangan menghapus tabel fitur yang dibatalkan tanpa keputusan pemilik; jangan vendor:publish migrasi Spatie.
Berhenti setelah laporan tahap.
```

**T2 — Autentikasi, peran, izin**
```
Kerjakan tahap T2 sesuai bagian 4. Folder: docs/0.1/T2-autentikasi/. Prasyarat: T1.
Ikuti keputusan di implementation_plan.md (D1 reproduksi, D9/D10 diperbaiki). Seeder hanya dua akun yang tertulis di spec.md; jangan menulis password lain dan jangan menjalankan seeder pada DB berisi data.
Berhenti setelah laporan tahap.
```

**T3 — Lapisan provider AI**
```
Kerjakan tahap T3 sesuai bagian 4. Folder: docs/0.1/T3-ai-provider/. Prasyarat: T1.
Konfigurasi AI hanya dari config/ai.php (.env); jangan membuat tabel atau halaman pengaturan AI. Uji dengan Http::fake dan key palsu; kode embedding/biaya yang tak terpakai dibiarkan.
Berhenti setelah laporan tahap.
```

**T4 — Kerangka antarmuka**
```
Kerjakan tahap T4 sesuai bagian 4. Folder: docs/0.1/T4-kerangka-antarmuka/. Prasyarat: T0, T2.
Bootstrap 5.3 CDN saja, tanpa Sneat; UI berbahasa Indonesia; item sidebar hanya bila izin terpenuhi dan rutenya ada. Pemeriksaan responsif 320/375/1024/1280 px dikerjakan pemilik.
Berhenti setelah laporan tahap.
```

**T5 — Integrasi GHL**
```
Kerjakan tahap T5 sesuai bagian 4. Folder: docs/0.1/T5-ghl/. Prasyarat: T1.
GHL dibaca live, tidak dicerminkan ke database. Semua panggilan di tes memakai Http::fake. Jangan menulis GHL_API_KEY ke berkas mana pun. Perilaku GHL yang belum terbukti (PUT read/star) dilaporkan, bukan ditebak.
Berhenti setelah laporan tahap.
```

**T6 — Inbox dan antarmuka**
```
Kerjakan tahap T6 sesuai bagian 4. Folder: docs/0.1/T6-inbox-antarmuka/. Prasyarat: T2–T5.
Hanya tahap 1 (daftar, thread, panel profil, pembaruan langsung, star/read, modal eskalasi). Tahap 2 (composer) hanya bila pemilik memintanya. Tanpa cron job; pembaruan lewat SSE dengan cadangan polling.
Berhenti setelah laporan tahap.
```

**T7 — Konfigurasi AI dan ringkasan**
```
Kerjakan tahap T7 sesuai bagian 4. Folder: docs/0.1/T7-konfigurasi-ai/. Prasyarat: T0, T3.
AI dihubungkan lewat .env (enam variabel AI_*) dan dipakai hanya untuk meringkas seluruh percakapan menjadi alasan + detail masalah eskalasi. ai:check tidak pernah mencetak key. Klien AI di-mock; jaringan di-fake.
Berhenti setelah laporan tahap.
```

**T8 — Eskalasi**
```
Kerjakan tahap T8 sesuai bagian 4. Folder: docs/0.1/T8-eskalasi/. Prasyarat: T3, T5–T7.
Kasus dibuat manual oleh agen; tidak ada jalur AI yang membuat kasus. Hanya tahap 1 dan revisi V71–V75; butir "Ditunda" tetap ditunda. Konfirmasi dua kasus bersamaan ke tim yang sama harus ditolak (uji; pembuktian konkurensi pada MySQL oleh pemilik).
Berhenti setelah laporan tahap.
```

## 6. Verifikasi akhir

Pemilik menjalankan; agen menyusun tabel lulus/gagal dari semua `acceptance_criteria.md`:
1. `php artisan test` hijau (sqlite), `vendor/bin/pint --test` bersih, `npm run build` sukses bila aset berubah.
2. `migrate:fresh` + `db:seed` berhasil.
3. Uji ujung-ke-ujung dengan akun admin dan agent: login → Conversations (data GHL) → ringkas percakapan dengan AI → buat kasus eskalasi manual → kelola kasus; `php artisan ai:check` OK.
4. Periksa batasan global (bagian 2) satu per satu; `grep -rni sneat resources public` kosong.

Setelah itu jalankan langkah 11 pada bagian 4 (penutupan).
