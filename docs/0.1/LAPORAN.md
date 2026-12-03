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

## T2 — Autentikasi, peran, izin, pengguna

**Keputusan cacat dari pemilik:** D1 reproduksi, D9 perbaiki, D10 perbaiki (lihat `KEPUTUSAN.md`).

**Berkas dibuat/diubah**
- Diubah: `bootstrap/app.php` (`redirectGuestsTo`/`redirectUsersTo`), `app/Providers/AppServiceProvider.php` (`Gate::before` untuk `manage everything`), `routes/web.php`, `database/seeders/DatabaseSeeder.php`.
- Dibuat: `app/Http/Controllers/{Auth/LoginController,Auth/PasswordResetController,ProfilController,UserController,DashboardController}.php`; `app/Http/Middleware/EnsureUserIsAdmin.php`; `app/Http/Requests/{Login,ForgotPassword,ResetPassword,UpdateProfile,UpdatePassword,StoreUser,UpdateUser}Request.php`; `database/seeders/{RolePermissionSeeder,UserSeeder}.php`; `resources/views/layouts/guest.blade.php`, `resources/views/auth/{login,lupa-password,reset-password}.blade.php`.
- Tes: `tests/Feature/Auth/{LoginTest,PasswordResetTest,ProfileTest,PermissionTest,UserManagementTest}.php`.
- Dokumen: `KEPUTUSAN.md` (G13–G18, D1/D9/D10), `REVISI.md` (R6–R7), `JOURNEY.md`.

**Tes dan kriteria 09.6**
- #1 agent 403 (`PermissionTest`, rute probe + `/users` nyata); agent dapat membuka inbox/escalations/reports (probe).
- #2 developer lolos semua, termasuk saat izin dicabut dari role (`Gate::before`).
- #3 tidak dapat menghapus diri sendiri; email unik (`UserManagementTest`).
- #4 pesan login gagal persis + input email dipertahankan; throttle (D10) (`LoginTest`).
- #5 token salah/tidak ada → pesan Indonesia; token dihapus setelah dipakai; token >60 menit ditolak (`PasswordResetTest`); D1 terdokumentasi (500).
- #6 **belum dicakup** (G14; butuh T4/T6).
- Tambahan: seeder idempoten, D9 (password tidak di-reset), profil/password (09.1).

**Perintah untuk pemilik**
- `php artisan migrate:fresh --seed` (membuat 2 akun bawaan: `administrator@katalis.app`, `agent@katalis.app` (password keduanya `password`))
- `php artisan test --filter=Auth`
- `vendor/bin/pint --test`

**Paket baru:** tidak ada.

**Belum dijalankan/diuji.**

### T2 — Revisi pemilik (V1–V3)
- `/` dialihkan ke `/dashboard`; tamu berakhir di halaman login. View `welcome` tidak dipakai lagi; `tests/Feature/ExampleTest.php` diubah.
- Dashboard placeholder menampilkan "Anda berhasil login sebagai Admin" (role `developer`) atau "… sebagai Agent".
- `UserSeeder` hanya membuat `administrator@katalis.app` (developer) dan `agent@katalis.app` (agent), password keduanya `password`.
- Berkas diubah: `routes/web.php`, `app/Http/Controllers/DashboardController.php`, `database/seeders/UserSeeder.php`, `tests/Feature/ExampleTest.php`, `tests/Feature/Auth/PermissionTest.php`. Dibuat: `tests/Feature/Auth/DashboardTest.php`.
- Perintah uji: `php artisan migrate:fresh --seed`, `php artisan test --filter=Auth`, `php artisan test tests/Feature/ExampleTest.php`, `vendor/bin/pint --test`.
- **Belum dijalankan/diuji.**

### T2 — Revisi pemilik (V4–V5)
- Halaman login (`layouts/guest`, `auth/login`) dipercantik; header card dan `<title>` dinamis dari `APP_NAME`.
- `DashboardController` kini mengembalikan view `dashboard` berisi teks per role dan tombol Logout.
- Tes ditambah di `tests/Feature/Auth/DashboardTest.php` (tombol logout, alur logout kedua akun seed, header dari `APP_NAME`).
- Perintah uji: `php artisan test --filter=Auth`, `vendor/bin/pint --test`. Pastikan `APP_NAME` di `.env` Anda berisi nama yang diinginkan.
- **Belum dijalankan/diuji.**

### T2 — Revisi pemilik (V6) dan aturan 3.10
- Logo `public/img/logo.png` dipasang di `layouts/guest.blade.php` dan navbar `dashboard.blade.php`; tes logo ditambah di `DashboardTest`.
- Aturan 3.10 di `ATURAN-EKSEKUSI.md`: revisi SDD langsung di berkas SDD. SDD yang diubah: `T2/09-autentikasi-dan-izin.md` (09.1, 09.2, 09.4, 09.6), `T2/SDD.md`, `T3/04-ai-provider-layer.md` (04.9), `T0/SDD.md`. `REVISI.md` kini hanya memuat R4–R5.
- **Belum dijalankan/diuji.**

## T3 — Lapisan Provider AI

**Cacat terkait:** D19 belum diputuskan pemilik → `save()` tidak dibuat (lihat G19).

**Berkas dibuat/diubah**
- Diubah: `app/Enums/AiProvider.php` (`label`, `defaultBaseUrl`, `defaultModel`), `app/Enums/AiConnectionStatus.php` (`defaultMessage`), `app/Models/AiModel.php` (`default()`, `markAsDefault()`), `app/Models/AiSetting.php` (`current()`), `app/Providers/AppServiceProvider.php` (binding), `routes/web.php`, `tests/Pest.php` (helper `createDefaultAiModel`).
- Dibuat: `app/DataTransferObjects/{AiSettingsData,AiChatResponse,AiConnectionTestResult}.php`; `app/Exceptions/{AiNotConfiguredException,GenerateReplyException,AiResponseException,EmbeddingException}.php`; `app/Services/AI/{AiProviderAdapterInterface,AiClientInterface,EmbeddingClientInterface,AiProviderFactory,AiConfigurationService,AiClientService,OpenAiEmbeddingClient}.php`; `app/Services/AI/Adapters/{AbstractAiProviderAdapter,OpenAiCompatibleAdapter,OpenAiAdapter,OpenRouterAdapter,OllamaAdapter,AnthropicAdapter,GeminiAdapter}.php`; `app/Services/Reports/AiCostEstimator.php`; `app/Http/Controllers/AiSettingsController.php`; `app/Http/Requests/{AiModelRequest,TestAiConnectionRequest}.php`; `resources/views/settings/ai-config.blade.php`.
- Tes: `tests/Feature/Ai/{AiConfigurationServiceTest,AiClientServiceTest,AiSettingsControllerTest,GenerateReplyExceptionTest,AiCostEstimatorTest,OpenAiEmbeddingClientTest}.php`.
- Dokumen: `KEPUTUSAN.md` (G19–G24), `JOURNEY.md`.

**Tes dan kriteria 04.10** (semua `Http::fake` + `Http::preventStrayRequests()`)
- #1 Anthropic `system` digabung, tanpa pesan `system` di `messages` (`AiClientServiceTest`).
- #2 Gemini `assistant`→`model`, kunci di header `x-goog-api-key` (`AiClientServiceTest`).
- #3 `max_tokens` 500→2048, 4000→4000 (`AiConfigurationServiceTest`, `AiClientServiceTest`).
- #4 tanpa baris → `disabled()`; key `.env` kosong → `missingApiKey(provider)` menyebut variabelnya (`AiClientServiceTest`).
- #5 JSON berpagar kode ter-decode; JSON rusak → `RuntimeException` (`AiClientServiceTest`).
- #6 (direvisi V7) key hanya dari `.env`: tidak ada kolom `api_key`, field `api_key` pada form diabaikan, halaman hanya menampilkan status tanpa nilai key, test connection tidak mengembalikan key (`AiSettingsControllerTest`, `EncryptedCastsTest`). Pemeriksaan "tidak muncul di log" tidak diuji otomatis (log hanya memuat provider/model/usage/pesan galat).
- #7 hapus default saat ada konfigurasi lain ditolak (`AiSettingsControllerTest`).
- #8 probe per provider (`/models`, `/auth/key`, `/v1/models`); 401→`invalid_api_key`, 404→`invalid_base_url`, koneksi timeout/unreachable (`AiSettingsControllerTest`).
- #9 embedding hanya untuk `openai`/`openrouter` (`OpenAiEmbeddingClientTest`).
- Tambahan: pemetaan provider→adapter, retry hanya 429/5xx, klasifikasi galat Generate Reply (urutan pemeriksaan) dan pesan Indonesia, estimasi biaya (urutan kunci `-mini`), sumber konfigurasi `AiModel::default() ?? AiSetting::current()`, izin `manage models` (agent 403).

**Perintah untuk pemilik (tidak dijalankan agen)**
- `php artisan route:list --path=settings/ai-config`
- `php artisan test --filter=Ai` (atau `php artisan test tests/Feature/Ai`)
- `vendor/bin/pint --test` (bila ada temuan: `vendor/bin/pint`)

**Paket baru:** tidak ada.

**Butir ambigu/asumsi:** `KEPUTUSAN.md` G19–G24. Hal yang paling mungkin perlu penyesuaian saat tes pertama dijalankan: urutan/tipe header pada `assertSent` (`$request->header(...)` mengembalikan array), dan pembulatan float di `AiCostEstimatorTest`.

**Usulan pesan komit:** `feat: add T3 AI provider layer (adapters, config service, AI settings page)`

**Belum dijalankan/diuji.**

### T3 — Revisi pemilik (V7): API key AI hanya di `.env`

- **Perubahan:** key tidak dinamis dan tidak disimpan di DB. Satu variabel per provider di `.env` → `config/ai.php` (`providers.*.api_key`); halaman AI Configuration tanpa input key (hanya status Terisi/Belum diisi); test connection memakai key `.env`. Asumsi: hanya key yang pindah, parameter lain tetap di `ai_models` (`KEPUTUSAN.md` V7, G25).
- **Berkas dibuat:** `database/migrations/2026_12_01_000001_drop_api_key_from_ai_tables.php` (menghapus kolom `api_key` dari `ai_models` dan `ai_settings`).
- **Berkas diubah:** `config/ai.php`, `.env.example`, `app/Enums/AiProvider.php` (`apiKey()`, `apiKeyEnvVariable()`), `app/Models/{AiModel,AiSetting}.php`, `app/Services/AI/{AiConfigurationService,AiClientService}.php`, `app/Exceptions/{AiNotConfiguredException,GenerateReplyException}.php`, `app/Http/Controllers/AiSettingsController.php`, `app/Http/Requests/{AiModelRequest,TestAiConnectionRequest}.php`, `resources/views/settings/ai-config.blade.php`.
- **Tes diubah:** `tests/Pest.php` (helper `useAiApiKey`), `tests/Feature/Ai/*` (semua yang memakai key), `tests/Feature/ModelData/{EncryptedCastsTest,SchemaTest}.php` (dua tes cast terenkripsi `api_key` diganti tes "kolom tidak ada").
- **SDD direvisi langsung:** lihat tabel di `KEPUTUSAN.md` (04, T3/SDD, 11, T1/SDD, 09.5, 10.5, 06, 00).
- **Perintah untuk pemilik:** isi key di `.env` (mis. `OPENAI_API_KEY=...`), `php artisan migrate`, `php artisan config:clear`, `php artisan test --filter=Ai`, `php artisan test --filter=ModelData`, `vendor/bin/pint --test`. **Bila DB lokal sudah berisi key di `ai_models.api_key`, salin ke `.env` dulu sebelum `migrate`** (kolom dihapus tanpa menyalin).
- **Belum dijalankan/diuji.**

### T3 — Revisi pemilik (V8): halaman AI Configuration dihapus

- **Perubahan:** seluruh konfigurasi AI hanya di `.env` → `config/ai.php`; tidak ada tabel `ai_models`/`ai_settings`, halaman, atau rute `/settings/ai-config` (`KEPUTUSAN.md` V8, G26). Ini menggantikan revisi V7 di atas (yang masih menyisakan halaman dan tabel).
- **Dihapus:** `AiSettingsController`, `AiModelRequest`, `TestAiConnectionRequest`, `resources/views/settings/ai-config.blade.php`, rute `settings.ai-config.*`, model `AiModel` dan `AiSetting`, `AiConnectionTestResult`, `testConnection`/`probe` di klien dan adapter, migrasi `..._000001_drop_api_key_from_ai_tables`, `tests/Feature/Ai/AiSettingsControllerTest.php`.
- **Diubah:** `config/ai.php` (semua pengaturan AI), `.env.example`, `AiConfigurationService` (hanya membaca config), `AiClientService`, adapter, `AiNotConfiguredException` (`invalidProvider`), `GenerateReplyException` (pesan max tokens ke `.env`), `AppServiceProvider`, `routes/web.php`, migrasi T1 `..._000003` (tanpa `ai_models`/`ai_settings`) dan `..._000005` (`ai_logs.provider`/`model` menggantikan `ai_model_id`), `AiLog`, `tests/Pest.php` (`configureAi`), `tests/Feature/Ai/{AiConfigurationServiceTest,AiClientServiceTest,OpenAiEmbeddingClientTest,GenerateReplyExceptionTest}.php`, `tests/Feature/ModelData/{EncryptedCastsTest,SchemaTest}.php`.
- **SDD direvisi langsung:** lihat tabel di `KEPUTUSAN.md` (04, T3/SDD, 11, 00, 01, 10, 09, T6 08, T7 05, T8 06, T10 08).
- **Perintah untuk pemilik:** isi `.env` (`AI_PROVIDER`, key provider), **`php artisan migrate:fresh --seed`** (migrasi T1 diedit; hanya untuk DB dev/lokal), `php artisan config:clear`, `php artisan test --filter=Ai`, `php artisan test --filter=ModelData`, `php artisan test --filter=Auth`, `vendor/bin/pint --test`.
- **Belum dijalankan/diuji.**

## T4 — direvisi: dari "Integrasi Gmail" menjadi "Kerangka antarmuka" (V9)

**Hanya SDD yang direvisi; belum ada kode T4.** Gmail tidak dihubungkan; percakapan langsung dari API GHL.
- **Baru:** `docs/0.1/T4-kerangka-antarmuka/SDD.md` dan `02-kerangka-antarmuka.md` (layout, navbar, sidebar per izin, kontrak responsif 320–1280 px, halaman Dashboard/Pengguna/Profil, aksesibilitas, kriteria 02.9).
- **Dihapus:** `docs/0.1/T4-gmail/` (SDD dan `02-gmail-integration.md`).
- **Diubah:** T6 (layout dipindah ke T4, Inbox Gmail dihapus), 11, 00, 01, 10, 09, 04, 03, 05, 07, 08 (T10), `cara-menjalankan-sdd-0.1.md`. Rincian di `KEPUTUSAN.md` (V9, G27–G29).
- **Keputusan terbuka:** G28 (metrik incoming/outgoing dan waktu respons tanpa sumber data). **Sisa kode Gmail belum dibersihkan:** G29.
- **Belum ada kode untuk diuji.**

## Pembersihan sisa kode Gmail (V9, G29)

Atas perintah pemilik, sisa kode Gmail dihapus. **Belum dijalankan/diuji.**
- **Dihapus:** `config/gmail.php`, `app/Models/GmailAccount.php`, `app/Models/GmailSetting.php`, migrasi `database/migrations/2026_08_01_000001_create_gmail_tables.php`, blok Gmail/Google di `.env.example`.
- **Diubah:** migrasi `..._000004_create_conversations_and_messages_tables.php` (tanpa `gmail_account_id`, `gmail_thread_id`, unik `(gmail_account_id, gmail_thread_id)`, `messages.gmail_message_id`), `app/Models/Conversation.php` (fillable, relasi `gmailAccount`, impor `BelongsTo`), `app/Models/Message.php` (fillable), `tests/Feature/ModelData/SchemaTest.php` (tabel, kolom, indeks unik, tes nullable), `tests/Feature/ModelData/EncryptedCastsTest.php` (dua tes enkripsi Gmail diganti tes "tidak ada tabel/kolom Gmail").
- **Sengaja dipertahankan:** izin `manage gmail` di `RolePermissionSeeder` dan probe `/probe/gmail-config` di `PermissionTest` (jumlah 20 izin tetap; tidak dipakai rute mana pun).
- **Perintah untuk pemilik:** karena migrasi T1 diedit langsung, jalankan `php artisan migrate:fresh --seed` (hanya dev/lokal), lalu `php artisan config:clear`, `php artisan test --filter=ModelData`, `php artisan test --filter=Auth`, `vendor/bin/pint --test`.

## T4 — Kerangka antarmuka (layout, sidebar, navbar, responsif)

**Berkas dibuat/diubah**
- Dibuat: `resources/views/layouts/app.blade.php`; `resources/views/partials/{navbar,sidebar}.blade.php`; `resources/views/users/{index,form}.blade.php`; `resources/views/profile/index.blade.php`; `resources/views/errors/{layout,403,404,419,500}.blade.php`; `public/js/{app-shell,confirm-forms}.js`.
- Diubah: `public/css/app.css` (kelas pengganti Sneat + media query `1199.98px`/`767.98px` + `prefers-reduced-motion`), `resources/views/dashboard.blade.php` (memakai `layouts.app`; Logout kini di menu pengguna navbar), `app/Http/Controllers/UserController.php` (`create`/`edit` → `users.form`), `app/Http/Controllers/ProfilController.php` (`index`), `routes/web.php` (`GET /profil`).
- Tes: `tests/Feature/Layout/{AppLayoutTest,AppPagesTest}.php`.
- Dokumen: `KEPUTUSAN.md` (G30–G32), `JOURNEY.md`.

**Tes dan kriteria 02.9**
- #1 struktur layout + viewport + toggle beraria + overlay + skip link (`AppLayoutTest`).
- #2 menu per izin, grup kosong tidak dirender, item muncul saat rutenya ada, item tersembunyi bukan pengganti 403 (`AppLayoutTest`).
- #3 navbar: nama, label `Admin`/`Agent`, Profil, Logout untuk kedua role (`AppLayoutTest`, `DashboardTest`).
- #4 CSS memuat semua kelas dan media query; skrip memuat Esc/overlay/1200 px (`AppLayoutTest`).
- #6 tidak ada `sneat` di `resources`/`public` (`AppLayoutTest`).
- #7 halaman Pengguna, form, Profil, dan halaman galat (`AppPagesTest`).
- **#5 responsif (320/375/1024/1280 px) hanya bisa diperiksa manual di peramban**; Pest tidak menguji JS/CSS visual.

**Yang perlu Anda cek manual di peramban** (login sebagai `administrator@katalis.app`, lalu `agent@katalis.app`)
1. 1280 px: sidebar tetap; klik toggle melipat jadi ikon, muat ulang halaman tetap terlipat tanpa berkedip; hover memperluas sementara; tooltip muncul saat terlipat.
2. 1024 px dan 375 px: sidebar tersembunyi; toggle membuka panel geser; menutup lewat klik latar, Esc, dan klik menu; scroll halaman terkunci saat terbuka.
3. 320 px: tidak ada scroll horizontal halaman; tabel Pengguna menggulir di dalam kartunya; navbar tidak membungkus.
4. Menu pengguna (avatar) membuka dropdown: Profil dan Logout.

**Perintah untuk pemilik (tidak dijalankan agen)**
- `php artisan test --filter=Layout`
- `php artisan test --filter=Auth` (DashboardTest, PermissionTest, UserManagementTest, ProfileTest)
- `vendor/bin/pint --test`

**Paket baru:** tidak ada (Bootstrap, Boxicons, Chart.js, SweetAlert2 dari CDN).

**Butir ambigu/asumsi:** `KEPUTUSAN.md` G30–G32. Pustaka CDN butuh internet saat membuka halaman.

**Usulan pesan komit:** `feat: add T4 app shell (layout, sidebar, navbar, responsive CSS, users and profile pages)`

**Belum dijalankan/diuji.**

### T4 — Revisi pemilik (V10): logo baru dan menu Conversations

- **Logo:** `public/img/logo-profil.jpg` (ikon bulat) dipakai di panel sidebar (`partials/sidebar`), navbar (<1200 px), dan ikon tab; CSS `.app-brand-logo`/`.layout-navbar-logo` dibuat bulat 36/32 px. Logo lebar `logo.png` tetap di login dan halaman galat.
- **Sidebar:** judul grup "Conversations" dihapus. Dashboard, **Conversations**, dan Escalations kini menu teratas tanpa judul grup; "Inbox GHL" diganti "Conversations" (ikon `bx-chat`).
- **Halaman Conversations (bingkai):** `app/Http/Controllers/InboxController.php` (`index`), `resources/views/inbox/index.blade.php`, rute `GET /inbox` (`inbox.index`, `permission:inbox`), dan gaya `.conversations*` di `public/css/app.css`. Tiga panel kosong: (a) `#conversationListPanel` daftar customer, (b) `#threadPanel` percakapan, (c) `#infoPanel` detail profil. ≥1200 px tiga kolom; <1200 px menumpuk. **Isi dan navigasi satu-panel-per-layar dikerjakan di T6.**
- **Tes:** `tests/Feature/Layout/AppLayoutTest.php` (menu bukan judul grup, tanpa judul untuk menu utama, logo bulat di panel, tiga panel, izin `inbox`, menu aktif, CSS tiga kolom), `tests/Feature/Auth/DashboardTest.php` (logo dashboard kini `logo-profil.jpg`).
- **SDD direvisi:** `KEPUTUSAN.md` V10, G33.
- **Perintah uji:** `php artisan test --filter=Layout`, `php artisan test --filter=Auth`, `vendor/bin/pint --test`. Cek manual: ikon bulat tampak jelas di sidebar (terbuka dan terlipat), menu Conversations membuka tiga panel, di 375 px panel menumpuk.
- **Belum dijalankan/diuji.**

### T4 — Revisi pemilik (V11): menu Eskalasi, jam lokal, mode gelap/terang, agent langsung ke Conversations

**Berkas dibuat/diubah**
- Dibuat: `app/Http/Controllers/{EscalationCaseController,EscalationTypeController}.php`; `resources/views/escalations/{index,types}.blade.php`; `public/js/{app-clock,app-theme}.js`; `tests/Feature/Layout/HomeRedirectTest.php`.
- Diubah: `resources/views/partials/{sidebar,navbar}.blade.php` (menu induk Eskalasi dengan submenu, Dashboard hanya Admin, jam + tombol tema), `resources/views/layouts/app.blade.php` (skrip tema sebelum render pertama, skrip jam/tema), `public/css/app.css` (variabel tema gelap, gaya jam, submenu), `public/js/app-shell.js` (`aria-expanded` submenu), `public/js/confirm-forms.js` (SweetAlert2 ikut tema), `app/Models/User.php` (`homeRoute()`), `app/Http/Controllers/{DashboardController,Auth/LoginController}.php`, `bootstrap/app.php` (`redirectUsersTo`), `routes/web.php` (`/escalations`, `/escalations/types`).
- Tes: `tests/Feature/Layout/AppLayoutTest.php` (ditulis ulang), `tests/Feature/Layout/HomeRedirectTest.php`, `tests/Feature/Auth/DashboardTest.php` (disesuaikan: agent tidak lagi melihat dashboard).
- Dokumen: `KEPUTUSAN.md` (V11, G34–G36), `JOURNEY.md`.

**Perilaku**
- Sidebar: Dashboard (hanya Admin), Conversations, **Eskalasi** (induk dapat dilipat → Kasus Eskalasi; Template Eskalasi hanya Admin). "Escalations" dan "Escalation Types" lama dihapus.
- Navbar: jam lokal perangkat (HH:mm:ss + tanggal, tooltip zona waktu), tombol mode gelap/terang (disimpan di `localStorage.theme`, mengikuti preferensi perangkat bila belum dipilih).
- Login: agent → `/inbox`; Admin → `/dashboard`. `/dashboard` untuk agent dialihkan ke `/inbox`.

**Cek manual di peramban**
1. Jam berjalan tiap detik sesuai jam perangkat; pindah zona waktu perangkat → jam ikut; tab disembunyikan → berhenti.
2. Klik ikon bulan/matahari: seluruh halaman (sidebar, navbar, kartu, tabel, tiga panel Conversations) berganti tema; muat ulang tidak berkedip; hapus `localStorage.theme` → mengikuti tema sistem.
3. Admin: menu Eskalasi terbuka/tertutup, dua anak tampil. Agent: hanya "Kasus Eskalasi"; `/escalations/types` → 403.
4. Agent login → langsung Conversations, tanpa menu Dashboard; `/dashboard` → Conversations.
5. Responsif: jam+tanggal ≥992 px, jam saja <768 px; navbar tidak membungkus pada 320 px.

**Perintah untuk pemilik**
- `php artisan test --filter=Layout`
- `php artisan test --filter=Auth`
- `vendor/bin/pint --test`

**Belum dijalankan/diuji.**

### T4 — Sinkronisasi SDD dengan kode (pemeriksaan akhir)

`T4-kerangka-antarmuka/02-kerangka-antarmuka.md` disamakan dengan kode yang ditulis: tabel kelas CSS (2.2) kini memuat `app-brand-logo`, `layout-overlay`, `layout-menu-open`, `layout-navbar-*`, `content-wrapper`, `skip-link`, dan `conversations*`; daftar skrip (2.2) memuat `app-shell.js`, `app-clock.js`, `app-theme.js`, `confirm-forms.js` (batas "≤ 80 baris" dihapus); struktur layout (2.3) memuat `lang`, `data-bs-theme`, tautan lompat, `main#main-content`, dan skrip tema di `<head>` sebelum CSS; tabel responsif (2.6) memuat jam dan tombol tema; catatan `Paginator::useBootstrapFive()` ditunda ke tugas pertama yang memakai paginasi. Penomoran 2.4 dirapikan. Tidak ada perubahan kode.

## T5 — Integrasi GoHighLevel

**Disinkronkan dengan `.env.example`** (V12, D12 diperbaiki): `config/ghl.php` membaca sembilan variabel `GHL_*` yang ada di `.env.example` dan default-nya sama (`GHL_CONVERSATIONS_API_VERSION` default `2021-04-15`). Agen tidak membuka `.env` Anda. `GHL_RETRY_DELAY_MS` dan `GHL_VERIFY_SSL` opsional (tidak ada di `.env.example`).

**Berkas dibuat/diubah**
- Diubah: `config/ghl.php`, `app/Models/Message.php` (fillable properti memori), `app/Providers/AppServiceProvider.php` (`GhlParserService` scoped), `tests/Pest.php` (`configureGhl`, `ghlQuery`).
- Dibuat: `app/Services/Ghl/{GoHighLevelApiService,GhlParserService,GhlThreadLoader,GhlConversationAnchorService,GhlPaymentService,GhlSendService}.php`; `app/DataTransferObjects/{ParsedGhlConversationData,ParsedGhlMessageData,ParsedGhlContactData,GhlConversationListItem}.php`; `app/Support/ReplySubjectFormatter.php`.
- Tes: `tests/Feature/Ghl/{GhlConfigTest,GoHighLevelApiServiceTest,GhlParserServiceTest,GhlThreadLoaderTest,GhlConversationAnchorServiceTest,GhlPaymentServiceTest,GhlSendServiceTest}.php`.
- Dokumen: `KEPUTUSAN.md` (V12, G37–G41), `JOURNEY.md`.

**Tes dan kriteria 03.9** (semua `Http::fake` + `Http::preventStrayRequests()`; tidak ada panggilan nyata ke GHL)
- #2 anchor sekali per `ghl_conversation_id`, status kerja tak ditimpa (`GhlConversationAnchorServiceTest`).
- #3 thread >100 pesan via `lastMessageId`, >50 halaman terpotong + peringatan (`GhlThreadLoaderTest`).
- #4 beberapa `messageIds` → satu pesan per id, satu pool (`GhlParserServiceTest`).
- #5 arah tak dikenal → `null` (`GhlParserServiceTest`).
- #6 `pending` tersembunyi; `failed` tanpa panggilan receipt; `succeeded` → `REC67342` (`GhlPaymentServiceTest`).
- #7 tanpa `receiptId`/preview gagal → `receipt_*` null, pembayaran tetap tampil; #8 `chargeSnapshot.receipt_number`/`receipt_url` tak pernah dipakai (`GhlPaymentServiceTest`).
- #9 email dengan `lastMessageType=TYPE_ACTIVITY` tetap `Email`; #10 kanal tak dikenal tanpa provider id → pesan Indonesia, bukan HTTP 400 (`GhlSendServiceTest`).
- #11 tidak ada rahasia di log: hanya fingerprint, payload kirim diredaksi (`GoHighLevelApiServiceTest`).
- #1 (`/inbox` dari `conversations/search` tanpa baris baru) adalah bagian T6.
- Tambahan: header/versi per keluarga, retry (500 ya; 4xx dan koneksi tidak; 429 menunggu `Retry-After` 1–10 s), pool melewati respons gagal, host receipt internal tanpa `Authorization`, sinkron `.env.example` (`GhlConfigTest`).

**Perintah untuk pemilik (tidak dijalankan agen)**
- `php artisan config:clear` (setelah mengubah `.env`)
- `php artisan test --filter=Ghl`
- `vendor/bin/pint --test`
- Uji nyata (opsional, di lokal): `php artisan tinker --execute 'dump(app(App\Services\Ghl\GoHighLevelApiService::class)->getConversations(["limit" => 1]));'` untuk memastikan key/location/versi di `.env` diterima GHL (tidak menampilkan key).

**Paket baru:** tidak ada.

**Butir ambigu/asumsi:** `KEPUTUSAN.md` G37–G41.

**Usulan pesan komit:** `feat: add T5 GoHighLevel integration (API client, parser, thread loader, anchors, payments, send)`

**Belum dijalankan/diuji.**

## T6 — Inbox (tahap 1: Conversations dengan data GHL)

**Cakupan:** lihat `KEPUTUSAN.md` V13. Tahap 2 (composer, toolbar AI, eskalasi, tab AI Case, `table-filter`) menunggu T7/T9.

**Berkas dibuat/diubah**
- Dibuat: `app/Http/Controllers/InboxImageProxyController.php`; `app/Http/Controllers/Concerns/AuthorizesConversationAccess.php`; `app/Http/Middleware/PreventJsonResponseCaching.php`; `app/Http/Requests/UpdateConversationStatusRequest.php`; `app/Services/Inbox/{EmailBodyRenderer,GhlInboxListService,InboxConversationService}.php`; `app/Services/AiCenter/Support/ConversationThreadFormatter.php`; `app/Support/{EmailImageProxy,PublicHostResolver}.php`; `resources/views/inbox/components/{conversation-item,message-bubble,thread,info-panel,composer}.blade.php`; `public/js/{inbox-navigation,inbox-polling}.js`.
- Diubah: `app/Http/Controllers/InboxController.php` (menggantikan bingkai T4), `routes/web.php` (grup `inbox.*`), `resources/views/inbox/index.blade.php`, `public/css/app.css` (daftar, bubble, profil, satu-panel-per-layar), `app/Providers/AppServiceProvider.php` (`Paginator::useBootstrapFive()`), `tests/TestCase.php` (tanpa jaringan nyata).
- Tes: `tests/Feature/Inbox/{InboxPageTest,ImageProxyTest,EmailBodyRendererTest,ConversationThreadFormatterTest}.php`.
- Dokumen: `KEPUTUSAN.md` (V13, G42–G46), `JOURNEY.md`, SDD T6 dan 11 (pembagian tahap).

**Tes dan kriteria 08.12**
- #1 membuka percakapan = JSON `thread_html` + `ai_panel_html` tanpa memanggil `conversations/search` (`InboxPageTest`).
- #2 polling 7 s/5 s, hanya saat tab terlihat, single-flight, tidak pernah reload: **ada di JS** (`inbox-polling.js`), hanya dapat dicek manual di peramban.
- #4 body email berisi `<script>`, `<iframe>`, `onerror=`, `javascript:` tidak mengeksekusi apa pun (`InboxPageTest`, `EmailBodyRendererTest`).
- #5 image proxy menolak `169.254.169.254` dan IP/host privat, tanda tangan salah → PNG 1×1 (`ImageProxyTest`).
- #6 Bearer GHL hanya ke host `ghl.base_url` (`ImageProxyTest`).
- Tambahan: daftar GHL tanpa baris lokal baru, filter, kursor, badge unread (cache 30 s), anchor lazy dan status kerja tidak tertimpa, `Cache-Control`/`Vary`, izin `inbox` (403/redirect), riwayat pembayaran dengan `REC67342` tanpa tautan receipt, `ConversationThreadFormatter`.

**Cek manual di peramban** (login `agent@katalis.app`, `.env` berisi key GHL)
1. `/inbox` menampilkan percakapan akun GHL Anda di kolom kiri; mencari nama dan filter "Belum dibaca" bekerja.
2. Klik customer: thread muncul tanpa reload halaman (URL berubah), kolom kanan memuat kontak, pembayaran (`REC…`), tab AI Case kosong.
3. Biarkan tab terbuka: pesan baru di GHL muncul dalam ±5 detik, daftar ter-update ±7 detik; pindah tab → polling berhenti.
4. Bintang, tandai belum dibaca, ubah status berfungsi dan bertahan setelah muat ulang.
5. Email HTML tampil di iframe (gambar lewat proxy); riwayat kutipan dilipat "Tampilkan riwayat sebelumnya".
6. 375 px: satu panel per layar, tombol kembali dan tombol profil di header thread.

**Perintah untuk pemilik (tidak dijalankan agen)**
- `php artisan test --filter=Inbox`
- `php artisan test` (karena `TestCase`, T4, T5 ikut berubah/terpengaruh)
- `vendor/bin/pint --test`

**Butir ambigu/asumsi:** `KEPUTUSAN.md` G42–G46.

**Usulan pesan komit:** `feat: add T6 conversations inbox (GHL list, thread, profile, polling, safe email rendering, image proxy)`

**Belum dijalankan/diuji.**

### T6 — Revisi pemilik (V14): kolom kiri Conversations

**Perubahan:** rail ikon di paling kiri (ikon pencarian pertama; kolom pencarian pindah ke sana), 4 tab (Unread, All, Recent, Starred) di atas daftar, baris **Select all** dengan aksi massal di bawah tab, dan badge kanal/email dihapus dari baris percakapan. Keputusan: `KEPUTUSAN.md` V14, G47–G48.

**Berkas dibuat/diubah**
- Dibuat: `app/Http/Requests/BulkConversationActionRequest.php`, `public/js/inbox-selection.js`.
- Diubah: `resources/views/inbox/index.blade.php`, `resources/views/inbox/components/conversation-item.blade.php` (baris = `.conversation-row` berisi checkbox + tautan; tanpa badge kanal), `app/Http/Controllers/InboxController.php` (`tabLabels`, `bulk`), `app/Services/Inbox/GhlInboxListService.php` (tab Recent = live 24 jam), `app/Services/Inbox/InboxConversationService.php` (`anchorsFor`), `routes/web.php` (`inbox.bulk`), `public/js/{inbox-navigation,inbox-polling}.js`, `public/css/app.css` (grid 4 kolom, rail, tab, baris), `tests/Feature/Inbox/InboxPageTest.php`, `tests/Feature/Layout/AppLayoutTest.php`.
- SDD: `T6/08` (8.3) dan `T4/02` (02.2, 02.7).

**Tes baru:** rail dan ikon pencarian (posisi, aria, terbuka saat ada `q`), dropdown filter hilang, 4 tab berurutan dengan tab aktif dan `q` terbawa, badge unread di tab Unread, Select all di bawah tab dan checkbox per baris, tanpa badge kanal, Recent (24 jam, batas tepat 24 jam, tanpa tanggal, pesan kosong) dan All tidak membatasi umur, aksi massal (read/unread/star/unstar, anchor lazy, flag lain tak berubah, id gagal dihitung, validasi 1–50 unik, izin `inbox`).

**Cek manual di peramban**
1. Kolom sempit berisi ikon pencarian di kiri daftar; klik membuka kolom cari, klik lagi menutup; mencari menjaga tab yang dipilih.
2. Empat tab berurutan Unread, All, Recent, Starred; tab aktif tersorot; Recent hanya memuat percakapan 24 jam terakhir.
3. Select all memilih semua baris (setengah-terpilih bila sebagian); muncul jumlah terpilih dan 4 ikon aksi; setelah aksi halaman dimuat ulang dan status berubah.
4. Baris percakapan tidak menampilkan badge Email/WhatsApp; klik baris tetap membuka thread, klik checkbox tidak membuka thread.
5. 375 px: baris ikon di atas daftar; klik percakapan beralih ke thread.

**Perintah untuk pemilik:** `php artisan test --filter=Inbox`, `php artisan test --filter=Layout`, `vendor/bin/pint --test`.

**Belum dijalankan/diuji.**

### T6 — Revisi pemilik (V15): pencarian di rail, tab ikon, waktu dan badge baris

**Perubahan**
1. **Pencarian** dikeluarkan dari kolom conversations dan dipindah ke **flyout milik ikon search di rail** (mengambang di sebelah kanan rail; tutup dengan klik luar/Esc; "Hapus pencarian" bila aktif).
2. **Tab berupa ikon** (Unread, All, Recent, Starred) dengan badge di ikon berformat **K** (`1216` → `1.2K`, angka penuh di tooltip). Saat ini hanya Unread yang berbadge.
3. **Baris percakapan:** badge jumlah belum dibaca **di samping waktu**, waktu **`12:49 AM`** (hari ini) / `Aug 14` / `Aug 14, 2025`, bukan "49 minutes"; ditulis ulang di zona waktu lokal pengguna oleh browser.
Keputusan: `KEPUTUSAN.md` V15, G49–G51.

**Berkas dibuat/diubah**
- Dibuat: `app/Support/{CompactNumber,ConversationTime}.php`, `public/js/inbox-time.js`, `tests/Feature/Inbox/CompactNumberTest.php`.
- Diubah: `resources/views/inbox/index.blade.php` (rail dengan flyout, tab ikon), `resources/views/inbox/components/conversation-item.blade.php` (waktu + badge di sisi kanan), `app/Http/Controllers/InboxController.php` (`tabs()` dengan ikon, `badges`), `app/DataTransferObjects/GhlConversationListItem.php` (`last_activity_label`), `public/js/{inbox-navigation,inbox-polling}.js`, `public/css/app.css`, `tests/Feature/Inbox/InboxPageTest.php`.
- SDD: `T6/08` (8.3), `T4/02` (02.2, 02.7).

**Tes baru/diubah:** pencarian ada di rail dan tidak di kolom daftar; ikon aktif + isian + "Hapus pencarian"; empat tab ikon berurutan dan tidak lagi bertulis; badge di ikon Unread; format K (999, 1K, 1.2K, 1.9K, 12.5K, 1M) dan tooltip angka penuh; tanpa badge bila 0; waktu baris `12:49 AM`/`3:05 PM`/`Aug 14`/`Dec 31, 2025`, tanpa durasi relatif, mengikuti zona waktu aplikasi; badge tepat di samping waktu; titik untuk belum dibaca tanpa jumlah; konten JS (`inbox-time.js`, Esc/klik luar).

**Cek manual di peramban**
1. Ikon search di rail: klik → kotak cari mengambang di atas daftar (bukan di dalam kolom daftar); Esc/klik di luar menutup; setelah mencari, ikon tersorot.
2. Empat ikon tab di atas daftar; badge kecil di ikon envelope (Unread) dengan format `1.2K` bila ribuan.
3. Waktu tiap baris `12:49 AM` dalam jam lokal Anda; hari lain `Aug 14`; badge biru tepat di kanan waktu.
4. Polling (tunggu ±7 detik) tidak membuat baris berkedip atau waktu kembali ke teks server.

**Perintah untuk pemilik:** `php artisan test --filter=Inbox`, `php artisan test --filter=Layout`, `vendor/bin/pint --test`.

**Belum dijalankan/diuji.**

### T6 — Revisi pemilik (V16): rail sebagai sidebar yang dapat dibuka, keterangan tab

**Perubahan**
1. **Rail = sidebar buka/tutup.** Strip ikon (56 px) + panel pencarian yang membuka ke samping: kolom rail melebar jadi 300 px, kolom lain menyempit; bukan lagi kotak mengambang. **Tombol panah bulat tepat di tengah (vertikal) tepi kanan rail**, menghadap kanan saat tertutup dan kiri saat terbuka; ikon search juga membuka/menutup. Pilihan diingat; terbuka otomatis saat ada pencarian. Di layar kecil: baris ikon, panel di bawahnya, panah di tengah tepi bawah.
2. **Tab ikon diberi teks keterangan di bawahnya** (Unread, All, Recent, Starred); badge jumlah (format K) tetap di ikon.
Keputusan: `KEPUTUSAN.md` V16, G52–G53.

**Berkas diubah:** `resources/views/inbox/index.blade.php` (rail: ikon, panel, handle; tab dengan label), `public/js/inbox-navigation.js` (logika rail menggantikan flyout), `public/css/app.css` (grid `--inbox-rail-width`, panel, handle, tab berlabel, aturan layar kecil), `tests/Feature/Inbox/InboxPageTest.php`, `tests/Feature/Layout/AppLayoutTest.php`, SDD `T6/08` (8.3) dan `T4/02` (02.2, 02.7).

**Tes baru/diubah:** urutan rail (ikon, panel, panah, daftar) dan `data-rail`; panah ada di tengah tepi (CSS) dan arah panah; membuka rail melebarkan kolom, tidak ada flyout; pencarian aktif membuka rail; tab: ikon + teks di bawahnya berurutan; badge di ikon di atas label; skrip rail (`inbox:rail-open`).

**Cek manual di peramban**
1. Klik ikon search: sidebar kecil itu **melebar** ke kanan (daftar menyempit) menampilkan kolom cari; klik lagi menutup.
2. Tombol panah bulat ada **pas di tengah tinggi** tepi kanan rail; klik membuka/menutup, panah berputar.
3. Muat ulang: pilihan terbuka/tutup diingat; mencari membuat panel terbuka.
4. Di bawah tiap ikon tab ada teks Unread / All / Recent / Starred; badge `1.2K` ada di ikon.
5. 375 px: baris ikon di atas daftar, panel terbuka di bawahnya, panah di tengah tepi bawah.

**Perintah untuk pemilik:** `php artisan test --filter=Inbox`, `php artisan test --filter=Layout`, `vendor/bin/pint --test`.

**Belum dijalankan/diuji.**

### T6 — Revisi pemilik (V17): bar pencarian, teks tab tebal

**Perubahan**
1. **Kolom/rail terpisah dihapus seluruhnya** (panel pencarian, tombol panah, status buka/tutup). Pencarian sekarang **bar di paling atas kolom conversations**: ikon kaca pembesar di dalam bar, placeholder "Cari nama, email, atau telepon", **tanpa tombol Cari**. Ketik lalu **Enter** → hasil langsung tampil di daftar (halaman memuat ulang dengan `?q=`; tab aktif terbawa). Ada "×" kecil di dalam bar saat ada kata kunci untuk menghapusnya.
2. **Nama tab (Unread, All, Recent, Starred) di bawah bar kini tebal dan sedikit lebih besar** (0,8 rem, 700).
Keputusan: `KEPUTUSAN.md` V17, G54.

**Berkas diubah:** `resources/views/inbox/index.blade.php` (rail dihapus, bar pencarian di header daftar), `public/css/app.css` (semua aturan rail dihapus, grid kembali 3 kolom, gaya bar pencarian, label tab), `public/js/inbox-navigation.js` (logika rail dihapus), `tests/Feature/Inbox/InboxPageTest.php`, `tests/Feature/Layout/AppLayoutTest.php`, SDD `T6/08` (8.3) dan `T4/02` (02.2, 02.7).

**Tes baru/diubah:** bar ada di atas tab di dalam kolom daftar, berisi ikon, placeholder, satu kolom isian, tanpa tombol; rail/panah/`data-rail` tidak ada lagi (HTML, CSS, JS); Enter/`?q=` menampilkan hasil dan memanggil GHL dengan `query`; kata kunci tetap di bar, filter tersembunyi terbawa, ada "Hapus pencarian"; label tab tebal 0,8 rem; bar berbentuk bulat dengan ikon di dalam; grid 3 kolom.

**Cek manual di peramban**
1. Di bagian atas daftar ada bar pencarian bulat dengan ikon di dalamnya dan teks "Cari nama, email, atau telepon"; tidak ada tombol Cari dan tidak ada kolom terpisah/panah.
2. Ketik nama atau email lalu tekan Enter: daftar menampilkan hasilnya; "×" di dalam bar menghapus pencarian.
3. Tab Unread/All/Recent/Starred di bawah bar: teksnya tebal dan sedikit lebih besar.
4. 375 px: bar pencarian memenuhi lebar daftar.

**Perintah untuk pemilik:** `php artisan test --filter=Inbox`, `php artisan test --filter=Layout`, `vendor/bin/pint --test`.

**Belum dijalankan/diuji.**

### T6 — Revisi pemilik (V18): sidebar ikon dengan search bar di dalamnya

**Perubahan:** koreksi atas V17. Kolom **sidebar ikon di kiri kembali menjadi kolom tersendiri** (tidak digabung ke kolom conversations). Mengeklik ikon search **membuka sidebar** (melebar ke 300 px, bisa ditutup lagi, dengan **tombol panah bulat tepat di tengah tepi kanannya**) dan yang tampil di dalamnya **langsung search bar**: ikon di dalam bar, placeholder "Cari nama, email, atau telepon", **tanpa tombol Cari dan tanpa judul**; Enter mencari dan hasil tampil di kolom conversations. **Sudut bar membulat sedang** (`.5rem`), bukan pil dan bukan siku. Teks tab tebal dan lebih besar tetap. Keputusan: `KEPUTUSAN.md` V18, G55.

**Berkas diubah:** `resources/views/inbox/index.blade.php` (nav sidebar: strip ikon, panel berisi bar, tombol panah; header daftar hanya tab dan Select all), `public/css/app.css` (kembalikan aturan sidebar/grid/handle/mobile, radius bar `.5rem`), `public/js/inbox-navigation.js` (kembalikan logika buka/tutup), `tests/Feature/Inbox/InboxPageTest.php`, `tests/Feature/Layout/AppLayoutTest.php`, SDD `T6/08` (8.3) dan `T4/02` (02.2, 02.7).

**Tes:** urutan sidebar (ikon, panel, panah, daftar) dan `data-rail`; panel hanya berisi bar (ikon di dalam, placeholder, tanpa tombol/judul/submit, satu isian) dan kolom daftar tanpa form cari; panah di tengah tepi (CSS) dan arah panah; membuka sidebar melebarkan kolom (tidak mengambang); radius `.5rem` (bukan 999px/0); pencarian aktif membuka sidebar dan menyorot ikon; skrip buka/tutup; label tab tebal.

**Cek manual di peramban**
1. Kolom sempit berisi ikon search di kiri daftar; klik → kolom itu melebar dan di dalamnya langsung bar pencarian (tanpa tombol), daftar menyempit.
2. Tombol panah bulat pas di tengah tinggi tepi kanan sidebar; klik membuka/menutup, panah berputar.
3. Ketik nama/email lalu Enter: hasil muncul di kolom conversations; "×" menghapus.
4. Sudut bar membulat sedang (bukan pil, bukan siku).
5. 375 px: baris ikon di atas daftar, bar terbuka di bawahnya.

**Perintah untuk pemilik:** `php artisan test --filter=Inbox`, `php artisan test --filter=Layout`, `vendor/bin/pint --test`.

**Belum dijalankan/diuji.**

### T6 — Revisi pemilik (V19): panel pencarian meniru GHL

**Catatan penting:** screenshot referensi di spesifikasi **tidak terlihat oleh agen**; hasil ini mengikuti deskripsi tertulis. Elemen sidebar GHL yang disebut (New Conversation, Import, My Inbox, Views) **tidak ada di aplikasi ini dan tidak ditambahkan** (lihat `KEPUTUSAN.md` G56).

**Perubahan (hanya panel pencarian)**
- Placeholder menjadi **"Cari nama, email, atau nomor telepon"**.
- **Hasil tampil di bawah input di dalam panel**, bukan di kolom conversations: mencari saat mengetik (jeda 300 ms, min. 2 karakter) atau saat **Enter**, tanpa muat ulang. Tiap hasil: avatar, nama tebal, email · telepon; klik membuka percakapan. **Keadaan kosong** "Tidak ada hasil untuk …", "Mencari…" saat memuat, dan pesan galat.
- Endpoint baru `GET /inbox/search?q=` (`inbox.search`, JSON, dari pencarian percakapan GHL, tanpa membuat baris lokal).
- **Cara kembali** ke sidebar sebelumnya: ikon search, tombol panah, atau **Esc** di dalam panel. Input tetap auto-fokus saat panel dibuka.
- Tidak ada perubahan pada navigasi, daftar, tab, thread, atau profil.

**Berkas:** dibuat `public/js/inbox-search.js`, `tests/Feature/Inbox/InboxSearchTest.php`; diubah `app/Http/Controllers/InboxController.php` (`search`), `routes/web.php`, `resources/views/inbox/index.blade.php` (placeholder, area hasil, `data-search-url`), `public/js/inbox-navigation.js` (klik hasil), `public/css/app.css` (baris hasil, pesan kosong), `tests/Feature/Inbox/InboxPageTest.php` (placeholder), SDD `T6/08` (8.3).

**Tes baru:** hasil berdasarkan nama/email/telepon dan tautannya, `query`+`limit` ke GHL, tidak membuat baris lokal, kurang dari 2 karakter tanpa request, trim dan batas 100 karakter, nama cadangan (email, telepon, "Tanpa nama"), hasil kosong, 502 dan 503, rute `/inbox/search` bukan id percakapan, tidak di-cache, izin `inbox`, struktur panel (placeholder, input di atas, area hasil di bawah, tanpa judul/tombol), skrip (debounce, AbortController, Enter tanpa muat ulang, Esc, tanpa `innerHTML`), klik hasil membuka percakapan, `?q=` di URL tetap menyaring daftar.

**Cek manual di peramban (bandingkan dengan screenshot GHL)**
1. Klik ikon search: panel terbuka, input langsung fokus; ikon dalam kotak biru muda, ada pembatas vertikal, panel putih bersih.
2. Ketik nama/email/nomor telepon: hasil muncul di bawah input; Enter mencari langsung; tidak ada yang cocok → pesan kosong.
3. Klik hasil → thread terbuka di kolom tengah; Esc/ikon/panah → kembali.
4. Lebar panel, jarak, tinggi input, dan warna sesuai screenshot? Beri tahu selisihnya.

**Perintah untuk pemilik:** `php artisan test --filter=Inbox`, `vendor/bin/pint --test`.

**Belum dijalankan/diuji.**

### T6 — Revisi pemilik (V20): mode pencarian menggantikan kolom daftar

Klik ikon search: tab dan kolom daftar hilang, panel pencarian menyatu dengan strip ikon (376 px), hasil di bawah input; klik ikon/panah/Esc mengembalikan daftar. Selalu mulai tertutup. Berkas: `public/css/app.css`, `public/js/inbox-navigation.js`, `public/js/inbox-search.js`, `resources/views/inbox/index.blade.php`, tes Inbox, SDD T6/08. **Belum dijalankan/diuji.** Perintah: `php artisan test --filter=Inbox`, `php artisan test --filter=Layout`, `vendor/bin/pint --test`.

### T6 — Revisi pemilik (V21): membatalkan V20

Sidebar kiri hanya berubah lebar (ikon saja ↔ ikon + bar pencarian, 300 px); kolom daftar dan tab tetap tampil. **Belum dijalankan/diuji.**

### T6 — Revisi pemilik (V22): mengikuti screenshot GHL

Sidebar kiri terbuka default dengan bar Search; panah di tengah tepi kanan menutupnya jadi ikon saja; Enter memfilter kolom conversations. Dihapus: `public/js/inbox-search.js`, `inbox.search`, area hasil, CSS hasil. **Belum dijalankan/diuji.**

### T4 — Revisi pemilik (V24): menu Eskalasi tanpa dropdown

Sidebar: satu tautan "Eskalasi"; tombol "Template Eskalasi" di halaman Eskalasi (izin `manage ai center`), tautan kembali di halaman template. Berkas: `partials/sidebar.blade.php`, `escalations/index.blade.php`, `escalations/types.blade.php`, `AppLayoutTest`. **Belum dijalankan/diuji.** Jalankan `php artisan test --filter=Layout`.

### T6 — Revisi pemilik (V25): Eskalasi di sidebar kiri Conversations

Ikon (tertutup) dan baris "Eskalasi" (terbuka) di bawah Search, menaut ke `escalations.index`, izin `manage escalations`. Berkas: `inbox/index.blade.php`, `app.css`, `InboxPageTest`. **Belum dijalankan/diuji.** `php artisan test --filter=Inbox`.

### T6 — Revisi pemilik (V26): Daftar Eskalasi

Teks reguler (400). Entri bernama "Daftar Eskalasi" berupa dropdown berisi template eskalasi aktif (model `Escalation`), tiap butir menaut ke `escalations.index?type=key`. Berkas: `InboxController`, `inbox/index.blade.php`, `app.css`, `InboxPageTest`. **Belum dijalankan/diuji.** `php artisan test --filter=Inbox`.

### T6 — Revisi pemilik (V27): menu Inbox dan jarak

Search, **Inbox**, Daftar Eskalasi (ikon saat tertutup, baris saat terbuka); jarak antar baris lebih lega. Berkas: `inbox/index.blade.php`, `app.css`, `InboxPageTest`. **Belum dijalankan/diuji.** `php artisan test --filter=Inbox`.

### T6 — Revisi pemilik (V28): ukuran teks dan jarak menu

Teks lebih kecil, tinggi dan jarak semua baris seragam, aturan CSS ganda digabung. **Belum dijalankan/diuji.** `php artisan test --filter=Inbox`.

### SDD diselaraskan sampai V28

Uraian sidebar kiri di T6 08.3 ditulis ulang utuh; T4 02.2/02.5/02.7, T6 SDD.md, tabel menu, dan T9 07 disesuaikan. Rincian: `KEPUTUSAN.md` ("Penyelarasan SDD sampai V28").

### T6 — Revisi pemilik (V29): tanpa huruf tebal

Tab, nama percakapan, subjek, label profil, badge tab, dan tag `strong` di halaman Conversations tidak lagi 600/700. **Belum dijalankan/diuji.** `php artisan test --filter=Inbox`.

### T6 — Revisi pemilik (V30): judul kolom Inbox dan filter

Judul "Inbox" di atas tab dan tombol filter di kanannya (dropdown: Semua, Menunggu agent, Menunggu customer, Draf AI, Ditutup; `q` terbawa). Berkas: `inbox/index.blade.php`, `app.css`, `InboxPageTest`, SDD T6 08.3. **Belum dijalankan/diuji.** `php artisan test --filter=Inbox`.

### T6 — Penyelarasan SDD sampai V30

SDD T6/T4 disesuaikan dengan kondisi sampai V30 (`T6/SDD.md`, `T6/08` bagian filter daftar, `T4/02` 02.7). Rincian: `KEPUTUSAN.md` ("Penyelarasan SDD sampai V30"). Tidak ada perubahan kode.

### T6 — Revisi pemilik (V31): urutkan daftar percakapan

Tombol urutkan (ikon `bx-sort`) di header kolom Inbox, di kanan tombol filter, dengan 4 pilihan: Latest - All Messages (default), Oldest - All Messages, Latest - Manual Messages, Oldest - Manual Messages. Hanya tab All dan Unread yang diurutkan (tombol nonaktif di tab lain). Pilihan dikirim ke GHL sebagai `sortBy`/`sort`.

**Berkas diubah:** `app/Services/Inbox/GhlInboxListService.php` (`SORTS`, `SORTABLE_FILTERS`, parameter `sort`, kursor Manual), `app/Http/Controllers/InboxController.php` (validasi `sort`), `resources/views/inbox/index.blade.php` (tombol + menu, `sort` terbawa di semua tautan daftar), `resources/views/inbox/components/conversation-item.blade.php` (tautan baris membawa `sort`), `public/css/app.css`, `tests/Feature/Inbox/InboxPageTest.php` (9 tes baru, tiga di antaranya memakai dataset), SDD `T6/08` (8.3), `T6/SDD.md`.

**Asumsi (lihat `KEPUTUSAN.md` V31):** nama parameter GHL `sortBy`/`sort` dan nilai `last_manual_message_date` belum diuji ke GHL; "Manual" = pesan yang ditulis orang; Recent dan filter lokal tidak diurutkan.

**Temuan di tes lama (tidak diubah):** `tests/Feature/Inbox/InboxPageTest.php` tes "the old filter dropdown is gone" memakai `assertDontSee('Filter percakapan')`, padahal tombol filter V30 memiliki `aria-label="Filter percakapan"`; kemungkinan tes itu gagal sejak V30.

**Perintah untuk pemilik:** `php artisan test --filter=Inbox`, `vendor/bin/pint --test`. **Belum dijalankan/diuji.**

**Usulan pesan komit:** `feat: menambahkan fitur urutkan pada daftar percakapan inbox`

### T6 — Revisi pemilik (V32): baris percakapan mengikuti gambar kolom kiri GHL

Baris daftar: avatar dua inisial berwarna lembut, ikon amplop di sudut avatar untuk percakapan email, badge jumlah persegi membulat, cuplikan pesan terpotong "…", bintang (garis/penuh) di kanan baris cuplikan tepat di bawah badge, baris aktif bergaris primer. Acuan: `public/img/kolom-kiri-inbox.png`.

**Berkas diubah:** `app/DataTransferObjects/GhlConversationListItem.php` (`isEmail`, `is_email`), `resources/views/inbox/components/conversation-item.blade.php`, `public/css/app.css`, `tests/Feature/Inbox/InboxPageTest.php` (1 tes lama diperbarui, 7 tes baru, beberapa memakai dataset), SDD `T6/08` (8.3) dan `T6/SDD.md`.

**Asumsi dan yang tidak diikuti dari gambar:** lihat `KEPUTUSAN.md` V32 (bintang belum dapat diklik; nama tidak tebal sesuai V29; toolbar "20 selected/Actions" belum diubah).

**Perintah untuk pemilik:** `php artisan test --filter=Inbox`, `vendor/bin/pint --test`. **Belum dijalankan/diuji**, termasuk tampilan di peramban (pemotongan "…", posisi amplop dan bintang).

**Usulan pesan komit:** `feat: menyesuaikan baris percakapan inbox dengan layout GHL (ikon email, bintang, teks terpotong)`

### T6 — Revisi pemilik (V33): bintang baris berfungsi dan toolbar Actions

1. **Bintang di baris** dapat diklik: toggle lewat `PUT inbox.star` tanpa memuat ulang dan tanpa membuka percakapan.
2. **Toolbar:** "Select all" menjadi "N selected"; di kanannya tombol biru **Actions** (dropdown) berisi Mark as read, Mark as unread, Add star, Remove star, dan Delete conversations (ikon di kiri, teks di kanan). **Delete** memakai dialog konfirmasi, menghapus di GHL lalu anchor lokal, dan memuat ulang halaman tanpa `conversation`.

**Berkas dibuat:** `public/js/inbox-row-star.js`. **Diubah:** `app/Services/Ghl/GoHighLevelApiService.php` (`deleteConversation`), `app/Http/Requests/BulkConversationActionRequest.php` (aksi `delete`), `app/Http/Controllers/InboxController.php` (`deleteConversations`), `resources/views/inbox/index.blade.php` (toolbar, skrip), `resources/views/inbox/components/conversation-item.blade.php` (bintang interaktif), `public/js/inbox-selection.js`, `public/js/inbox-navigation.js` (abaikan klik bintang), `public/css/app.css`, `tests/Feature/Inbox/InboxPageTest.php` (1 tes lama diubah: contoh aksi tidak dikenal `delete` → `archive`; 10 tes baru), SDD `T6/08` dan `T6/SDD.md`.

**Perlu ditinjau (rinci di `KEPUTUSAN.md` V33-a):** penghapusan permanen di GHL sungguhan; cascade menghapus data lokal termasuk kasus eskalasi; semua pengguna ber-izin `inbox` dapat menghapus; endpoint `DELETE /conversations/{id}` dan scope API key belum diuji.

**Perintah untuk pemilik:** `php artisan test --filter=Inbox`, `vendor/bin/pint --test`. Uji manual di peramban: klik bintang, pilih beberapa baris lalu Actions, dan **Delete hanya pada percakapan uji**. **Belum dijalankan/diuji.**

**Usulan pesan komit:** `feat: membuat bintang pada baris percakapan berfungsi dan menambahkan menu Actions pada select all`

### T6 — Revisi pemilik (V34): animasi loading bintang dan nama di Starred

1. **Animasi loading:** ikon bintang menjadi spinner selama permintaan, baik memberi maupun menghapus bintang; gagal → kembali ke keadaan semula. Aksi massal Add/Remove star belum beranimasi.
2. **"Tanpa nama" di Starred:** respons `GET /conversations/{id}` GHL tidak memuat nama kontak, sedangkan daftar lokal memakainya dan mengabaikan nama anchor. Kini nilai kosong diambil dari anchor; anchor tanpa nama diisi sekali dari kontak GHL; anchor baru dari bintang/aksi massal langsung diisi dari kontak.

**Berkas diubah:** `app/Services/Inbox/GhlInboxListService.php` (inject `InboxConversationService`, `withStoredIdentity`), `app/Services/Inbox/InboxConversationService.php` (`resolveAnchor`), `public/js/inbox-row-star.js`, `public/css/app.css`, `tests/Feature/Inbox/InboxPageTest.php` (6 tes baru), SDD `T6/08` dan `T6/SDD.md`.

**Catatan:** analisis sebab dari kode, belum diverifikasi ke GHL sungguhan; bila nama masih kosong setelah ini, kemungkinan kontaknya memang tanpa nama/email/telepon di GHL.

**Perintah untuk pemilik:** `php artisan test --filter=Inbox`, `vendor/bin/pint --test`. Uji manual: buka tab Starred (nama harus muncul, termasuk untuk yang tadinya "Tanpa nama"), klik bintang dan perhatikan spinner. **Belum dijalankan/diuji.**

**Usulan pesan komit:** `feat: menambahkan animasi loading pada bintang dan memperbaiki nama kosong pada daftar starred`

### T6 — Revisi pemilik (V35): skeleton saat berpindah tab

Klik tab (juga butir menu filter dan urutkan) kini tidak memuat ulang halaman: daftar langsung berganti skeleton (7 baris dengan avatar dan dua garis berkilau, min. 250 ms), halaman tujuan diambil lewat `fetch`, lalu hanya daftar, tab, tombol filter/urutkan, form pencarian, dan URL polling yang diganti. URL ikut berubah (`pushState`). Gagal → halaman dimuat biasa.

**Berkas dibuat:** `public/js/inbox-tabs.js`. **Diubah:** `resources/views/inbox/index.blade.php` (skrip), `public/js/inbox-polling.js` (berhenti selama peralihan, buang jawaban basi), `public/css/app.css` (skeleton baris), `tests/Feature/Inbox/InboxPageTest.php` (6 kasus tes baru termasuk dataset), SDD `T6/08` ("Perpindahan tab tanpa reload") dan `T6/SDD.md`.

**Catatan:** tidak ada tes peramban di proyek ini; yang diuji adalah kontrak halaman yang diandalkan skrip dan isi skrip. Perilaku visual (kilau, 250 ms, penanda tab) harus Anda lihat di peramban. Rincian tafsiran di `KEPUTUSAN.md` V35.

**Perintah untuk pemilik:** `php artisan test --filter=Inbox`, `vendor/bin/pint --test`. **Belum dijalankan/diuji.**

**Usulan pesan komit:** `feat: menambahkan skeleton screen saat berpindah tab pada daftar percakapan`

### T6 — Revisi pemilik (V36): Starred tanpa reload dan ikon urutkan tanpa border

1. Di tab Starred, setelah bintang dilepas dan loading selesai, baris langsung hilang (memudar dan menciut) tanpa reload; daftar kosong menampilkan "Belum ada percakapan." Berlaku juga untuk bintang di header thread. Polling tidak memunculkannya kembali.
2. Tombol filter dan urutkan tidak lagi bergaris tepi (termasuk saat urutkan nonaktif di Starred).

**Berkas diubah:** `public/js/inbox-row-star.js`, `public/js/inbox-navigation.js` (event `inbox:star-changed`), `public/js/inbox-polling.js` (`data-list-version`), `public/css/app.css`, `tests/Feature/Inbox/InboxPageTest.php` (3 tes baru), SDD `T6/08` dan `T6/SDD.md`.

**Catatan:** sebab border dianalisis dari CSS Bootstrap, belum dilihat di peramban; bila masih ada garis, kirim tangkapan layar. Penghapusan baris dan animasinya perlu dilihat di peramban.

**Perintah untuk pemilik:** `php artisan test --filter=Inbox`, `vendor/bin/pint --test`. **Belum dijalankan/diuji.**

**Usulan pesan komit:** `feat: menghapus baris dari tab starred saat bintang dilepas dan menghilangkan border tombol urutkan`

### T6 — Tindak lanjut V36 (V37): baris Starred tetap ada dan bintang tetap menyala

Laporan pemilik: baris baru hilang dari Starred setelah reload, dan ikon bintang tetap menyala setelah dilepas. **Tidak direproduksi dan penyebab belum terbukti** (rincian dugaan di `KEPUTUSAN.md` V37). Perbaikan pencegahan: URL aset diberi versi waktu berkas (`?v=`) agar tidak memakai salinan cache lama; hover bintang tidak lagi kuning; kegagalan menyimpan bintang kini terlihat (toast + `console.error`).

**Berkas diubah:** `resources/views/inbox/index.blade.php`, `resources/views/layouts/app.blade.php` (versi pada URL aset), `public/js/inbox-row-star.js`, `public/css/app.css`, `tests/Feature/Inbox/InboxPageTest.php` (2 tes baru), `KEPUTUSAN.md`.

**Perintah untuk pemilik:** `php artisan test --filter=Inbox`, `vendor/bin/pint --test`; muat ulang halaman Inbox (kini otomatis mengambil JS/CSS terbaru). Bila masih terjadi, kirim pesan galat konsol dan sebutkan bintang mana yang diklik. **Belum dijalankan/diuji.**

**Usulan pesan komit:** `fix: memberi versi pada aset inbox dan memperjelas kegagalan serta hover pada bintang baris`

### T6 — Penyelarasan SDD sampai V37 (kolom daftar selesai)

Bagian kolom daftar di `T6/08` (8.3) disusun ulang menjadi sub-bagian (judul/filter/urutkan, tab, toolbar, baris, aksi massal dan hapus, bintang, nama pada filter lokal) dan dilengkapi: field `is_email`, atribut `#inboxApp` baru, parameter `sort`, halaman tab HTML, aset berversi, polling, 08.12 butir 10–14. `T6/SDD.md`, `T5/03` (endpoint hapus dan parameter pencarian), `T4/02` 02.7, dan `11-rencana` disesuaikan. Rincian dan butir yang masih terbuka: `KEPUTUSAN.md` ("Penyelarasan SDD sampai V37"). Tidak ada perubahan kode.

**Usulan pesan komit:** `docs: menyelaraskan SDD T6 kolom daftar sampai revisi V37`

### T6 — Kolom tengah (V38): thread seperti GHL + skeleton berurutan

Thread dibangun ulang mengikuti `kolom-tengah-inbox.png` (header kontak, pemisah hari, kartu pesan dengan bar subjek/cuplikan/waktu, composer berbentuk baris) dan skeleton thread kini berurutan seperti chat terbuka. Rincian dan yang sengaja tidak dibuat: `KEPUTUSAN.md` V38.

**Berkas diubah:** `thread|message-bubble|composer.blade.php`, `public/js/inbox-navigation.js`, `public/css/app.css`, `InboxPageTest.php` (3 tes baru), `T6/08` 8.3, `T6/SDD.md`, `KEPUTUSAN.md`. **Belum dijalankan/diuji** (PHP tidak ada di lingkungan agen; Blade belum dikompilasi). Perintah pemilik: `php artisan test --filter=Inbox`, `vendor/bin/pint --test`.

**Usulan pesan komit:** `feat: menata ulang thread kolom tengah seperti GHL dan skeleton thread berurutan`

### T6 — Header thread (V39)
Header thread kini hanya nama + tiga ikon (bintang, hapus, baca/belum dibaca); email dan dropdown status dihapus. Hapus memakai dialog + `inbox.bulk`. Berkas: `thread.blade.php`, `inbox-navigation.js`, `app.css`, `InboxPageTest.php` (2 tes baru, 2 tes lama disesuaikan karena dropdown status hilang), `T6/08` 8.3, `KEPUTUSAN.md` V39. **Belum dijalankan/diuji.**

**Usulan pesan komit:** `feat: menyederhanakan header thread menjadi nama dengan ikon bintang, hapus, dan baca/belum dibaca`

### T6 — Status baca seperti GHL (V40)
Membuka percakapan kini menandainya dibaca di sistem **dan di GHL** (`unreadCount: 0`); baca/belum dibaca manual dan massal ikut; badge tab Unread berkurang langsung. Berkas: `GoHighLevelApiService` (`updateConversation`), `InboxController` (`syncReadToGhl`), `index.blade.php`, `inbox-navigation.js`, `InboxPageTest.php` (6 tes baru), `T6/08` 8.3, `T5/03`, `KEPUTUSAN.md` V40. **Belum dijalankan/diuji; endpoint GHL belum diuji ke GHL sungguhan.**

**Usulan pesan komit:** `feat: menandai percakapan dibaca saat dibuka dan menyinkronkannya ke GHL`

### T6 — Perbaikan thread (V41)
Tiga cacat thread diperbaiki dari tinjauan kode (kartu terhimpit, tidak gulir ke pesan terakhir saat iframe lambat, avatar tebal); gejala yang dilaporkan pemilik tidak diketahui sehingga **belum tentu mencakup masalahnya**. Berkas: `app.css`, `inbox-navigation.js`, `InboxPageTest.php` (1 tes), `T6/08`, `KEPUTUSAN.md` V41. **Belum dijalankan/diuji.**

**Usulan pesan komit:** `fix: mencegah kartu pesan terhimpit dan menjaga thread di pesan terakhir`

### T6 — Membuka thread tidak lagi melewati batas 30 detik (V42)
Profil (kontak + pembayaran) dipindah ke endpoint tersendiri yang dimuat setelah thread tampil, pesan saat dibuka dibatasi 3 halaman terbaru, dan sinkron baca ke GHL dijalankan setelah respons. Berkas: `InboxController`, `InboxConversationService`, `GhlThreadLoader`, `routes/web.php`, `info-panel-loading.blade.php` (baru), `index.blade.php`, `inbox-navigation.js`, `InboxPageTest.php` (5 tes baru, 3 tes lama dialihkan ke endpoint profil), `T6/08`, `KEPUTUSAN.md` V42. **Belum dijalankan/diuji dan kecepatan sebenarnya belum diukur.**

**Usulan pesan komit:** `perf: memuat profil customer terpisah dari thread dan membatasi pesan saat membuka percakapan`

### T6 — Kartu pesan: modal perbesar dan klik seluruh header (V43)
Ikon perbesar membuka modal besar; seluruh header kartu kini membuka/menutup isi; baris "To:" saat terbuka. Berkas: `message-bubble.blade.php`, `index.blade.php` (modal), `inbox-navigation.js`, `app.css`, `InboxPageTest.php` (2 tes), `T6/08`, `KEPUTUSAN.md` V43. **Belum dijalankan/diuji.**

**Usulan pesan komit:** `feat: menambahkan modal perbesar pesan dan membuka kartu pesan dari seluruh header`

### T6 — Nama thread dan kelengkapan thread (V44)
Nama kontak diisi lagi saat membuka (regresi V42), pengirim customer memakai nama kontak, email satu halaman diambil bersamaan, batas dibuka 5 halaman. Kesamaan penuh dengan GHL **belum terjamin**; kandidat penyebab sisa ada di `KEPUTUSAN.md` V44. Berkas: `InboxController`, `GhlParserService`, `GhlThreadLoader`, `message-bubble.blade.php`, `InboxPageTest.php` (3 tes), `T6/08`, `KEPUTUSAN.md`. **Belum dijalankan/diuji.**

**Usulan pesan komit:** `fix: mengisi nama kontak saat membuka thread, memakai nama kontak untuk pengirim customer, dan memuat email secara paralel`

### T6 — Pesan yang hilang dari thread (V45)
Diperiksa dari kode (GHL tak terjangkau dari lingkungan agen). Cacat nyata ditemukan dan diperbaiki: pool email tanpa batas + tanpa percobaan ulang membuang pesan saat GHL membatasi permintaan (429). Kini pool per 10 dan email yang gagal diambil ulang sendiri. Penyebab pasti di data Anda **belum terbukti**; langkah memastikan lewat log ada di `KEPUTUSAN.md` V45. Berkas: `GhlParserService`, `GhlParserServiceTest.php` (1 tes), `KEPUTUSAN.md`. **Belum dijalankan/diuji.**

**Usulan pesan komit:** `fix: memecah pengambilan email GHL per batch dan mengambil ulang yang gagal agar pesan tidak hilang`

### T6 — Thread tidak lagi membuang pesan diam-diam (V46)
Email yang tidak terbaca tetap tampil sebagai placeholder, dan thread memberi tahu bila tidak lengkap dengan tombol Coba lagi. Berkas: `GhlParserService`, `GhlThreadLoader`, `InboxConversationService`, `InboxController`, `thread.blade.php`, `inbox-navigation.js`, `app.css`, `InboxPageTest.php` (3 tes), `GhlParserServiceTest.php` (1 tes), `T6/08`, `KEPUTUSAN.md` V46. **Belum dijalankan/diuji.**

**Usulan pesan komit:** `fix: menampilkan email yang gagal dimuat sebagai placeholder dan memberi tahu bila thread tidak lengkap`

### T6 — Alat pemeriksa thread (V47)
Tangkapan layar GHL tidak cukup untuk menentukan pesan mana yang tidak terambil, jadi ditambahkan `php artisan ghl:thread-report {id}` (berkas: `GhlThreadReportCommand`, `GhlThreadLoader` dua metode menjadi publik, `InboxPageTest.php` 1 tes, `T6/08`, `KEPUTUSAN.md` V47). **Belum dijalankan/diuji.** Keluarannya diperlukan dari pemilik untuk langkah perbaikan berikutnya.

**Usulan pesan komit:** `feat: menambahkan perintah ghl:thread-report untuk membandingkan thread GHL dan inbox`

### T6 — Area gulir isi pesan kecil (V48)
Tinggi iframe isi pesan kini mengikuti isi (diukur dari elemen akar, diikuti `ResizeObserver`, tanpa scrollbar iframe). Berkas: `inbox-navigation.js`, `message-bubble.blade.php`, `app.css`, `InboxPageTest.php` (1 tes), `T6/08`, `KEPUTUSAN.md` V48. **Belum dijalankan/diuji di peramban.**

**Usulan pesan komit:** `fix: menyesuaikan tinggi iframe isi pesan dengan isinya agar tidak ada area gulir kecil`

### T6 — Riwayat kutipan, normalisasi isi, dan gambar (V49)
Riwayat kutipan dapat ditutup; isi pesan dinormalisasi; lampiran gambar tampil besar dan dibuka di penampil tanpa unduhan; proxy gambar mengikuti redirect yang aman dan mengenali tipe dari byte awal; lampiran berupa objek terbaca. Berkas: `EmailBodyRenderer`, `GhlParserService`, `InboxImageProxyController`, `ParsedGhlMessageData` (docblock), `message-bubble.blade.php`, `index.blade.php`, `inbox-navigation.js`, `app.css`, tes (`EmailBodyRendererTest` 3, `ImageProxyTest` 2, `GhlParserServiceTest` 1, `InboxPageTest` 4), `T6/08`, `KEPUTUSAN.md` V49. **Belum dijalankan/diuji.**

**Usulan pesan komit:** `feat: menutup riwayat kutipan, menormalisasi isi pesan, dan menampilkan lampiran gambar besar dengan penampil`

### T6 — Sinkron kolom kiri dan muat lebih banyak (V50)
Baca/bintang/waktu daftar mengikuti GHL; bintang dikirim ke GHL; "Muat lebih banyak" append tanpa reload. Berkas: `GhlParserService`, `ParsedGhlConversationData`, `GhlConversationListItem`, `GhlInboxListService`, `InboxController`, `index.blade.php`, `inbox-tabs.js`, tes, T6/08, KEPUTUSAN V50. **Belum dijalankan/diuji.**

**Usulan pesan komit:** `feat: menyinkronkan baca, bintang, dan waktu daftar dengan GHL serta memuat lebih banyak tanpa reload`

### T6 — Urutan daftar eksplisit (V51)
Urutan terbaru dikirim eksplisit ke GHL; cron sinkronisasi dibatalkan pemilik. Tes `InboxPageTest` diperbarui. **Belum dijalankan/diuji.**

**Usulan pesan komit:** `fix: mengirim urutan pesan terbaru ke GHL secara eksplisit`

### T6 — Polling daftar memindahkan baris (V52)
Baris yang mendapat pesan baru dipindahkan ke atas mengikuti urutan GHL. Tes ditambah di `InboxPageTest`. **Belum dijalankan/diuji.**

**Usulan pesan komit:** `fix: memindahkan percakapan yang mendapat pesan baru ke urutan GHL saat polling daftar`

### T6 — Audit daftar kolom kiri (V53)
Audit alur daftar; polling kini juga menghapus baris yang keluar dari jawaban GHL; perintah `ghl:list-report` untuk membandingkan dengan layar GHL; tes ditambah. **Belum dijalankan/diuji.**

**Usulan pesan komit:** `fix: menghapus baris daftar yang keluar dari jawaban GHL saat polling dan menambah ghl:list-report`

### T6 — Urutan daftar mengikuti waktu pesan (V54)
`GhlInboxListService` mengurutkan baris halaman menurut waktu pesan terakhir; tes ditambah. **Belum dijalankan/diuji.**

**Usulan pesan komit:** `fix: mengurutkan daftar percakapan menurut waktu pesan terakhir`

### T6 — Baca/belum dibaca mengikuti GHL (V55)
Buka tidak menandai read; unread = GHL unread dan belum dibalas; flag lokal tidak menyembunyikan baris; tes diperbarui (unread filter, buka percakapan, parser). **Belum dijalankan/diuji.**

**Usulan pesan komit:** `fix: status belum dibaca mengikuti GHL, membuka percakapan tidak lagi menandai read, dan yang sudah dibalas keluar dari unread`

### T5 — Spesifikasi GHL disamakan dengan kode dan fakta GHL (V56)
`T5/03` (tabel endpoint, 3.4, 3.5, 3.6) dan `T5/SDD.md` direvisi; tanpa perubahan kode.

**Usulan pesan komit:** `docs: menyamakan spesifikasi T5 GHL dengan perilaku terbukti dari revisi T6`

### T6 — Thread dimuat per potongan saat menggulir (V57)
Buka 8 entri terbaru; pesan lama via `/inbox/{id}/older` + skeleton; polling 1 halaman. Berkas: `GhlThreadLoader`, `InboxConversationService`, `InboxController`, `routes/web.php`, `thread.blade.php`, `thread-messages.blade.php` (baru), `inbox-navigation.js`, `app.css`, tes, T6/08, KEPUTUSAN V57. **Belum dijalankan/diuji.**

**Usulan pesan komit:** `feat: memuat thread per potongan kecil dan pesan lama saat menggulir dengan skeleton`

### T6 — Pembaruan langsung dengan SSE (V58)
`/inbox/stream` + `EventSource` menggantikan polling (polling tetap sebagai cadangan); `config/inbox.php`, `INBOX_STREAM`; tes ditambah. **Belum dijalankan/diuji.**

**Usulan pesan komit:** `feat: memperbarui daftar dan thread secara langsung dengan Server-Sent Events, polling sebagai cadangan`

### T6 — Skeleton pesan lama tidak menimpa (V59)
CSS `.thread-older` tidak menyusut; tes ditambah. **Belum dijalankan/dilihat di browser.**

**Usulan pesan komit:** `fix: skeleton pesan lama tidak lagi menimpa pesan di bawahnya`

### T6 — Lampiran non-gambar lewat server dengan token (V60)
`InboxImageProxyController::file`, `EmailImageProxy::proxiedFile`, rute `inbox.attachment`, tautan di `message-bubble`; tes ditambah. **Belum dijalankan/diuji.**

**Usulan pesan komit:** `fix: membuka lampiran non-gambar lewat server dengan token GHL agar tidak ditolak autentikasi`

### T6 — Klik gambar lampiran mengunduh (V61)
Gambar tetap besar; klik mengunduh lewat `inbox.attachment?download=1`; penampil dihapus; tes diperbarui/ditambah. **Belum dijalankan/diuji.**

**Usulan pesan komit:** `feat: gambar lampiran tetap tampil besar dan mengunduh saat diklik`

### T6 — Unduhan gambar berekstensi benar (V62)
`withExtension` dan pengenalan `octet-stream` pada `/inbox/attachment`; tes ditambah. **Belum dijalankan/diuji.**

**Usulan pesan komit:** `fix: unduhan lampiran diberi ekstensi sesuai tipe aslinya agar dikenali sebagai gambar`

### SDD — T10 (Dashboard dan Reports) dihapus (V76)
Folder T10 dihapus; 00, 11, ATURAN-EKSEKUSI, cara-menjalankan, T6 dan T7 SDD disesuaikan. Hanya dokumen yang berubah.

**Usulan pesan komit:** `docs: hapus T10 dashboard dan reports dari SDD v0.1`

### SDD — Format T0 dan berkas eksekusi Superpowers (V77)
Dibuat `execution_with_superpowers.md`; T0 kini `spec.md`, `implementation_plan.md`, `tasks.md`, `acceptance_criteria.md` (SDD.md T0 dihapus). Hanya dokumen. Tiga tes baru untuk T0 belum ditulis (ada di `tasks.md` tugas 6). **Belum dijalankan/diuji.**

**Usulan pesan komit:** `docs: add Superpowers execution file and restructure T0 into spec/plan/tasks/acceptance`

### SDD — Topik deployment dihapus (V78)
`10-konfigurasi-dan-deployment.md` dihapus setelah isinya dipindah ke `T0-fondasi/spec.md`; folder T0 menjadi `T0-fondasi`; tahap T11 dan semua rujukan Docker/nginx/CI/`deploy` dihapus dari dokumen aktif. Hanya dokumen. **Belum dijalankan/diuji.**

**Usulan pesan komit:** `docs: drop deployment topics and fold env/test config into T0 spec`
