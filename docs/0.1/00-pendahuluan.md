# AI Email Assistant — Spec-Driven Development

| | |
|---|---|
| **ID Spesifikasi** | SDD-0.1 (baseline sistem) |
| **Tanggal audit** | 28 November 2026 |
| **Basis** | kode pada cabang `main`, commit `d109a14` (working tree bersih) |
| **Metode** | audit statis langsung dari kode, migrasi, konfigurasi, dan dump `db_ai_email_assistant.sql`; **tidak ada kode yang dijalankan** (PHP tidak terpasang di lingkungan audit) |
| **Status** | Draft untuk ditinjau |

## 0.1 Tujuan

Dokumen ini adalah **baseline** yang menggambarkan sistem *apa adanya sekarang*: sebuah aplikasi Laravel 13 (PHP 8.3) yang menarik percakapan pelanggan dari **GoHighLevel (GHL)** (langsung lewat API; **tanpa Gmail**, revisi V9), membuat draf balasan dengan LLM lewat pipeline dua tahap berbasis "kasus" (case-centric), lalu meneruskannya melalui peninjauan agen, pengiriman, dan manajemen eskalasi.
Tujuannya: bila dokumen ini dipakai sebagai satu-satunya acuan untuk membangun ulang sistem, hasilnya berperilaku sama.

**Hubungan dengan SDD 0.2 (`docs/0.2`):** 0.2 (SPEC-001) adalah perubahan atas fitur eskalasi. Kode yang diaudit **sudah memuat** perubahan itu, sehingga 0.1 mendokumentasikannya sebagai perilaku sekarang (tombol "Sudah di eskalasi" sebagai satu-satunya pembuat kasus, aturan satu kasus belum selesai per percakapan+tim, dst. — 07). 0.1 tidak bergantung pada 0.2 dan tidak mengikuti formatnya.

## 0.2 Prinsip penulisan

1. **Hanya fakta dari kode.** Setiap aturan berasal dari file yang dibaca; yang tidak dapat dipastikan ditandai **[TIDAK TERVERIFIKASI]**. Klaim yang diragukan diverifikasi dengan `grep`/dump SQL sebelum ditulis, dan beberapa klaim awal koreksi selama audit (mis. status enum, bahasa instruksi, validasi lupa-password).
2. **Teks prompt dan pola regex disalin otomatis dari source** (lampiran 05a), bukan diketik ulang.
3. **Perilaku yang tampak keliru dicatat apa adanya**, bukan diperbaiki diam-diam (register cacat 0.4). Keputusan memperbaiki atau mereproduksi ada pada pemilik SDD.
4. UI berbahasa Indonesia; identifier, komentar, dan commit berbahasa Inggris.

## 0.3 Peta dokumen

| Berkas | Isi | Sumber utama |
|---|---|---|
| `00-pendahuluan.md` | tujuan, peta, cacat, koreksi, batas audit | seluruh audit |
| `11-rencana-implementasi.md` | batasan global 1–8, urutan tugas, peta dependensi, T12 | — |
| `ATURAN-EKSEKUSI.md` | **aturan untuk agen**: hanya menulis kode, tanpa instalasi/tes; pemilik menguji manual; format laporan | — |
| `JOURNEY.md` | catatan manual pemilik: prompt yang dipakai tiap langkah, hasil uji lokal, review, revisi (agen menambah blok per fitur; pengujian lokal & review diisi pemilik) | — |
| `KEPUTUSAN.md` | keputusan pemilik atas D1–D19 + celah SDD (diisi sebelum eksekusi; templatnya di `cara-menjalankan-sdd-0.1.md`, bagian 13.5) | — |
| `T0-fondasi-deployment/` | `SDD.md` + `10-konfigurasi-dan-deployment.md` — kerangka, Docker, nginx, env, CI (T0 dan T11) | `Dockerfile`, `docker-compose*.yml`, `DEPLOY.md` |
| `T1-model-data/` | `SDD.md` + `01-model-data.md` — skema 76 migrasi, enum, relasi | `database/migrations`, `app/Models`, `app/Enums`, dump SQL |
| `T2-autentikasi/` | `SDD.md` + `09-autentikasi-dan-izin.md` — login, peran, izin, pengguna, rahasia | `routes/web.php`, seeders |
| `T3-ai-provider/` | `SDD.md` + `04-ai-provider-layer.md` — 5 provider, adapter, konfigurasi, embedding, biaya | `app/Services/AI`, `config/ai*.php` |
| `T4-kerangka-antarmuka/` | `SDD.md` + `02-kerangka-antarmuka.md` — layout, sidebar, navbar, CSS, responsif | `resources/views/layouts`, `partials`, `public/css` |
| `T5-ghl/` | `SDD.md` + `03-ghl-integration.md` — API GHL, thread, kontak, pembayaran & receipt | `app/Services/Ghl`, `config/ghl.php` |
| `T6-inbox-antarmuka/` | `SDD.md` + `08-antarmuka-dan-operasional.md` — inbox, composer, polling, render email, image proxy, tabel | `resources/views`, `public/js`, `EmailBodyRenderer` |
| `T7-pipeline-generate-reply/` | `SDD.md` + `05-pipeline-generate-reply.md` + `05a-lampiran-teks-prompt-dan-pola.md` — pipeline dua-LLM, validator, draf, AI tools; prompt & regex verbatim | `app/Services/Case`, `DraftController`, `CasePromptFactory` |
| `T8-ai-center/` | `SDD.md` + `06-ai-center.md` — KB, instruksi, template, workflow builder, AI logs, seeder | `app/Http/Controllers/AiCenter`, seeders |
| `T9-eskalasi/` | `SDD.md` + `07-escalation.md` — tipe, konfirmasi, kasus, linimasa, email ke customer | `app/Services/Escalation` |
| `T10-dashboard-reports/` | `SDD.md` + `08-dashboard-reports.md` (bagian 8.8 yang dipisah dari 08) | `DashboardStatsService`, `ReportsController` |
| `cara-menjalankan-sdd-0.1.md` | panduan + prompt eksekusi (acuan alur, bukan spesifikasi) | — |

> Nomor bagian di dalam berkas (mis. 03.9, 05.17) **tidak berubah**; rujukan silang antarfitur memakai nomor itu dan lokasinya lewat peta ini. Tiap folder fitur berdiri sendiri: `SDD.md` memuat lingkup, prasyarat, rujukan silang, cacat terkait, tes, dan kriteria selesai.

> `cara-menjalankan-sdd-0.1.md` adalah acuan alur kerja membangun ulang (bagian I panduan, bagian II prompt), **bukan spesifikasi perilaku sistem**. Agen membacanya hanya untuk alur, bukan untuk perilaku. Revisi spesifikasi selama build dicatat di `REVISI.md` dan `KEPUTUSAN.md`, lalu dipindahkan manual ke docs.

## 0.4 Register cacat dan keganjilan terverifikasi

Dicatat apa adanya; tidak diubah oleh SDD ini. Referensi ke bagian yang membahasnya.

| # | Temuan (terverifikasi) | Dampak | Bagian |
|---|---|---|---|
| D1 | View `emails.lupa-password` **tidak ada** (tidak di working tree maupun riwayat git) | `POST /lupa-password` → HTTP 500 setelah token ditulis; alur reset password tidak berfungsi | 09.1 |
| D2 | `ActionExecutor` untuk `reset_password`, `lookup_order`, `send_invoice` hanya mengembalikan sukses palsu (`uniqid`) tanpa operasi nyata | LLM #2 diberi "Backend Action Confirmed SUCCESSFUL" dan validator menganggap klaim "selesai" terkonfirmasi | 05.11 |
| D3 | Dua UI mengedit entitas `Escalation`: *Kelola Kasus & Template* (menggabung config) vs *AI Center → Escalations* (menimpa `configuration`, tanpa `team`/`priority`/templat/email) | tipe yang dibuat/diedit lewat AI Center tak punya tim → konfirmasi eskalasi 422 dan tim/templat tersimpan hilang | 07.1 |
| D4 | `DELETE /escalations/{id}` hanya butuh `manage escalations` (peran agent memilikinya) dan menghapus kasus + event (FK cascade) | kasus bisa terhapus permanen oleh agent | 07.5, 09.3 |
| D5 | Thread dipotong `Str::limit(thread, 8000, '')` (8000 karakter **pertama**) | pada thread panjang (mode full) pesan **terbaru** hilang dari prompt | 05.5 |
| D6 | `ReplyValidator::stateConfirms` memeriksa status eskalasi `waiting`, tetapi enum bernilai `waiting_for_team`/`waiting_for_customer` | kondisi tersebut tidak pernah cocok | 05.12 |
| D7 | `forbidden_actions` dimuat ke konteks tetapi tidak ditulis ke prompt mana pun; `ai_center_settings.confidence_review_threshold/default_fallback_tone/default_escalation_target` tak dibaca | fitur/pengaturan tampak ada tetapi tak berpengaruh | 06.4, 01.5 |
| D8 | Keunikan satu kasus belum selesai per (percakapan, tim) hanya dijaga `lockForUpdate` + cek ulang; **tidak ada indeks unik** DB; pada sqlite (tes) `lockForUpdate` tak berefek | jaminan konkurensi bergantung pada MySQL | 07.4 |
| D9 | `UserSeeder` (dipanggil `DatabaseSeeder`) menegaskan ulang password dev tiap dijalankan (`batordev`, `agentdemo`) | `db:seed` pada DB berisi data mereset dua akun ke password diketahui | 09.4 |
| D10 | Tidak ada rate limiting/throttle pada login; token reset tidak memeriksa umur | brute-force login tak dibatasi; token reset tak kedaluwarsa | 09.1 |
| D11 | `DEPLOY.md` menyatakan `ATTR_SSL_VERIFY_SERVER_CERT=false` di `config/database.php`; kode tidak memuatnya | dokumentasi tidak sesuai kode | 10.3 |
| D12 | `.env.example` mengisi `GHL_CONVERSATIONS_API_VERSION=2021-04-15`, default kode `2021-07-28` | lingkungan tanpa env memakai versi yang (menurut komentar) ditolak GHL. **Diperbaiki (V12):** default kode kini `2021-04-15`, sama dengan `.env.example` | 03.2 |
| D13 | `AiCenterSeeder` dan `AiCenterEscalationSeeder` tidak dipanggil `DatabaseSeeder` | setelah `migrate:fresh --seed`, tabel `escalations` kosong (picker tak punya tipe) | 06.10 |
| D14 | Regenerate tanpa `as_new_version` memperbarui (menimpa) draf aktif yang sama | tidak ada versi baru kecuali flag dikirim | 05.13 |
| D15 | Nomor receipt dipaksa berawalan `REC` pada beberapa jalur (`InboxToolsService`, `EscalationAiService`, `EscalationCaseService`, `EscalationCaseController`) bila belum diawali "rec" | nilai receipt GHL yang tidak berawalan REC menjadi `REC{nilai}` | 03.7, 05.10, 07 |
| D16 | Kartu/grafik dashboard "incoming/outgoing" dihitung dari tabel `messages` (hanya Gmail) | **dalam bangun ulang tanpa sumber** (Gmail dihapus, V9/G28): perlu keputusan | 08.8 |
| D17 | Kode mati (tidak dirujuk jalur produksi): `ReplyTemplateRetriever`, `LegacyCaseStateAdapter`, `DynamicActionRegistry`, `AiCenterPipeline`, `WorkflowEngine`, `WorkflowMatchingEngine`, `IntentDetectionEngine`, `PromptBuilder`, `ReplyTemplateResolver`, `TemplateVariableResolver`, evaluator kondisi, `AnalysisService`, `EscalationCaseService::assign`, `GoHighLevelApiService::getOrders/getOrder`, handler JS `detect-intent`/`dynamic-action`/workflow di `inbox-toolbar.js`, tabel `workflow_executions*`, paket `dompdf`/`excel` | tidak berpengaruh pada perilaku; menambah ukuran | 05.16, 06.8, 08.5 |
| D18 | Event `MessageReceived` di-dispatch tetapi tidak punya listener | tanpa efek | 02.4 |
| D19 | `AiConfigurationService::save()` (menulis ke `ai_settings`) tak punya pemanggil | **tidak berlaku pada bangun ulang**: tabel `ai_settings`/`ai_models` tidak ada, konfigurasi AI hanya di `.env` (V8) | 04.3 |

## 0.5 Koreksi terhadap CLAUDE.md (hasil audit)

> **Revisi pemilik (V7/V8, G25–G26):** pada bangun ulang, seluruh konfigurasi AI (termasuk API key) hanya ada di `.env` → `config/ai.php`; tabel `ai_models`/`ai_settings` dan halaman *Settings → AI Configuration* **tidak ada** (04). Butir 1 di bawah merekam kondisi kode asli sebelum revisi.

1. **"AI configuration lives in two tables that disagree"** — pada kode saat ini halaman *Settings → AI Configuration* menulis ke `ai_models` (baris yang dibaca `AiConfigurationService`). Hanya `AiConfigurationService::save()` yang masih menulis ke `ai_settings` dan tidak dipanggil. Invarian tetap berlaku: baca dan tulis harus menuju baris yang sama.
2. **"Blade + Tailwind 4 + Vite; no SPA framework"** — benar untuk "tanpa SPA", tetapi UI kode asli memakai template **Sneat** (di atas Bootstrap 5) + JS vanilla di `public/js`; Vite/Tailwind hanya membangun halaman `welcome` (08.1). **Keputusan untuk bangun ulang: tanpa Sneat — cukup Bootstrap 5.3 dari CDN + Boxicons + Chart.js + SweetAlert2 + satu CSS kustom kecil; seluruh kelas Sneat yang dipakai sudah didaftar beserta penggantinya di 002.2 (T4).**
3. Peringatan lain di CLAUDE.md (jangan `key:generate` pada DB berisi data; jangan log/render rahasia; DB menang atas env; nama cadangan `.env.backup`; queue/scheduler container terpisah; `Dockerfile` dibagikan di kedua cabang; `trustProxies`) **dikonfirmasi** oleh kode/konfigurasi.

## 0.6 Batas audit (yang SDD ini TIDAK menjamin)

Agar "sama" tidak diklaim berlebihan:
- **Tidak ada eksekusi.** Tes tidak dijalankan; perilaku diturunkan dari pembacaan kode.
- **Antarmuka pada tingkat kontrak**, bukan markup/CSS/JS baris-per-baris (Blade 10.053 baris; JS 6.442 baris; CSS 1.306 baris). **Front-end dibangun dengan Bootstrap saja (tanpa template Sneat)**, mengikuti kontrak T4 (02.2); tampilan visual boleh berbeda selama struktur, kelas, atribut `data-*`, endpoint, dan perilaku sama.
- **Tidak dibaca rinci:** isi `EmailBodyRenderer` selain API dan aturan keamanan (1136 baris; algoritme pemisahan kutipan/ke-teks hanya diringkas), `public/js/*` selain kontrak endpoint/interval, komponen mati di D17 (diaudit hanya keterhubungannya), isi uji (hanya daftar), dan kode WorkflowEngine/PromptBuilder/IntentDetectionEngine.
- **Data bawaan** (seeder KB ±45 + 12 artikel Help Center, instruksi AI, template) dirujuk per judul dan harus dibangkitkan dari berkas seeder; teksnya tidak diulang (06.10). Teks instruksi/templat refund pada migrasi `2026_08_18_000001_rework_refund_review_escalation_logic` juga berada di migrasi itu.
- **Perilaku API eksternal** (GHL, penyedia LLM, endpoint internal `backend.leadconnectorhq.com/payments/receipts/preview`) bergantung pada pihak ketiga yang dapat berubah; SDD merekam kontrak yang dipakai kode.
- **Non-determinisme LLM:** teks balasan yang dihasilkan tidak dapat identik; yang dijamin adalah prompt, alur, validasi, dan persistensi.

## 0.7 Cara memakai SDD ini untuk membangun ulang

Ikuti `11-rencana-implementasi.md` (urutan) dan kerjakan satu folder fitur `T0…T10` per tahap, mulai dari `SDD.md` di folder itu. Untuk setiap tugas: baca bagian rujukannya, bangun, lalu cocokkan **Kriteria penerimaan** di akhir bagian itu. Di mana SDD dan kode berbeda, **kode pada commit yang diaudit yang menang** (lampiran 05a secara khusus).
