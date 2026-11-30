# Laporan Fitur

## T0 — Fondasi dan deployment (tahap kerangka)

**Berkas dibuat/diubah**
- Diubah: `composer.json`, `bootstrap/app.php`, `app/Providers/AppServiceProvider.php`, `.env.example`, `tests/Pest.php`.
- Dibuat: `routes/api.php`, `config/{ghl,gmail,ai,ai_pricing}.php`, `docker-compose.yml`, `public/css/app.css`, `tests/Feature/FoundationTest.php`, `docs/0.1/{KEPUTUSAN,REVISI,LAPORAN}.md`.
- Ditunda atas keputusan pemilik: `Dockerfile`, `entrypoint.sh` (ke T11), beserta compose prod dan vhost nginx.

**Tes (`tests/Feature/FoundationTest.php`)**
- `/up` → 200 (SDD: "GET /up → 200").
- `X-Forwarded-Proto: https` → `url()` berskema `https` (SDD: trustProxies aktif; 10.8 butir 3).
- Exception pada rute web yang `expectsJson` → JSON 500 (SDD 08.11).
- Rute web tanpa `expectsJson` tidak dirender JSON (pembeda untuk tes sebelumnya).
- `RefreshDatabase` diaktifkan untuk `tests/Feature` di `tests/Pest.php`.

**Perintah untuk pemilik (tidak dijalankan agen)**
- `composer update spatie/laravel-permission`
- `composer test` (atau `php artisan test --filter=FoundationTest`)
- `vendor/bin/pint --test`

**Paket baru:** `spatie/laravel-permission ^6.0` (hanya diubah di `composer.json`; `composer.lock` tidak disentuh). `dompdf`/`excel` tidak ditambahkan (tanpa pemakai, D17).

**Asumsi dan butir ambigu:** lihat `KEPUTUSAN.md` G1–G6 dan `REVISI.md`. Khususnya `ExampleTest` bawaan (G4) dapat membuat `composer test` merah sampai pemilik memutuskan.

**Belum dijalankan/diuji.**

## T1 — Model data

**Berkas dibuat/diubah**
- Migrasi (13 berkas baru): `2026_07_01_000000_add_is_admin_to_users_table`, `2026_07_30_000000_create_permission_tables`, `2026_08_01_000001…000008` (gmail, konten AI Center, konfigurasi AI, conversations+messages, ai_logs+drafts, analyses+conversation_cases, workflow executions, eskalasi).
- Enum (40 berkas) di `app/Enums`, `app/Enums/AiCenter`, `app/Enums/Escalation`.
- Model (30 berkas) di `app/Models` (`User` diubah: `HasRoles`, `is_admin`, `isDeveloper`, `isAdmin`; `Conversation::resolveRouteBinding`; cast `encrypted` pada `AiModel`, `AiSetting`, `GmailAccount`, `GmailSetting`).
- Tes: `tests/Feature/ModelData/{SchemaTest,EnumValuesTest,EncryptedCastsTest,ConversationRouteBindingTest}.php`.
- Dokumen: `KEPUTUSAN.md` (G7–G12), `REVISI.md` (R4–R5), `JOURNEY.md`.

**Tes dan kriteria penerimaan**
- `SchemaTest`: kolom tiap tabel persis sesuai 01; tabel `sop*` tidak ada; indeks unik `conversations.ghl_conversation_id`, `messages.gmail_message_id`, `messages.ghl_message_id`, `analyses.conversation_id`, `conversation_cases.conversation_id`, `workflow_executions.conversation_id` (+ unik lain); kolom Gmail/GHL nullable.
- `EnumValuesTest`: nilai enum persis 01.9 (+ 04.1, 04.4, 07.5).
- `EncryptedCastsTest`: `api_key`, token Gmail, `client_secret` terenkripsi di DB dan terbaca kembali, tersembunyi dari `toArray()`.
- `ConversationRouteBindingTest`: aturan 05.2 (id lokal → `ghl_conversation_id` → null/404).

**Perintah untuk pemilik (tidak dijalankan agen)**
- `composer update spatie/laravel-permission` (bila belum)
- `php artisan migrate:fresh`
- `php artisan test --filter=ModelData`
- `vendor/bin/pint --test`
- Bandingkan skema dengan dump: `php artisan db:show --tables` / `SHOW CREATE TABLE` (lihat G8, G9).

**Paket baru:** tidak ada.

**Butir ambigu/asumsi:** `KEPUTUSAN.md` G7–G12.

**Belum dijalankan/diuji.**
