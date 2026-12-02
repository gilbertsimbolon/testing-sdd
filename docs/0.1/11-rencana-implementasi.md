# 11 — Rencana Implementasi (membangun ulang dari SDD 0.1)

> Urutan tugas agar sistem dapat dibangun ulang secara bertahap dan setiap tahap dapat diverifikasi. **Tiap tugas T0–T10 punya folder sendiri** (`T<n>-<fitur>/`) berisi `SDD.md` (lingkup, prasyarat, tes, selesai bila) dan spesifikasinya; berkas ini menyimpan batasan global, urutan, dan T12. Tiap tugas merujuk bagian SDD dan menyebut **bukti selesai**.
> Aturan global: ikuti konvensi Laravel + Pint (`laravel` preset); UI berbahasa Indonesia; identifier/komentar/commit berbahasa Inggris; tes Pest, `tests/Feature` memakai `RefreshDatabase`, sqlite in-memory (tanpa SQL khusus MySQL pada jalur yang diuji).

## Batasan global (tidak boleh dilanggar)

1. Jangan `php artisan key:generate` pada lingkungan berisi data (nilai `encrypted` jadi tak terbaca). `GHL_API_KEY` dan kunci provider AI tidak pernah di Blade/log/respons.
2. Konfigurasi AI (provider, model, parameter, dan API key) hanya di `.env` → `config/ai.php`; tidak ada tabel atau halaman pengaturan AI (V8).
3. `bootstrap/app.php` `trustProxies(at: '*')` tidak boleh dihapus.
4. `Dockerfile`/`entrypoint.sh` identik di `main` dan `deploy`; promosi hanya `main` → `deploy`.
5. Cadangan `.env` bernama `.env.backup`.
6. Tidak ada jalur AI yang membuat `EscalationCase` atau menandai `escalation_status='escalated'`.
7. GHL tidak pernah dicerminkan ke database (kecuali anchor percakapan).
8. Perubahan perilaku yang tercantum di register cacat (00.4) adalah **keputusan terpisah**; jangan diperbaiki diam-diam saat "membangun ulang".

## Urutan tugas

### T0 — Kerangka dan infrastruktur
- Proyek Laravel 13 / PHP 8.3; paket: `spatie/laravel-permission ^6`, `pestphp/pest ^4.7`, `pest-plugin-laravel ^4.1`, `laravel/pint`, `laravel/tinker`, `barryvdh/laravel-dompdf`, `maatwebsite/excel` (dua terakhir opsional — tanpa pemakai).
- `bootstrap/app.php` (10.3, 08.11): rute web/api/console/health `/up`; alias middleware `admin`, `role`, `permission`, `nostore.json`; `trustProxies('*')`; `shouldRenderJsonWhen`.
- `Dockerfile`, `entrypoint.sh`, compose dev/prod, nginx (10). `config/{ghl,ai,ai_pricing}.php` (03.2, 04.8, 04.9). `.env.example` (10.5). Front-end: **Bootstrap 5.3 + Boxicons + Chart.js + SweetAlert2 dari CDN, tanpa Sneat, tanpa Vite/Tailwind untuk UI** (T4, 02.2); tulis `public/css/app.css` dengan kelas pengganti Sneat.
- **Selesai bila:** `composer test` hijau pada kerangka kosong; container `app` healthy di `/up`.

### T1 — Model data
- 76 migrasi sesuai 01 (urutan kronologis; hasil akhir identik dengan dump), model, enum, tanpa `casts` terenkripsi (key AI hanya di `.env`, G25; tidak ada tabel Gmail, V9), `resolveRouteBinding` `Conversation`.
- **Selesai bila:** `migrate:fresh` menghasilkan skema yang sama dengan 01 (cocokkan indeks unik `conversations.ghl_conversation_id`, `messages.ghl_message_id`, `analyses.conversation_id`, `conversation_cases.conversation_id`, `workflow_executions.conversation_id`).

### T2 — Autentikasi, peran, izin
- Login/logout/profil/reset (09.1), `RolePermissionSeeder` (09.2), `Gate::before`, `UserController`, peta rute→izin (09.2).
- **Keputusan sebelum membangun:** cacat D1 (view `emails.lupa-password`), D9, D10 — reproduksi atau perbaiki (catat pilihan).
- **Selesai bila:** kriteria 09.6 lolos.

### T3 — Lapisan provider AI
- `AiProvider`, DTO, `AiProviderFactory`, 3 keluarga adapter, `AiConfigurationService` (lantai 2048 token, sumber `config/ai.php` = `.env`), `AiClientService` (`chat`/`json`), `GenerateReplyException` + klasifikasi galat, `OpenAiEmbeddingClient`, `AiCostEstimator` (04).
- **Seluruh konfigurasi AI hanya di `.env`** (provider, model, parameter, dan key per provider: `OPENAI_API_KEY`, `OPENROUTER_API_KEY`, `ANTHROPIC_API_KEY`, `GEMINI_API_KEY`, `OLLAMA_API_KEY`; 04.1a). Tidak ada tabel `ai_models`/`ai_settings` dan **tidak ada halaman *Settings → AI Configuration*** (04.7; G25–G26).
- **Selesai bila:** kriteria 04.10 lolos (uji dengan `Http::fake`).

### T4 — Kerangka antarmuka (layout, sidebar, navbar, responsif)
- `layouts/app` (viewport, struktur layout, flash, overlay), `partials/navbar`, `partials/sidebar` (menu per izin; Conversations adalah menu, bukan judul grup; item dengan rute yang belum ada dilewati), logo bulat `logo-profil.jpg` di panel, kerangka halaman Conversations tiga kolom, `public/css/app.css` (kelas pengganti Sneat + media query responsif 1199.98/767.98 px), skrip kerangka (toggle, panel geser, tooltip), halaman Dashboard sementara (hanya Admin; agent langsung ke Conversations setelah login), kerangka Eskalasi (Kasus Eskalasi, Template Eskalasi), Pengguna, Profil, dan `errors/*` memakai kerangka ini; jam lokal dan mode gelap/terang di navbar (02).
- Pengganti T4 Gmail lama: sistem tidak menghubungkan Gmail, percakapan langsung dari API GHL (V9).
- **Selesai bila:** kriteria 02.9 lolos (termasuk responsif 320/375/1024/1280 px dan `grep -rni sneat resources public` kosong).

### T5 — Integrasi GHL
- `GoHighLevelApiService` (header, versi per keluarga, retry, pool), `GhlParserService`, DTO, `GhlThreadLoader` (paginasi `lastMessageId`, batas 50×100), `GhlConversationAnchorService`, `GhlSendService` (kanal), **`GhlPaymentService` + rantai receipt** (03.7).
- **Selesai bila:** kriteria 03.9 lolos, terutama: transaksi `pending` tersembunyi; `failed` tanpa panggilan receipt; `receipt_display="REC67342"`; `chargeSnapshot.receipt_number`/`receipt_url` tak pernah dipakai.

### T6 — Inbox (kontroler + UI inti)
- `InboxController` (menggantikan kerangka T4; halaman tiga kolom Conversations: daftar customer, percakapan, detail profil; daftar GHL + filter lokal + kontrak AJAX), `AuthorizesConversationAccess`, `PreventJsonResponseCaching`, `EmailBodyRenderer` + image proxy, `ConversationThreadFormatter` (08.3, 08.6–08.7, 05.4).
- Layout, sidebar, navbar, dan CSS **sudah dibangun di T4**; Inbox hanya mengisi `@section('content')` dengan kelas `lockViewport`.
- **Tahap 1 (dibangun):** daftar GHL, thread, panel profil, polling, star/read/status, `EmailBodyRenderer` + image proxy. **Tahap 2 (setelah T7):** composer, toolbar AI, eskalasi, tab AI Case, `table-filter` (V13).
- View + JS: `inbox/index` dan komponen, `GhlInboxListService` (daftar, filter, urutan), `inbox-navigation.js`, `inbox-polling.js` (7 s/5 s, single-flight), `inbox-selection.js`, `inbox-row-star.js`, `inbox-tabs.js`, `inbox-time.js`, `inbox-composer.js`, `inbox-toolbar.js` (tanpa jalur mati D17 bila diputuskan), `table-filter.js` (08).
- **Selesai bila:** kriteria 08.12 butir 1–6 lolos.

### T7 — Pipeline Generate Reply
- `ConversationCase`, `CaseContextBuilder`/`ContextResolver`, `CaseAnalyzer` (flag off), `KnowledgeRetriever` (+ embedding, flag off), `CasePromptFactory` (**salin teks dari lampiran 05a**), `CaseDecisionParser`, `ActionRegistry`, `ActionExecutor`, `FinalReplyGenerator`, `ReplyValidator` (+ pola regex lampiran 05a), `CaseReplyGenerator`, `DecisionExecutor`, `CaseStateService`, `DraftService`, `AiGenerationService`, `DraftController` (generate/send/approve/reject/update + guard klaim), `ReplySubjectFormatter`, `AiReplyBodySanitizer` (05).
- AI tools manual (05.15) dan `InboxToolsService::extractInformation` (05.10).
- **Keputusan sebelum membangun:** D2, D5, D6, D14, D15 — reproduksi atau perbaiki.
- **Selesai bila:** kriteria 05.17 lolos (uji dengan `FakeEmbeddingClient`/`Http::fake`, tanpa panggilan jaringan nyata).

### T8 — AI Center
- Controller + view KB, Reply Template, AI Instruction, Forbidden Action, Template Variable, Category, AI Logs (+ `SecretRedactor`), Workflow Builder + validasi + `workflow-editor.js` (06).
- Seeder sesuai 06.10 (**salin isi dari berkas seeder**).
- **Selesai bila:** kriteria 06.11 lolos.

### T9 — Eskalasi
- Menu sidebar **Eskalasi** (Kasus Eskalasi, Template Eskalasi) sudah ada sebagai kerangka dari T4; T9 menggantikan `EscalationCaseController` dan `EscalationTypeController` dengan isi sebenarnya (V11).
- `Escalation` (tipe, dua jalur UI — D3), `EscalationSetting`, `EscalationAiService`, `EscalationConfirmationService`, `EscalationCaseService`, `EscalationCaseController`, enum eskalasi, `UnfinishedEscalationExists`, view `escalations/*` (07).
- **Keputusan sebelum membangun:** D3, D4, D8.
- **Selesai bila:** kriteria 07.6 lolos, termasuk uji konkurensi dua konfirmasi bersamaan pada MySQL.

### T10 — Dashboard dan Reports
- `DashboardStatsService`, `ResponseTimeCalculator`, `ReportsController` + view (08.8). `UserController` dibangun di T2 (09.3).
- **Selesai bila:** kriteria 08.12 butir 7 lolos (butir 8 sidebar ada di T6; 09.6 di T2).

### T11 — Deployment dan CI
- `docker-compose.prod.yml` (app/queue/scheduler), vhost nginx, `DEPLOY.md`, `.github/workflows/ci.yml`, `CODEOWNERS` (10).
- **Selesai bila:** kriteria 10.8 lolos.

### T12 — Verifikasi akhir (menyeluruh)
1. `php artisan test` hijau (sqlite); `vendor/bin/pint --test` bersih; `npm run build` sukses.
2. `migrate:fresh` + `db:seed` menghasilkan data bawaan 06.10 (catat D13: `AiCenterSeeder` tidak ikut kecuali dipanggil).
3. Uji ujung-ke-ujung dengan akun developer dan agent: login → Conversations → Generate → edit → Send → Escalate (teks → konfirmasi) → kelola kasus → email ke customer.
4. Cocokkan **semua Kriteria penerimaan** di bagian 02, 03, 04, 05, 06, 07, 08, 09, 10.
5. Periksa batasan global 1–8 satu per satu.

## Peta dependensi

```
T0 ─ T1 ─┬─ T2 ─────────────────────────────┐
         ├─ T3 ─┐                            │
         ├─ T4 ─┤                            │
         └─ T5 ─┴─ T6 ─ T7 ─ T8 ─ T9 ─ T10 ─ T11 ─ T12
```
T3, T4, T5 dapat dikerjakan paralel (T4 hanya membutuhkan T0 dan T2; T3 dan T5 membutuhkan T1). T6 membutuhkan T2, T3, T4, T5. T7 membutuhkan T3, T5, dan T6. T9 membutuhkan T7 (`ActionExecutor::recordHumanEscalation`) dan T3.
