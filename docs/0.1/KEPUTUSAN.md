# Keputusan

> Tabel keputusan cacat D1–D19 diisi pemilik (lihat `cara-menjalankan-sdd-0.1.md`). Agen hanya menambah bagian "Celah SDD".

## Celah SDD

| # | Fitur | Butir | Celah / asumsi agen |
|---|---|---|---|
| G1 | T0 | `T0/SDD.md` vs `11-rencana` | Daftar T0 memuat `Dockerfile`, `entrypoint.sh`, compose dev/prod, nginx, sementara T11 juga memuat compose prod dan vhost nginx. Atas keputusan pemilik, `Dockerfile` dan `entrypoint.sh` ditunda ke T11. Asumsi agen: compose prod dan vhost nginx juga di T11; T0 hanya `docker-compose.yml` (dev). |
| G2 | T0 | 10.7 / 08.11 | `bootstrap/app.php` men-alias `admin` dan `nostore.json` ke `App\Http\Middleware\EnsureUserIsAdmin` dan `App\Http\Middleware\PreventJsonResponseCaching`. SDD hanya menyebut nama kelas, bukan namespace; kelasnya baru dibuat di T2/T6. Alias tidak error selama belum dipakai rute. |
| G3 | T0 | 04.9 | Bentuk array `config/ai_pricing.php` tidak ditentukan; dipilih `kunci => ['prompt' => x, 'completion' => y]` plus `default`. T3 harus menyesuaikan bila berbeda. |
| G4 | T0 | "composer test hijau" | `tests/Feature/ExampleTest.php` bawaan kerangka memanggil `GET /` (view `welcome` memakai `@vite`) dan dapat gagal tanpa `npm run build`. **Teratasi oleh revisi V1**: tes diubah mengikuti `/` yang kini dialihkan ke login. |
| G5 | T0 | 10.5 | `.env.example` mengisi `DB_CONNECTION=mysql`; tes memakai sqlite lewat `phpunit.xml`. `LOG_CHANNEL=stderr` hanya diberi catatan karena wajib untuk produksi saja. |
| G6 | T0 | D11, D12 | Tabel keputusan belum diisi. Agen mereproduksi perilaku SDD: tanpa `ATTR_SSL_VERIFY_SERVER_CERT` (`config/database.php` bawaan kerangka sudah memuat `ATTR_SSL_CA` saja), default kode `2021-07-28` dan `.env.example` `2021-04-15`. |
| G7 | T1 | `T1/SDD.md` "76 migrasi kronologis" | Riwayat 76 migrasi tidak tersedia di docs (hanya skema akhir dan beberapa nama migrasi). Agen menulis migrasi **terkonsolidasi per kelompok tabel** (13 berkas termasuk bawaan kerangka) dengan hasil akhir sesuai 01. Kriteria "hasil akhir identik" dipenuhi menurut spesifikasi, bukan jumlah berkas. |
| G8 | T1 | 01.3–01.7 | Banyak kolom tidak diberi tipe di 01. Asumsi: nama bertipe teks → `string`/`text` nullable; kolom jamak/struktur (`*_ids`, `*_steps`, `missing_info`, `raw_json`, `matched_*`) → `json` nullable; `analyses.customer_status` default `unknown`; `canvas_pan_x/y`, `position_x/y` → integer default 0; token/latency `uint` nullable; kolom "FK (null)" → `nullOnDelete`; `conversation_cases.stage` tanpa default. Tipe sebenarnya perlu dicocokkan dengan dump. |
| G9 | T1 | "dump `db_ai_email_assistant.sql` bila tersedia" | Dump tidak ada di repo; skema tidak dapat dibandingkan dengan dump. |
| G10 | T1 | 01.9 | `RecommendedActionType` tidak punya daftar nilai lengkap di docs (hanya sebagian di 05.11) sehingga enum itu tidak dibuat; ditunda ke T7. Tabel alias `coerce` enum kasus (05.13) juga ditunda ke T7. Enum lain dibuat sesuai 01.9/04.1/07.5. |
| G11 | T1 | Model | Namespace model tidak ditentukan; semua di `App\Models` (datar). Perilaku non-relasi (mis. `AiModel::default()`, `Escalation` aksesor, `Draft::wasEditedByAgent`, `activeEscalation()`, SLA kasus) milik T3/T7/T9 dan tidak dibuat. Factory/seeder tidak dibuat (di luar SDD; `CLAUDE.md` menyarankannya). |
| G12 | T1 | 01.1 | Migrasi Spatie (`2026_07_30_000000_create_permission_tables`) ditulis tangan mengikuti skema bawaan v6 dengan nama tabel dari `config('permission.*')` + nilai bawaan. **Jangan** `vendor:publish` migrasi Spatie (akan menggandakan tabel). `users.is_admin` ditambah lewat migrasi tersendiri karena migrasi `users` kerangka milik pemilik. |
| G13 | T2 | `T2/SDD.md` vs `11-rencana` | View `users/*` dan form profil memakai `layouts/app` yang dibangun di T6. Di T2 hanya view tamu (`layouts/guest`, `auth/login`, `auth/lupa-password`, `auth/reset-password`) yang dibuat. `UserController@index/create/edit` merujuk view yang baru ada di T6 (tes T2 hanya mencakup `store/update/destroy`). |
| G14 | T2 | 09.2 / 09.6 | Peta rute→izin mencakup rute fitur lain (`/ai-center`, `/settings/*`, `/inbox`, `/escalations`, `/reports`) yang belum ada. T2 hanya membangun rute auth, profil, `users`, dan `dashboard`; tes 09.6 #1–#2 memakai rute *probe* bermiddleware yang sama. Butir 09.6 #6 (Gmail antar-pengguna → 403) membutuhkan `AuthorizesConversationAccess` (T6) dan rute Gmail (T4); ditunda. |
| G15 | T2 | 09.1 | Redirect login memakai rute `dashboard` yang baru dibangun di T10; T2 membuat `DashboardController` placeholder (menampilkan "Anda berhasil login sebagai Admin/Agent" menurut role, lihat V2) agar login berfungsi. T10 menggantinya. |
| G16 | T2 | 09.1 | Nama rute tidak ditentukan selain `login.index`/`dashboard`; dipilih `login.store`, `logout`, `lupa-password.{index,store}`, `reset-password.{index,store}`, `profil.{update,password}`, `users.*`. `bootstrap/app.php` (berkas T0) ditambah `redirectGuestsTo(login.index)` dan `redirectUsersTo(dashboard)`. Kunci flash diasumsikan `success`. |
| G17 | T2 | D10 | Pesan throttle tidak ditentukan SDD; dipakai "Terlalu banyak percobaan login. Silakan coba lagi dalam {n} detik." (5 percobaan/60 dtk per email+IP). Umur token 60 menit (mengikuti `config/auth.php passwords.users.expire`). |
| G18 | T2 | 09.4 | `DatabaseSeeder` bawaan kerangka (membuat "Test User") diganti: memanggil `RolePermissionSeeder` lalu `UserSeeder` (SDD hanya menyebut `UserSeeder`; urutan ini perlu karena `UserSeeder` memberi peran). |

## Keputusan cacat (dijawab pemilik pada sesi T2)

| # | Keputusan | Catatan |
|---|---|---|
| D1 | reproduksi | view `emails.lupa-password` tidak dibuat; `POST /lupa-password` tetap 500 setelah token ditulis (ada tes yang mendokumentasikannya). |
| D9 | perbaiki | `UserSeeder` memakai `firstOrCreate`; password akun yang sudah ada tidak pernah di-reset. |
| D10 | perbaiki | throttle login dan token reset kedaluwarsa 60 menit. |

## Revisi pemilik setelah T2 (menyimpang dari SDD 09)

| # | Perubahan | Catatan |
|---|---|---|
| V1 | `/` langsung menuju halaman login (tamu) atau dashboard (sudah login) | menggantikan view `welcome`; `tests/Feature/ExampleTest.php` bawaan diubah mengikutinya. |
| V2 | Setelah login, dashboard (placeholder) menampilkan "Anda berhasil login sebagai Admin" (role `developer`) atau "… sebagai Agent" | nama peran di sistem tetap `developer`/`agent`; "Admin" hanya label tampilan. T10 mengganti placeholder dashboard. |
| V3 | Seeder hanya membuat 2 akun: `administrator@katalis.app` (role `developer`) dan `agent@katalis.app` (role `agent`), password keduanya `password`; akun `batordev` dihapus | menyimpang dari SDD 09.4 (`batordev@katalis.app`/`batordev`, `agentdemo`). Password lemah hanya layak untuk dev/lokal; jangan di-seed ke produksi. |
| V4 | Halaman login dipercantik (latar gradien, logo, ikon input, tombol tampil/sembunyikan password); judul card dan `<title>` memakai `config('app.name')` (dari `APP_NAME`) | gaya ada di `layouts/guest.blade.php` (CSS inline), bukan di `public/css/app.css` yang milik T6. |
| V5 | Dashboard placeholder kini view `dashboard.blade.php` dengan tombol Logout (form `POST /logout`) agar kedua role dapat dites penuh | T10 mengganti halaman ini; layout navbar sebenarnya dibangun di T6. |
| V6 | Logo `public/img/logo.png` dipasang di halaman tamu (menggantikan ikon) dan navbar dashboard sementara | judul card tetap dari `APP_NAME`. |

## Revisi SDD yang diterapkan langsung (aturan 3.10)

| Berkas | Bagian yang diubah | Asal |
|---|---|---|
| `T2-autentikasi/09-autentikasi-dan-izin.md` | 09.1 (throttle, `/`, dashboard sementara, halaman tamu + logo, token kedaluwarsa, keputusan D1), 09.2 (FQCN middleware), 09.4 (dua akun seed, `firstOrCreate`), 09.6 (butir 5–8 + pembagian tahap) | V1–V6, D1/D9/D10, R2, R6–R9 |
| `T2-autentikasi/SDD.md` | catatan revisi + daftar tes | V1–V6 |
| `T3-ai-provider/04-ai-provider-layer.md` | 04.9 bentuk `config/ai_pricing.php` | G3/R3 |
| `T0-fondasi-deployment/SDD.md` | catatan pembagian T0/T11 | G1/R1 |

## Celah SDD — T3

| # | Fitur | Butir | Celah / asumsi agen |
|---|---|---|---|
| G19 | T3 | 04.3 / D19 | D19 (`AiConfigurationService::save()` tanpa pemanggil) belum diputuskan pemilik. Agen **tidak membuat** `save()`: tanpa pemanggil, metode itu hanya jebakan tulis ke `ai_settings` yang tidak dibaca (04.3 mewajibkan invarian "tidak ada jalur tulis ke baris yang tidak dibaca"). Halaman AI Configuration menulis ke `ai_models`. Bila pemilik memilih "reproduksi", `save()` perlu ditambahkan. |
| G20 | T3 | 04.7 vs T6 | Halaman *Settings → AI Configuration* butuh `layouts/app` (T6). Seperti dashboard placeholder (V5), view `settings/ai-config.blade.php` dibuat mandiri (HTML penuh, Bootstrap CDN, navbar sederhana) dan diganti memakai layout T6 nanti. Rute `settings.ai-config.{index,store,update,activate,destroy,test}` di bawah `permission:manage models`. |
| G21 | T3 | 04.6 | Bentuk `details` untuk `AI_PROVIDER_ERROR` tidak ditentukan selain "detail pesan"/"connection"; dipakai `['detail' => ...]`. `AI_AUTH_ERROR`/`AI_QUOTA_EXCEEDED` memakai `fix` + `provider_message` sesuai SDD. Pembuat galat statis (`missingConversation`, `noCustomerMessage`, `noKnowledge`, `timeout`, `responseTruncated`, ...) dibuat di `GenerateReplyException` agar T7 memakainya; `AiResponseException` dipakai untuk galat provider. |
| G22 | T3 | 04.4 | Log `error` di `AiClientService::chat()` hanya membungkus panggilan adapter; galat "AI tidak aktif/key kosong" dilempar tanpa log (itu kondisi konfigurasi, bukan kegagalan provider). `json()` juga menolak hasil decode yang bukan array/objek. |
| G23 | T3 | 04.3 | `AiConfigurationService` didaftarkan `scoped` (bukan `singleton`) agar memo "sekali per request/job" ikut reset per job antrean; ada `reload()` untuk tes. `AiClientInterface` dan `EmbeddingClientInterface` di-bind di `AppServiceProvider`; kontrak ditaruh di `app/Services/AI/` (tanpa folder dasar baru). |
| G24 | T3 | 04.5 | Konten Anthropic/Gemini digabung dengan `''` (tanpa pemisah), lalu di-`trim`. Anthropic tidak mengirim `system` bila kosong; Gemini tidak mengirim `systemInstruction` bila kosong. |

## Revisi pemilik setelah T3 (menyimpang dari SDD 04 versi awal)

| # | Perubahan | Catatan |
|---|---|---|
| V7 | API key AI hanya ada di `.env`: tidak dinamis, tidak disimpan di database, tidak bisa diubah dari UI | Asumsi agen (G25): hanya **key** yang pindah; provider, model, dan parameter lain tetap di `ai_models` dan tetap dikelola lewat halaman AI Configuration. |

| # | Fitur | Butir | Celah / asumsi agen |
|---|---|---|---|
| G25 | T3 | V7 / 04.1a | Satu variabel per provider (`OPENAI_API_KEY`, `OPENROUTER_API_KEY`, `ANTHROPIC_API_KEY`, `GEMINI_API_KEY`, `OLLAMA_API_KEY`) di `config/ai.php` → `providers.*.api_key`, karena halaman mengelola beberapa konfigurasi berbeda provider. Kolom `api_key` dihapus dari `ai_models` dan `ai_settings` lewat migrasi baru `2026_12_01_000001_drop_api_key_from_ai_tables` (bukan dengan mengubah migrasi T1 yang mungkin sudah dijalankan pemilik). Cast `encrypted`/`hidden` untuk `api_key` dihapus dari `AiModel` dan `AiSetting`. Halaman tidak punya input key; hanya menampilkan nama variabel + status Terisi/Belum diisi. Test connection memakai key `.env` provider terpilih; bila kosong, 422 `API Key belum diisi di file .env ({VAR}).` `AiNotConfiguredException::missingApiKey()` kini menerima provider dan menyebut variabelnya. Pesan `AI_AUTH_ERROR`/`AI_QUOTA_EXCEEDED` kini mengarah ke file `.env` (bukan AI Settings). Hal ini menggantikan G19 butir "tulis ke `ai_models`" untuk key; G19 (`save()` tidak dibuat) tetap. Data lama: bila ada key tersimpan di DB pada lingkungan yang sudah ber-data, pindahkan manual ke `.env` **sebelum** `migrate` (kolom dihapus tanpa menyalin). |

### Revisi SDD yang diterapkan langsung (V7/G25, aturan 3.10)

| Berkas | Bagian yang diubah |
|---|---|
| `T3-ai-provider/04-ai-provider-layer.md` | catatan revisi di atas, 4.1a (baru), 4.2 (`apiKey`), 4.3 (`getApiKey`, fakta migrasi), 4.4 (`missingApiKey`), 4.6 (pesan auth/quota), 4.7 (update, validasi, test connection, model, kolom), 4.8 (`isAvailable`, catatan saklar), 4.10 (#4, #6, #10) |
| `T3-ai-provider/SDD.md` | "Yang dibangun", daftar tes |
| `11-rencana-implementasi.md` | T1 (`casts` terenkripsi), T3 |
| `T1-model-data/SDD.md` | "Yang dibangun" (`casts` terenkripsi) |
| `T2-autentikasi/09-autentikasi-dan-izin.md` | 09.5 (tabel rahasia) |
| `T0-fondasi-deployment/10-konfigurasi-dan-deployment.md` | 10.5 (variabel AI rahasia; aturan "DB menang atas env") |
| `T8-ai-center/06-ai-center.md` | tabel seeder, catatan idempotensi |
| `00-pendahuluan.md` | catatan di 0.5 |

## Revisi pemilik setelah T3 (lanjutan: halaman AI Configuration dihapus)

| # | Perubahan | Catatan |
|---|---|---|
| V8 | Halaman *Settings → AI Configuration* dihapus. Seluruh konfigurasi AI (provider, model, parameter, key) hanya di `.env` → `config/ai.php` | Menggantikan asumsi G25 ("hanya key yang pindah"): tidak ada lagi tabel `ai_models`/`ai_settings`. Mengganti G19, G20, G22 (bagian `AiModel`), G23 (scoped). |

| # | Fitur | Butir | Celah / asumsi agen |
|---|---|---|---|
| G26 | T3 | V8 / 04.1a, 04.3, 04.7 | (1) Variabel baru: `AI_ENABLED` (default `true`), `AI_PROVIDER` (default `openai`), `AI_MODEL`, `AI_BASE_URL`, `AI_TEMPERATURE`, `AI_MAX_TOKENS`, `AI_TIMEOUT`, `AI_TOP_P`, `AI_REASONING_EFFORT`, `AI_PRESENCE_PENALTY`, `AI_FREQUENCY_PENALTY`, `AI_RESPONSE_FORMAT`; nama-nama ini dipilih agen. Hanya key milik provider aktif yang dipakai. (2) `AI_PROVIDER` tak dikenal → `AiNotConfiguredException::invalidProvider()` (bukan jatuh diam-diam ke OpenAI). (3) Tabel `ai_models`/`ai_settings` dihapus dari migrasi T1 (`..._000003`), model `AiModel`/`AiSetting` dihapus. `ai_logs.ai_model_id` (FK) diganti dua kolom string `provider` dan `model` (migrasi `..._000005`, model `AiLog` tanpa relasi `aiModel`). Migrasi T1 diedit langsung (bukan migrasi baru) sehingga DB yang sudah ter-migrasi perlu `php artisan migrate:fresh --seed` (hanya dev/lokal). (4) `testConnection`, `AiConnectionTestResult`, controller, form request, view, rute, dan tes halaman dihapus (dead code tanpa halaman). Enum `AiConnectionStatus` dibiarkan (milik T1, dicek `EnumValuesTest`) tetapi tidak dipakai; pemilik boleh menghapusnya bersama tesnya. (5) Izin `manage models` tetap di `RolePermissionSeeder` agar jumlah 20 izin dan `PermissionTest` tidak berubah; tidak dipakai rute mana pun. (6) T7 dan T10 dirujuk ulang: `AiLog.provider/model` diisi dari `config('ai.provider')`/`getModel()`; dashboard memakai `AiConfigurationService` dan mengelompokkan `model_usage` per `ai_logs.provider + model`. (7) Konfigurasi dibaca langsung dari `config()` (tanpa memo/scoped); worker antrean memakai nilai saat dimulai, jadi ubah `.env` → `config:clear` → restart worker. |

### Revisi SDD yang diterapkan langsung (V8/G26, aturan 3.10)

| Berkas | Bagian yang diubah |
|---|---|
| `T3-ai-provider/04-ai-provider-layer.md` | ditulis ulang: catatan revisi, 4.1a (semua variabel `.env`), 4.2, 4.3, 4.4, 4.5 (tanpa `testConnection`), 4.6 (pesan galat ke `.env`), 4.7 (kini "tidak ada halaman"), 4.10 |
| `T3-ai-provider/SDD.md` | ditulis ulang (lingkup, tes, rujukan) |
| `11-rencana-implementasi.md` | batasan global #2, T3 |
| `00-pendahuluan.md` | D19 (tidak berlaku), catatan 0.5 |
| `T1-model-data/01-model-data.md` | 1.5 (konfigurasi AI tidak di DB), `ai_logs` (`provider`/`model`), diagram relasi |
| `T0-fondasi-deployment/10-konfigurasi-dan-deployment.md` | 10.5 (variabel `AI_*`, aturan "DB menang atas env") |
| `T2-autentikasi/09-autentikasi-dan-izin.md`, `T2-autentikasi/SDD.md` | peta izin (`manage models` tak dipakai), 09.5, 09.6 #1 |
| `T6-inbox-antarmuka/08-antarmuka-dan-operasional.md` | tabel rute dan sidebar tanpa AI Configuration |
| `T7-pipeline-generate-reply/05-pipeline-generate-reply.md` | kolom `AiLog` (`provider`, `model`) |
| `T8-ai-center/06-ai-center.md` | seeder `ai_models` dihapus, kolom log, catatan AI Center |
| `T10-dashboard-reports/08-dashboard-reports.md` | `ai_provider`/`active_model`, `model_usage` |

## Revisi pemilik setelah T3 (lanjutan: Gmail dihapus, T4 diganti kerangka antarmuka)

| # | Perubahan | Catatan |
|---|---|---|
| V9 | Gmail tidak dihubungkan ke sistem; percakapan langsung dari API GHL. **T4 "Integrasi Gmail" diganti "Kerangka antarmuka"** (layout, sidebar, navbar, CSS, responsif) | Folder `T4-gmail/` dihapus; folder baru `T4-kerangka-antarmuka/` (`SDD.md` + `02-kerangka-antarmuka.md`). Layout/sidebar/navbar/8.1/8.1a dipindah dari T6 (`08`) ke T4 (02.1–02.9). T6 kini hanya Inbox GHL dan membutuhkan T4. |

| # | Fitur | Butir | Celah / asumsi agen |
|---|---|---|---|
| G27 | T4 | 02.5, 02.7 | (1) Sidebar dibangun dari satu array menu; item dirender hanya bila izin terpenuhi **dan** `Route::has(nama)`, sehingga kerangka berfungsi sebelum T6/T8/T9/T10 selesai (nama rute item belum dibangun: `inbox.index`, `escalations.index`, `reports.index`, rute AI Center/Workflows dll. ditentukan di tugas pemiliknya). (2) T4 juga membangun halaman yang controller-nya sudah ada dari T2 dan sebelumnya ditunda ke T6 (G13): Dashboard sementara, `users/index`, `users/form`, `profile/index` (menambah rute `GET /profil`), dan `errors/*`. (3) Breakpoint, lebar panel (`min(280px,85vw)`), target sentuh 44 px, dan aturan `100dvh` adalah nilai acuan agen; teks sidebar/navbar Indonesia; label peran `Admin`/`Agent` mengikuti V2. (4) Perilaku JS responsif tidak diuji Pest; diperiksa manual pada 1280/1024/375/320 px. |
| G28 | T1/T10 | 01.3, 08.8, D16 | Tanpa Gmail, tabel `messages` tidak punya penulis (pesan GHL tidak disimpan, batasan 7). Akibatnya `incoming_today`, `outgoing_today`, `email_chart.incoming/outgoing`, `avg_response_minutes`, dan `ResponseTimeCalculator` tidak punya sumber data. Asumsi agen: SDD menandainya "tanpa sumber, bernilai 0 dan disembunyikan"; **butuh keputusan pemilik** (mis. hitung dari `drafts`/`ai_logs`, ambil dari pesan GHL live, atau hapus metrik itu). Tabel `messages` dan model `Message` tidak dihapus dari SDD agar tidak melebar. |
| G29 | T0/T1/T2 | kode yang sudah dibangun | **Sudah dibersihkan (lihat LAPORAN "Pembersihan sisa kode Gmail").** Semula kode lama masih memuat sisa Gmail yang belum dibersihkan (SDD sudah direvisi, kode belum): `config/gmail.php`; migrasi T1 `..._000001_create_gmail_tables`, kolom `gmail_*` pada `conversations`/`messages`, model `GmailAccount`/`GmailSetting`, relasi `Conversation::gmailAccount`, enum/tes terkait di `tests/Feature/ModelData/*`; izin `manage gmail` di `RolePermissionSeeder` (tetap, 20 izin); variabel `GOOGLE_*`/`GMAIL_*` di `.env.example`; entri jadwal Gmail bila ada. Pembersihan kode dikerjakan atas perintah pemilik; sisa yang sengaja dipertahankan: izin `manage gmail` (jumlah 20 izin) dan probe-nya di `PermissionTest`. |

### Revisi SDD yang diterapkan langsung (V9, aturan 3.10)

| Berkas | Bagian yang diubah |
|---|---|
| `T4-gmail/` (dihapus) → `T4-kerangka-antarmuka/SDD.md`, `02-kerangka-antarmuka.md` (baru) | seluruh T4 |
| `T6-inbox-antarmuka/SDD.md`, `08-antarmuka-dan-operasional.md` | 8.1/8.1a dipindah ke T4, inventaris halaman tanpa Gmail, sidebar dipindah, kriteria 8–9 dipindah, prasyarat T4 |
| `11-rencana-implementasi.md` | batasan #2, T0 (config), T1, T4 (baru), T6, peta dependensi |
| `00-pendahuluan.md` | ringkasan, tabel folder, D16, 0.5/0.6 |
| `T1-model-data/01-model-data.md`, `SDD.md` | 1.2 dihapus, kolom `gmail_*`, `messages`, diagram, indeks unik |
| `T0-fondasi-deployment/10-konfigurasi-dan-deployment.md`, `SDD.md` | jadwal, antrean, env Gmail, kriteria 10.8, daftar tes |
| `T2-autentikasi/09-autentikasi-dan-izin.md`, `SDD.md` | peta izin (`inbox`, `manage gmail`), otorisasi percakapan, tabel rahasia, 09.6 #1 dan #6 |
| `T3-ai-provider/04-ai-provider-layer.md` | catatan APP_KEY |
| `T5-ghl/03-ghl-integration.md` | catatan scheduler |
| `T7-pipeline-generate-reply/05-pipeline-generate-reply.md`, `SDD.md` | sumber pesan, pesan target, kanal kirim, prasyarat |
| `T9-eskalasi/07-escalation.md` | kanal kirim |
| `T10-dashboard-reports/08-dashboard-reports.md`, `SDD.md` | percakapan terbaru, metrik tanpa sumber |
| `cara-menjalankan-sdd-0.1.md` | rujukan 8.1a, jaringan di tes, D16 |

## Celah SDD — T4 (kode ditulis)

| # | Fitur | Butir | Celah / asumsi agen |
|---|---|---|---|
| G30 | T4 | 02.5 | Nama rute item sidebar untuk tugas berikutnya ditentukan agen dan **harus dipakai atau disesuaikan** oleh T6/T8/T9/T10: `inbox.index`, `escalations.index`, `reports.index`, `ai-center.knowledge-bases.index`, `ai-center.reply-templates.index`, `ai-center.instructions.index`, `ai-center.workflows.index`, `ai-center.escalation-types.index`, `ai-center.template-variables.index`, `ai-center.logs.index`. Bila tugas itu memakai nama lain, ubah array di `partials/sidebar.blade.php` (satu tempat); item muncul otomatis saat rutenya ada. |
| G31 | T4 | 02.2 | Skrip dipecah dua: `public/js/app-shell.js` (kerangka) dan `public/js/confirm-forms.js` (konfirmasi hapus `form[data-confirm]`). Status "terbuka/tertutup" sidebar sebagai `layout-menu-open` pada `<html>`; `aria-expanded` mengikuti keadaan sidebar (desktop: terbuka = tidak terlipat). Tooltip item menu hanya aktif saat sidebar terlipat dan tidak sedang di-hover. |
| G32 | T4 | 02.7 | `DashboardController` tidak diubah (hanya view). Halaman Pengguna (`users/index`, `users/form`) menggantikan `users/create` dan `users/edit` yang tak pernah dibuat (G13 selesai); `UserController@create/edit` kini memakai `users.form`. Rute `GET /profil` (`profil.index`) dan `ProfilController@index` ditambahkan. Halaman galat 403/404/419/500 berdiri sendiri (`errors/layout`), tidak memakai `layouts.app` agar tetap tampil untuk tamu. |

## Revisi pemilik setelah T4 (V10)

| # | Perubahan | Catatan |
|---|---|---|
| V10 | (1) Logo baru `public/img/logo-profil.jpg` (ikon bulat "K") dipakai untuk panel sidebar. (2) Pada sidebar, **Conversations adalah menu**, bukan teks judul grup; di dalamnya halaman tiga kolom mirip GHL: (a) daftar customer, (b) percakapan, (c) detail profil | Logo lebar `logo.png` tetap untuk login dan halaman galat. Halaman tiga kolom diisi di T6; T4 hanya menyediakan bingkai. |

| # | Fitur | Butir | Celah / asumsi agen |
|---|---|---|---|
| G33 | T4/T6 | 02.5, 02.7, 08.3 | (1) Tiga menu utama (Dashboard, Conversations, Escalations) kini di bagian atas **tanpa judul grup**; judul "Conversations" dihapus. Label menu "Inbox GHL" diganti "Conversations". (2) Agar menu terlihat sekarang, T4 membuat **bingkai statis** halaman Conversations: `GET /inbox` (`inbox.index`, `permission:inbox`), `InboxController@index`, view `inbox/index` dengan tiga panel kosong (id `conversationListPanel`, `threadPanel`, `infoPanel` mengikuti 08.3); T6 menggantikan isinya. (3) Responsif bingkai: ≥1200 px tiga kolom (320 px | fleksibel | 340 px), <1200 px panel menumpuk; navigasi satu-panel-per-layar dengan tombol kembali dibangun di T6. (4) Logo bulat dipakai juga di navbar (<1200 px) dan sebagai ikon tab. (5) Padanan "mirip GHL" hanya pada tata letak tiga kolom; tidak ada referensi visual GHL di repo, bentuk detail panel mengikuti 08.3/08.5. |

### Revisi SDD yang diterapkan langsung (V10, aturan 3.10)

| Berkas | Bagian yang diubah |
|---|---|
| `T4-kerangka-antarmuka/02-kerangka-antarmuka.md`, `SDD.md` | 02.3 (ikon), 02.4–02.5 (logo, menu Conversations), 02.7 (bingkai Conversations), 02.9 (kriteria), daftar tes |
| `T6-inbox-antarmuka/08-antarmuka-dan-operasional.md`, `SDD.md` | 8.2 (label menu), 8.3 (tiga kolom ala GHL), `InboxController` menggantikan kerangka T4 |
| `11-rencana-implementasi.md` | T4 dan T6 |

## Revisi pemilik setelah T4 (V11)

| # | Perubahan | Catatan |
|---|---|---|
| V11 | (1) Menu **Eskalasi** di sidebar, berisi konfigurasi template eskalasi. (2) **Jam lokal** pengguna dan **mode gelap/terang** di navbar. (3) **Agent langsung ke Conversations** setelah login; halaman Dashboard disembunyikan dari agent | Menggantikan V2 untuk agent (teks "… sebagai Agent" di dashboard tak lagi tampil). Admin tetap ke Dashboard. |

| # | Fitur | Butir | Celah / asumsi agen |
|---|---|---|---|
| G34 | T4/T9 | 02.5, 02.7 | (1) "Template eskalasi" ditafsirkan sebagai halaman **"Kelola Kasus & Template"** (tipe eskalasi + template teks WhatsApp/spreadsheet + template email, 07.1). Menu **Eskalasi** (induk, dapat dilipat) berisi **Kasus Eskalasi** (`escalations.index`, `manage escalations`) dan **Template Eskalasi** (`escalations.types.index`, `GET /escalations/types`, wajib `manage escalations` **dan** `manage ai center`, jadi hanya Admin). Item lama "Escalations" dan "Escalation Types" (grup Automation) dihapus dari sidebar. (2) Keduanya hanya **kerangka kosong** di T4 (`EscalationCaseController@index`, `EscalationTypeController@index`); isi dikerjakan T9. (3) Bila T9 ingin tipe/template juga bisa dikelola dari AI Center (jalur UI kedua, D3), itu keputusan T9. |
| G35 | T4 | 02.10 | Jam memakai **waktu perangkat** (zona waktu browser), bukan zona server atau `Asia/Jakarta`; format 24 jam `HH:mm:ss` + tanggal singkat id-ID; berhenti saat tab tersembunyi. Tema: `data-bs-theme` pada `<html>`, pilihan di `localStorage.theme`, default mengikuti `prefers-color-scheme`; hanya halaman setelah login (login dan halaman galat tetap terang). Warna tema gelap (`#2b2c40`, `#232333`, dst.) nilai acuan agen. |
| G36 | T2/T4 | 09.1, 02.11 | Halaman tujuan: `User::homeRoute()` = `dashboard` untuk role `developer`; `inbox.index` untuk pengguna ber-izin `inbox` (agent); selain itu `dashboard` (pengguna tanpa peran tetap bisa membuka dashboard sementara). `GET /dashboard` oleh non-Admin dialihkan (302) ke halaman tujuannya, bukan 403. `GET /` tetap → `/dashboard` (agent: dua redirect). `redirectUsersTo` (halaman tamu) memakai halaman tujuan peran. Menu Dashboard hanya untuk role `developer`. |

### Revisi SDD yang diterapkan langsung (V11, aturan 3.10)

| Berkas | Bagian yang diubah |
|---|---|
| `T4-kerangka-antarmuka/02-kerangka-antarmuka.md`, `SDD.md` | 02.4 (jam + tema), 02.5 (menu Eskalasi, Dashboard hanya Admin), 02.7, 02.9 (butir 9–11), 02.10 (baru), 02.11 (baru), daftar tes |
| `T2-autentikasi/09-autentikasi-dan-izin.md`, `SDD.md` | 09.1 (redirect per peran, dashboard hanya Admin), peta izin `/dashboard` |
| `T6-inbox-antarmuka/08-antarmuka-dan-operasional.md` | 8.2 (Dashboard, Eskalasi), 8.10 |
| `T9-eskalasi/07-escalation.md` | 7.1 (halaman Template Eskalasi) |
| `T10-dashboard-reports/08-dashboard-reports.md` | 8.8 (Dashboard hanya Admin) |
| `11-rencana-implementasi.md` | T4, T9 |

## Revisi pemilik sebelum T5 (V12) dan celah SDD — T5

| # | Perubahan | Catatan |
|---|---|---|
| V12 | Pemilik sudah mengisi `GHL_API_KEY` dan variabel GHL lain di `.env` mengikuti format `.env.example`. **Kode T5 disinkronkan dengan `.env.example`.** | Keputusan D12: **perbaiki** — default `GHL_CONVERSATIONS_API_VERSION` di `config/ghl.php` menjadi `2021-04-15` (sama dengan `.env.example`), menggantikan G6 yang mereproduksi default `2021-07-28`. Agen tidak membaca `.env`. |

| # | Fitur | Butir | Celah / asumsi agen |
|---|---|---|---|
| G37 | T5 | 03.2 / V12 | (1) Sembilan variabel `GHL_*` di `.env.example` dibaca `config/ghl.php`; default kodenya sama dengan nilai `.env.example` (dijaga `GhlConfigTest`). (2) `GHL_RETRY_DELAY_MS` (500) dan `GHL_VERIFY_SSL` (true) tetap dibaca tetapi **opsional**, tidak ada di `.env.example`, dan `.env.example` tidak diubah. (3) Variabel kosong di `.env` (mis. `GHL_CONVERSATION_PROVIDER_ID=`) dianggap tidak ada (`filled()`), sehingga pengiriman ke kanal tak dikenal gagal dengan pesan yang menyebut `GHL_CONVERSATION_PROVIDER_ID`. (4) Setelah mengubah `.env`: `php artisan config:clear` dan restart worker. |
| G38 | T5/T7 | 03.8 | `ReplySubjectFormatter` (T7) dipakai pengiriman email, tetapi spesifikasinya tidak ditulis. T5 membuat versi minimal `App\Support\ReplySubjectFormatter::build(?string $subject, ?Conversation)`: tambah `Re: ` bila belum ada (tanpa membedakan huruf), subjek kosong → subjek percakapan, masih kosong → `Re: Your request`. T7 boleh memperluasnya. |
| G39 | T5 | 03.5 | Nama properti DTO tidak ditentukan SDD; dipilih: `ParsedGhlConversationData`, `ParsedGhlMessageData` (arah `inbound`/`outbound`/`null`, `messageType` `email`/`whatsapp`), `ParsedGhlContactData`, `GhlConversationListItem::fromParsed($data, ?$anchor)`. `message_type` `Message` GHL: `whatsapp` bila `messageType`/`type` mengandung `WHATSAPP`, selain itu `email`. Properti memori `Message` (`sender_name`, `sender_email`, `subject`, `to`, `cc`, `bcc`, `thread_id`, `email_message_id`) ditambahkan ke `fillable` (bukan kolom, tidak pernah disimpan). |
| G40 | T5 | 03.5 | (1) Prioritas pengirim memakai `meta.email.fromName` lebih dulu seperti SDD, sehingga alamat email pengirim bisa `null` bila hanya `fromName` yang terisi; alamat tetap tersedia dari email terhidrasi. (2) Email terhidrasi yang gagal dimuat/ber-body kosong menjadikan pesan itu dibuang (peringatan di log). (3) `GhlThreadLoader::messages($id, $since)` menerima `CarbonInterface` atau timestamp int. (4) `loadContactDetails`/`loadPaymentHistory`/`resolveActiveConversation` (3.6) adalah bagian `InboxController` dan dibangun di T6; T5 hanya menyediakan `GhlConversationAnchorService::find/findOrCreate/syncIdentityFromLiveData`, `GoHighLevelApiService::getContact`, dan `GhlParserService::contactFromApi`. |
| G41 | T5 | 03.3 | `GoHighLevelApiService::redactSensitive`, `safeBodyPreview`, dan `apiKeyFingerprint` dibuat `public` agar dapat diuji. Pool request memakai konfigurasi timeout/versi yang sama tanpa retry (kecuali bahwa `getReceipts` memakai `timeout(8)`), gagal → dilewati + peringatan. `GhlParserService` didaftarkan `scoped` (memo email per request). |

### Revisi SDD yang diterapkan langsung (V12, aturan 3.10)

| Berkas | Bagian yang diubah |
|---|---|
| `T5-ghl/03-ghl-integration.md` | 3.2 (default `conversations_version`, catatan V12 menggantikan catatan fakta lama) |
| `T5-ghl/SDD.md` | "Yang dibangun", daftar tes, aturan |
| `00-pendahuluan.md`, `cara-menjalankan-sdd-0.1.md` | D12 (diperbaiki) |

## Celah SDD — T6 (tahap 1)

| # | Fitur | Butir | Celah / asumsi agen |
|---|---|---|---|
| V13 | T6 | pembagian tahap | Pemilik: "mulai T6 sekarang". Agen membagi T6 menjadi tahap 1 (dibangun: Conversations tiga kolom dengan data GHL, polling, star/read/status, render email aman, image proxy, `ConversationThreadFormatter`) dan tahap 2 (ditunda: composer, toolbar AI, eskalasi, tab AI Case, `table-filter`) karena tahap 2 bergantung pada endpoint T7/T9 yang belum ada. SDD T6 dan rencana 11 direvisi. |
| G42 | T6 | 08.3 | (1) Membuka percakapan **menandainya sudah dibaca** (SDD hanya menyebut `is_read` pada respons). (2) Rute `star`/`read`/`status`/`messages` menerima id GHL (atau id lokal numerik) dan **membuat anchor bila belum ada** dengan mengambil percakapan dari GHL; GHL gagal → 502 (JSON `{success:false,…}` pada polling thread, selain itu pesan galat). (3) `GhlThreadLoader` menelan galat halaman sehingga polling thread yang GHL-nya gagal setelah anchor ada menghasilkan daftar kosong, bukan 502. (4) Label filter (Semua, Belum dibaca, Berbintang, Terbaru (24 jam), Menunggu agent, Menunggu customer, Ada draf AI, Selesai) dan label status (Menunggu review, Dibalas, Selesai) ditentukan agen. (5) Badge jumlah belum dibaca di judul daftar (cache 30 s, hanya halaman penuh). (6) Filter lokal me-refresh tiap anchor dari GHL satu per satu (sampai 15 panggilan per halaman, sesuai SDD); GHL gagal → data anchor. |
| G43 | T6 | 08.6 | Aturan sanitasi `EmailBodyRenderer` yang tidak dirinci SDD: atribut diizinkan per tag (`a`: href/title; `img`: src/alt/title/width/height; `td/th`: colspan/rowspan/align), **semua `style`, `class`, `id` dibuang**; tautan hanya `http(s)`, `mailto`, `tel`, `#`, `//` (selain itu href dibuang) dan memakai `target=_blank rel="noopener noreferrer nofollow"`; gambar `data:` hanya `image/png|jpeg|gif|webp` base64, `cid:` dibiarkan, path relatif dibuang; komentar/instruksi pemrosesan (Outlook) dibuang; tag `head` ikut dibuang. Isi diiframe `srcdoc` dengan `sandbox="allow-same-origin allow-popups allow-popups-to-escape-sandbox"` (tanpa `allow-scripts`; `allow-same-origin` perlu agar gambar proxy membawa cookie sesi dan agar tinggi iframe dapat disesuaikan) ditambah CSP `default-src 'none'` di dokumen `srcdoc`. `formatEmailHtmlForSending` (untuk kirim) ditunda ke T7. |
| G44 | T6 | 08.7 | Image proxy: `PublicHostResolver` (dapat diganti pada tes) menolak host tanpa IPv4 atau dengan satu pun IP privat/reserved; koneksi dipin ke IP pertama (`CURLOPT_RESOLVE`); **redirect tidak diikuti** (agar tidak lompat ke host internal); skema selain http/https ditolak; respons diberi `Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; sandbox` (SVG tidak dapat menjalankan skrip). Rute proxy memakai izin `inbox` dan tidak diberi `nostore.json` (agar cache publik 7 hari berlaku). `PreventJsonResponseCaching` memberi `Vary` pada semua respons inbox, bukan hanya JSON. |
| G45 | T0/T6 | tes | `tests/TestCase.php` kini menjalankan `Http::preventStrayRequests()` dan mengosongkan `ghl.api_key`/`ghl.location_id` pada setiap tes, sehingga suite tidak pernah memanggil jaringan nyata maupun memakai key GHL asli dari `.env`. Tes GHL memanggil `configureGhl()` sendiri. |
| G46 | T6/T4 | 02.7 | `InboxController` T4 (bingkai) diganti implementasi sebenarnya; rute `inbox.*` kini grup `permission:inbox` + `nostore.json`. Kerangka panel T4 dipertahankan (`#inboxApp`, `#conversationListPanel`, `#threadPanel`, `#infoPanel`, `#aiPanelBody`); CSS < 1200 px berubah dari menumpuk menjadi **satu panel per layar** (`data-view`). `Paginator::useBootstrapFive()` dipasang di `AppServiceProvider` (paginasi filter lokal). |

## Revisi pemilik setelah T6 tahap 1 (V14): kolom kiri Conversations

| # | Perubahan | Catatan |
|---|---|---|
| V14 | (1) Tambah **rail ikon** di paling kiri halaman Conversations seperti sidebar ikon GHL; ikon pertama = **pencarian**, dan kolom pencarian dipindahkan ke sana. (2) **4 tab** di atas daftar: Unread, All, Recent, Starred; di bawahnya fitur **Select all**. (3) **Badge kanal/email dihapus** dari baris percakapan | Menggantikan dropdown filter (8 filter) dan pencarian yang selalu tampak di header daftar. |

| # | Fitur | Butir | Celah / asumsi agen |
|---|---|---|---|
| G47 | T6 | 08.3 | (1) Ikon rail selain pencarian belum ada (permintaan: "yang pertama buat icon search saja"). Mengeklik ikon membuka/menutup kolom pencarian di atas daftar (bukan popover), terbuka otomatis bila ada `q`. Di < 1200 px rail menjadi baris ikon di atas daftar. (2) Default tab = **All** (urutan tab: Unread, All, Recent, Starred seperti permintaan). (3) **"Recent" diartikan percakapan GHL dalam 24 jam terakhir (live)**, bukan filter lokal anchor seperti SDD lama (yang hanya memuat percakapan yang pernah disentuh agen); batas 24 jam diterapkan pada halaman yang dimuat (GHL mengurut terbaru dulu), dan "Muat lebih banyak" tetap jalan. (4) Filter `waiting_agent`, `waiting_customer`, `ai_draft`, `closed` tidak punya tab tetapi tetap bekerja lewat `?filter=`. (5) Badge kanal dihapus dari tampilan; `channel_label` tetap di data. Badge "Draf AI" dan bintang dipertahankan. (6) Badge jumlah belum dibaca pindah ke tab Unread. |
| G48 | T6 | 08.3 | "Select all" membutuhkan aksi: ditambahkan checkbox per baris, checkbox Select all (setengah-terpilih bila sebagian), dan aksi massal **tandai dibaca, tandai belum dibaca, beri bintang, hapus bintang** lewat `POST /inbox/bulk` (maks 50 id unik; anchor dibuat lazy dari GHL; hanya flag yang diminta yang diubah; respons `{updated, failed}`). Tidak ada aksi hapus. Setelah aksi massal halaman **dimuat ulang** (polling tetap tidak pernah reload). Bila perlu aksi lain (mis. ubah status massal), itu keputusan berikutnya. |

### Revisi SDD yang diterapkan langsung (V14, aturan 3.10)

| Berkas | Bagian yang diubah |
|---|---|
| `T6-inbox-antarmuka/08-antarmuka-dan-operasional.md` | 8.3 (rail ikon, urutan kolom kiri, filter/tab, Select all, `inbox.bulk`, tanpa badge kanal) |
| `T4-kerangka-antarmuka/02-kerangka-antarmuka.md` | 02.2 (kelas `inbox-rail*`), 02.7 (bingkai rail + tiga kolom) |

## Revisi pemilik setelah V14 (V15): pencarian di rail, tab ikon, waktu dan badge baris

| # | Perubahan | Catatan |
|---|---|---|
| V15 | (1) Kolom pencarian **bukan di kolom conversations**, melainkan milik ikon search pada rail; dikeluarkan dari kolom daftar. (2) **Tab berupa ikon**; badge jumlah ada di ikon dengan format **K** seperti GHL (`1.2K`, bukan `1216`). (3) Pada baris percakapan, **badge ada di samping waktu** dan waktu berformat **`12:49 AM`**, bukan `49 minutes` | Menggantikan V14 bagian pencarian di header daftar dan tab bertulis. |

| # | Fitur | Butir | Celah / asumsi agen |
|---|---|---|---|
| G49 | T6 | 08.3 | (1) Pencarian = **flyout** yang mengambang di sebelah kanan rail (di < 1200 px di bawah baris ikon), bukan kolom yang menempel di daftar; tertutup oleh klik di luar, Esc, atau klik ikon; saat ada `q` ikon tersorot dan flyout berisi tautan "Hapus pencarian" (bentuk flyout vs popover/panel geser adalah tafsiran agen, tidak ada referensi visual GHL di repo). (2) Ikon tab: Unread `bx-envelope`, All `bx-conversation`, Recent `bx-time-five`, Starred `bx-star` (pilihan agen dari Boxicons). (3) **Hanya tab Unread yang berbadge** (jumlah belum dibaca dari GHL, cache 30 s); All/Recent/Starred belum berbadge karena butuh hitungan tambahan (mis. `total` GHL untuk All, jumlah anchor berbintang) dan pemilik belum menentukannya; struktur `badges` per tab sudah ada sehingga mudah ditambah. (4) Format ringkas: <1000 apa adanya; ≥1000 `x.yK` (satu desimal, **dipotong** bukan dibulatkan: 1999 → `1.9K`, 1000 → `1K`); ≥1 juta `x.yM`; angka penuh di tooltip. Dipakai juga untuk badge jumlah pada baris percakapan. |
| G50 | T6 | 08.3 | **Format waktu baris** meniru GHL menurut tafsiran agen: hari ini `g:i A` (`12:49 AM`), hari lain di tahun berjalan `M j` (`Aug 14`), tahun lain `M j, Y`. Tidak ada kata "Yesterday"/nama hari (belum ada referensi). Label dari server memakai `config('app.timezone')` (cadangan tanpa JS); **browser menulis ulang dalam zona waktu lokal pengguna** (`inbox-time.js`, sejalan dengan jam di navbar, T4 02.10), termasuk baris dari polling. `last_activity_human` tetap ada di data tetapi tidak ditampilkan. Pembanding polling mengabaikan teks dan `title` elemen `<time>` agar penulisan ulang browser tidak dianggap perubahan. |
| G51 | T6 | 08.3 | Badge jumlah belum dibaca per baris dipindah ke samping waktu di kanan atas; baris meta di bawah cuplikan hanya muncul bila ada "Draf AI" atau bintang. Percakapan belum dibaca tanpa jumlah dari GHL (anchor lokal menandai belum dibaca) menampilkan titik kecil sebagai pengganti angka. |

### Revisi SDD yang diterapkan langsung (V15, aturan 3.10)

| Berkas | Bagian yang diubah |
|---|---|
| `T6-inbox-antarmuka/08-antarmuka-dan-operasional.md` | 8.3 (pencarian di rail, tab ikon + badge K, tata letak dan format waktu baris, data item) |
| `T4-kerangka-antarmuka/02-kerangka-antarmuka.md` | 02.2 (`inbox-flyout`), 02.7 (rail dengan flyout) |

## Revisi pemilik setelah V15 (V16): rail sebagai sidebar dan keterangan tab

| # | Perubahan | Catatan |
|---|---|---|
| V16 | (1) Kolom berisi ikon search harus **seperti sidebar yang dapat dibuka dan ditutup**, bukan kotak mengambang: bila dibuka, sidebarnya terbuka (melebar) berisi pencarian dan dapat ditutup; **tanda panah ada tepat di tengah-tengah**. (2) Di **bawah ikon-ikon tab** ditulis teks keterangan (Unread, dll.) | Menggantikan flyout V15 (G49 butir 1). |

| # | Fitur | Butir | Celah / asumsi agen |
|---|---|---|---|
| G52 | T6 | 08.3 | (1) "Tengah-tengah" ditafsirkan **tengah vertikal pada tepi kanan rail** (tombol bulat kecil yang menumpang ke kolom sebelahnya); di layar < 1200 px (rail menjadi baris ikon) panah berada di tengah horizontal tepi bawah. (2) Lebar panel terbuka 300 px (nilai acuan); kolom daftar/thread/profil menyempit mengikuti grid, tidak ada animasi lebar. (3) Ikon search **dan** tombol panah sama-sama membuka/menutup panel; pilihan diingat di `localStorage` (`inbox:rail-open`) dan panel terbuka otomatis bila ada `q`. (4) Panel hanya berisi pencarian; tempat ikon lain di strip ikon dan isi panelnya menyusul. (5) Esc/klik di luar **tidak** menutup panel (bukan lagi flyout). |
| G53 | T6 | 08.3 | Teks keterangan tab ditulis di bawah ikon dengan huruf kecil (±11 px); badge jumlah dipindah dari sudut anchor ke **ikon** (di atas ikon). Nama tab tetap juga ada di `title`/`aria-label`. |

### Revisi SDD yang diterapkan langsung (V16, aturan 3.10)

| Berkas | Bagian yang diubah |
|---|---|
| `T6-inbox-antarmuka/08-antarmuka-dan-operasional.md` | 8.3 (rail sebagai sidebar yang dapat dibuka, tombol panah, tab dengan teks) |
| `T4-kerangka-antarmuka/02-kerangka-antarmuka.md` | 02.2 (`inbox-rail-icons/-panel/-handle`), 02.7 |

## Revisi pemilik setelah V16 (V17): pencarian kembali menjadi bar di kolom daftar

| # | Perubahan | Catatan |
|---|---|---|
| V17 | (1) Pencarian **tidak lagi kolom/sidebar terpisah**: ikonnya langsung berupa **search bar** (ikon di dalam bar, placeholder "cari nama, email, dll", **tanpa tombol Cari**); setelah diisi dan **Enter**, hasil langsung muncul di kolom conversations. (2) **Teks di bawah bar** (nama tab: Unread, All, Recent, Starred) dibuat **tebal dan sedikit lebih besar** | Menggantikan rail ikon, panel pencarian, dan tombol panah (V14 butir rail, V15 flyout, V16 sidebar buka/tutup). |

| # | Fitur | Butir | Celah / asumsi agen |
|---|---|---|---|
| G54 | T6 | 08.3 | (1) Bar pencarian di **paling atas kolom daftar**, di atas tab (posisi mengikuti pola GHL; tidak ada referensi visual di repo). (2) Placeholder "Cari nama, email, atau telepon" (permintaan menyebut "cari nama, email dll"). (3) Enter mengirim form GET biasa (satu kolom isian = pengiriman implisit, tanpa tombol), jadi halaman dimuat ulang dengan hasil pencarian di kolom daftar; bukan pembaruan AJAX tanpa muat ulang. Bila "langsung muncul" berarti tanpa muat ulang halaman, itu keputusan lanjutan. (4) Tombol "×" kecil di dalam bar muncul hanya saat ada kata kunci, untuk menghapus pencarian (bukan tombol Cari; ditambahkan agen). (5) Teks nama tab: 0,8 rem (±12,8 px) dan tebal (700), naik dari 0,7 rem; tafsiran "teks di bawah bar" = nama tab di bawah ikon. (6) Semua kode rail dihapus (HTML, CSS, JS, tes): `#inboxRail`, panel, tombol panah, `data-rail`, `inbox:rail-open`, `--inbox-rail-width`; grid kembali 320 px, fleksibel, 340 px. |

### Revisi SDD yang diterapkan langsung (V17, aturan 3.10)

| Berkas | Bagian yang diubah |
|---|---|
| `T6-inbox-antarmuka/08-antarmuka-dan-operasional.md` | 8.3 (bar pencarian di atas daftar menggantikan rail; teks tab tebal dan lebih besar) |
| `T4-kerangka-antarmuka/02-kerangka-antarmuka.md` | 02.2 (kelas rail dihapus), 02.7 (bingkai tiga kolom lagi) |

## Revisi pemilik setelah V17 (V18): sidebar ikon kembali, isinya langsung search bar

| # | Perubahan | Catatan |
|---|---|---|
| V18 | Pemilik meluruskan V17: pencarian **tetap di sidebar sebelah kiri** (kolom tersendiri, tidak digabung ke kolom conversations). Bedanya dengan V16: **saat sidebar dibuka isinya langsung search bar** (placeholder, tanpa tombol Cari, Enter mencari, hasil di kolom conversations), dan **sudut bar tidak terlalu bulat, asal tidak siku** | Mengembalikan sidebar buka/tutup + tombol panah di tengah (V16) dan membatalkan penggabungan bar ke kolom daftar (V17 butir 1). Teks tab tebal dan lebih besar (V17 butir 2) tetap berlaku. |

| # | Fitur | Butir | Celah / asumsi agen |
|---|---|---|---|
| G55 | T6 | 08.3 | (1) Seluruh mekanisme V16 kembali: strip ikon 56 px, ikon search dan tombol panah (bulat, tengah vertikal tepi kanan) membuka/menutup, melebar ke 300 px, diingat di `localStorage`, terbuka bila ada `q`, di < 1200 px baris ikon dengan panel di bawahnya. (2) Panel sekarang **hanya berisi bar pencarian** (judul "Cari", tombol Cari, dan tautan "Hapus pencarian" dihapus); penghapus pencarian diganti "×" kecil di dalam bar. (3) Radius bar `.5rem` (±8 px): "tidak terlalu bulat, asal tidak siku" ditafsirkan sebagai sudut membulat sedang; angka tepatnya tebakan agen dan mudah diubah di satu aturan CSS. (4) Daftar (kolom conversations) tidak lagi memuat form pencarian; headernya hanya tab dan Select all. |

### Revisi SDD yang diterapkan langsung (V18, aturan 3.10)

| Berkas | Bagian yang diubah |
|---|---|
| `T6-inbox-antarmuka/08-antarmuka-dan-operasional.md` | 8.3 (sidebar ikon kolom tersendiri berisi bar pencarian, radius sedang) |
| `T4-kerangka-antarmuka/02-kerangka-antarmuka.md` | 02.2 (kelas `inbox-rail*` kembali), 02.7 |

## Revisi pemilik setelah V18 (V19): panel pencarian meniru GHL

| # | Perubahan | Catatan |
|---|---|---|
| V19 | Pemilik menempelkan spesifikasi tertulis "Recreate GoHighLevel Conversation Search Panel" (merujuk dua screenshot yang **tidak ikut terlampir**): hanya panel pencarian dan interaksinya; placeholder "Cari nama, email, atau nomor telepon"; hasil muncul **di bawah input dalam panel**; ada keadaan kosong; ada cara kembali ke sidebar sebelumnya; input auto-fokus; jangan mendesain ulang halaman | Menggantikan perilaku V18 "Enter menampilkan hasil di kolom conversations" untuk panel (pencarian lewat URL `?q=` tetap menyaring daftar). |

| # | Fitur | Butir | Celah / asumsi agen |
|---|---|---|---|
| G56 | T6 | 08.3 | (1) **Screenshot referensi tidak terlihat oleh agen**; kemiripan visual (lebar panel, jarak, tinggi input) hanya mengikuti deskripsi tertulis dan desain sidebar yang sudah ada (strip ikon 56 px, ikon search di kotak biru muda, pembatas vertikal, panel putih, input bersudut sedang dengan fokus biru halus). Perlu dibandingkan manual dengan screenshot. (2) **Sidebar asli GHL yang disebut spesifikasi (tombol New Conversation dan Import, kolom pencarian bawaan, My Inbox: All / Assigned to me / Followed by me / Team inbox / Internal chat, Views: Create view, C360) tidak ada di aplikasi ini** dan **tidak ditambahkan**: spesifikasi melarang mendesain ulang, dan itu fitur besar tersendiri (butuh data GHL: assignee, follower, view). Daftar percakapan kita tetap kolom dengan tab Unread/All/Recent/Starred. Bila Anda ingin sidebar itu dibangun, itu tugas terpisah. (3) Pencarian panel memakai **pencarian percakapan GHL** (nama/email/telepon kontak yang punya percakapan); kontak tanpa percakapan tidak ditemukan. (4) Cari otomatis saat mengetik (jeda 300 ms, minimal 2 karakter) dan saat Enter, tanpa muat ulang; hasil maksimum 20 (limit halaman GHL), tanpa paginasi. (5) Cara kembali: ikon search, tombol panah, atau Esc; tidak ada tombol "kembali" tambahan agar tidak menambah komponen. (6) Input auto-fokus saat panel dibuka (sudah ada dari V16). |

### Revisi SDD yang diterapkan langsung (V19, aturan 3.10)

| Berkas | Bagian yang diubah |
|---|---|
| `T6-inbox-antarmuka/08-antarmuka-dan-operasional.md` | 8.3 (placeholder, hasil di dalam panel, keadaan kosong, `inbox.search`, cara kembali) |

## Revisi pemilik setelah V19 (V20): mode pencarian menggantikan kolom daftar

| # | Perubahan | Catatan |
|---|---|---|
| V20 | Pemilik: saat search diklik, **tab hilang** dan panel pencarian **menyatu dengan strip ikon** (satu blok di kiri), bukan kolom terpisah di samping daftar | Menggantikan V18 (sidebar melebar 300 px sementara daftar tetap tampil). |

| # | Fitur | Butir | Celah / asumsi agen |
|---|---|---|---|
| G57 | T6 | 08.3 | (1) Mode pencarian menyembunyikan seluruh kolom daftar (tab, Select all, baris) dan melebarkan rail menjadi 376 px (56 px ikon + panel); grid menjadi rail, thread, profil. (2) Sidebar selalu mulai tertutup; penyimpanan `localStorage` dihapus. (3) Pencarian lewat URL `?q=` tetap menyaring daftar saat mode tertutup. (4) Lebar 376 px tebakan agen karena screenshot tidak terlihat. |

## Revisi pemilik setelah V20 (V21): sidebar kiri melebar seperti sidebar utama

| # | Perubahan | Catatan |
|---|---|---|
| V21 | Pemilik: perilakunya seperti logo di sidebar utama (terbuka: ikon + teks; tertutup: hanya ikon). | **Membatalkan V20 (G57)**: kolom daftar dan tab tidak lagi disembunyikan; rail melebar 56 px ke 300 px dan di dalamnya bar pencarian + hasil. Kembali ke perilaku V18/V19. |

## Revisi pemilik setelah V21 (V22): mengikuti screenshot layout GHL

| # | Perubahan | Catatan |
|---|---|---|
| V22 | Pemilik menaruh `public/img/layout-halaman-conversations.png`. Di GHL, sidebar kiri terbuka secara default dan berisi bar Search; panah kecil di tengah tepi kanannya menutupnya. Daftar (Unread/All/Recent/Starred, Select all) di kolom sebelahnya. | Sidebar sekarang terbuka by default; dropdown hasil dan endpoint `inbox.search` (V19, G56) **dibatalkan**: Enter memfilter kolom conversations (V16). Tombol New conversation, Import, My inbox, Views di screenshot belum dibangun (G56 butir 2 tetap). |

| V23 | Pemilik: ikon ganda di sidebar kiri. Terbuka kini hanya bar Search (ikon di dalam bar), 220 px; strip ikon hanya tampil saat tertutup. | Mengoreksi V22. |

## Revisi pemilik setelah V23 (V24): menu Eskalasi tanpa dropdown

| # | Perubahan | Catatan |
|---|---|---|
| V24 | Pemilik: di sidebar hanya **Eskalasi** tanpa dropdown; konfigurasi template eskalasi dibuka dari dalam halaman Eskalasi | Menggantikan sebagian V11 (submenu Kasus/Template). Rute tidak berubah. Tombol "Template Eskalasi" di halaman Eskalasi (hanya dengan `manage ai center`) dan "Kembali ke Eskalasi" di halaman template. Tafsiran agen atas "dibuat dibawah itu saja": halaman daftar eskalasi menjadi tujuan menu tunggal itu; bila yang dimaksud posisi lain di sidebar, beri tahu. SDD T4 (02.5, 02.6, 02.8, SDD.md) dan T9 (07) disesuaikan. |

## Revisi pemilik setelah V24 (V25): Eskalasi di sidebar kiri Conversations

| # | Perubahan | Catatan |
|---|---|---|
| V25 | Pemilik: menu daftar eskalasi di sidebar kiri halaman Conversations, sama seperti Search | Tertutup: ikon `bx-error-circle` di bawah ikon search; terbuka: baris "Eskalasi" (ikon + teks) di bawah bar pencarian, keduanya menautkan ke `escalations.index`; hanya terlihat dengan izin `manage escalations`. Tafsiran agen: entri berupa **tautan ke halaman daftar eskalasi**, bukan daftar yang dimuat di dalam panel (belum ada data kasus sebelum T9). Menu "Eskalasi" di sidebar utama (V24) **tetap ada**; hapus bila hanya ingin lewat sidebar Conversations. |

## Revisi pemilik setelah V25 (V26): Daftar Eskalasi dengan dropdown template

| # | Perubahan | Catatan |
|---|---|---|
| V26 | Pemilik: (1) teks entri tidak terlalu tebal; (2) namanya **Daftar Eskalasi**, berupa dropdown yang isinya nama template konfigurasi eskalasi | Teks `font-weight: 400`. Dropdown (`<details>`, tanpa JS) di sidebar kiri Conversations berisi `Escalation` yang `enabled`, urut `sort_order` lalu nama; tiap butir menaut ke `escalations.index?type={key}`; kosong → "Belum ada template eskalasi.". Hanya dengan izin `manage escalations`. **Catatan agen:** halaman daftar eskalasi belum menyaring menurut `type` (itu isi T9); saat ini tautan membuka daftar yang sama. Ikon saat tertutup berlabel "Daftar Eskalasi". Mengganti nama entri V25. |

## Revisi pemilik setelah V26 (V27): menu Inbox dan jarak

| # | Perubahan | Catatan |
|---|---|---|
| V27 | Pemilik: (1) jarak atas-bawah antar menu sidebar kiri lebih lega; (2) menu ketiga **Inbox** di antara Search dan Daftar Eskalasi, isinya conversation (daftar percakapan) yang sekarang | Urutan: Search, Inbox, Daftar Eskalasi. Inbox = halaman ini sendiri (menaut ke `inbox.index`, tersorot aktif; kolom daftar dengan tab adalah isinya); ikon `bx-envelope` saat tertutup. Terlihat untuk semua pengguna inbox (tanpa izin eskalasi). Tafsiran agen: karena daftar percakapan sudah tampil di kolom sebelahnya, Inbox belum mengganti isi kolom; bila ingin Daftar Eskalasi mengganti isi kolom daftar saat dipilih (Inbox ↔ Eskalasi), itu revisi berikutnya. Jarak: gap menu .4rem, padding baris .65rem, jarak dari bar 1.25rem. |

| V28 | Pemilik: teks menu sidebar kiri jangan terlalu besar; jarak tidak stabil | Teks `.875rem` (sub-menu `.8125rem`), tinggi baris sama (`min-height 2.25rem`, sub `2rem`), jarak antar baris tetap `.25rem`, jarak dari bar `1rem`. Penyebab jarak tidak stabil: aturan jarak ganda yang saling menimpa (`.inbox-rail-sub`, `.inbox-rail-icons`) dan ukuran huruf yang mengikuti induk; semuanya digabung jadi satu blok. |

### Penyelarasan SDD sampai V28 (aturan 3.10)

Pemilik meminta SDD disempurnakan sampai tahap ini. Tambalan bertahap V16–V28 sempat meninggalkan teks yang saling bertentangan, jadi bagian sidebar ditulis ulang sebagai satu uraian bersih.

| Berkas | Bagian yang diubah |
|---|---|
| `T6-inbox-antarmuka/08-antarmuka-dan-operasional.md` | 8.3 ditulis ulang utuh (sidebar kiri terbuka/tertutup, bar pencarian, menu Inbox, dropdown Daftar Eskalasi, panah, ukuran dan jarak, perilaku < 1200 px); tabel menu (baris Eskalasi) dan catatan V11 (diganti V24) |
| `T6-inbox-antarmuka/SDD.md` | catatan ringkas revisi V13–V28 |
| `T4-kerangka-antarmuka/02-kerangka-antarmuka.md` | 02.2 (kelas rail: 220/56 px, `inbox-rail-links/link/group/sub`), 02.5 (menu Eskalasi tunggal), 02.7 (rail dan kolom daftar tanpa kolom pencarian) |
| `T4-kerangka-antarmuka/SDD.md`, `T9-eskalasi/07-escalation.md` | Eskalasi tanpa submenu; template lewat tombol (V24) |

Belum tercermin di SDD karena belum diputuskan: isi kolom daftar saat "Daftar Eskalasi" dipilih (T9), penyaringan `?type=` (T9), tombol New conversation/Import/My inbox/Views GHL (G56 butir 2), dan tampilan < 1200 px yang belum diuji di peramban.

| V29 | Pemilik: jangan memakai font bold, yang biasa saja | **Membatalkan "tebal" dari V17.** Nama tab 400, nama percakapan 400 (belum dibaca 500), subjek pesan, label profil, dan badge tab 500, tag `strong`/`b` di halaman 500. Tafsiran agen: "bold" berlaku untuk seluruh halaman Conversations, bukan hanya sidebar kiri; menu sidebar utama (judul grup, menu aktif) belum diubah. Perbedaan baris belum dibaca kini tinggal berat 500, titik/badge jumlah. |

## Revisi pemilik setelah V29 (V30): judul kolom Inbox dan filter

| # | Perubahan | Catatan |
|---|---|---|
| V30 | Pemilik: kolom sidebar selesai; lanjut ke kolom Inbox (daftar percakapan). Di atas tab ada **nama kolom** dan di kanannya **filter** | Judul "Inbox" + tombol filter (dropdown). Isi filter adalah **tafsiran agen**: memakai filter lokal yang sudah didukung layanan daftar (Menunggu agent, Menunggu customer, Draf AI, Ditutup) karena screenshot GHL hanya menunjukkan ikon filter dan urut tanpa isinya; tidak ada pengurutan. Bila ingin isi lain (mis. menurut assignee, tag, tanggal), sebutkan. Filter lokal hanya mencakup percakapan yang sudah dibuka/disinkron (anchor lokal), bukan seluruh percakapan GHL. |

### Penyelarasan SDD sampai V30 (aturan 3.10)

Pemilik meminta revisi SDD disesuaikan dengan perbaikan yang sudah ada sampai tahap ini. Permintaan menyebut "T5", tetapi tidak ada revisi yang menyentuh T5 (GHL); **tafsiran agen: yang dimaksud T6** (Inbox/Conversations), seperti permintaan serupa sebelum V28.

| Berkas | Bagian yang diubah |
|---|---|
| `T6-inbox-antarmuka/SDD.md` | catatan revisi V13–V28 menjadi V13–V30; menyebut judul "Inbox" + filter (V30) dan tanpa huruf tebal (V29) |
| `T6-inbox-antarmuka/08-antarmuka-dan-operasional.md` | paragraf "Filter daftar, tab, dan Select all": filter `waiting_agent`/`waiting_customer`/`ai_draft`/`closed` kini dipilih lewat tombol filter di judul kolom (sebelumnya tertulis "tidak punya tab" tanpa menyebut jalur UI-nya) |
| `T4-kerangka-antarmuka/02-kerangka-antarmuka.md` | 02.7: rentang V18–V30 dan kolom (a) memuat judul + filter |

Tidak ada perubahan kode. Belum tercermin di SDD karena belum diputuskan: isi filter lain (assignee, tag, tanggal) dan pengurutan (V30), serta butir yang sudah tercatat di penyelarasan V28.

## Revisi pemilik setelah V30 (V31): urutkan daftar percakapan

| # | Revisi pemilik | Keputusan / tafsiran agen |
|---|---|---|
| V31 | Pemilik: di header kolom kiri tambahkan fitur urutkan dengan ikon; saat diklik muncul 4 pilihan: Latest - All Messages, Oldest - All Messages, Latest - Manual Messages, Oldest - Manual Messages | Tombol urutkan (ikon `bx-sort`) di kanan tombol filter; parameter URL `sort` (`latest_all` default, `oldest_all`, `latest_manual`, `oldest_manual`). Dipetakan ke `sortBy`/`sort` pada `/conversations/search` GHL: `last_message_date` (All Messages) dan `last_manual_message_date` (Manual Messages), `desc`/`asc`. **Tafsiran agen, perlu diperiksa pemilik:** (1) nama parameter GHL di atas ditulis dari pengetahuan agen tentang API GHL, belum diuji ke GHL sungguhan; (2) "Manual Messages" ditafsirkan sebagai pesan terakhir yang ditulis orang (bukan otomatis/bot); (3) **hanya tab All dan Unread yang dapat diurutkan**: Recent (24 jam terakhir, terbaru dulu menurut definisinya) dan filter lokal (dibaca dari tabel anchor) mengabaikan `sort`, tombol dinonaktifkan di sana. Bila ingin urutan juga berlaku di tab lain, sebutkan; (4) kursor halaman berikutnya untuk urutan Manual memakai `lastManualMessageDate` baris terakhir (cadangan `dateUpdated`), juga belum diuji ke GHL. |

## Revisi pemilik setelah V31 (V32): baris percakapan mengikuti gambar kolom kiri GHL

| # | Revisi pemilik | Keputusan / tafsiran agen |
|---|---|---|
| V32 | Pemilik menambah `public/img/kolom-kiri-inbox.png`: buat layout sama dengan gambar. Detail: (1) ikon email bila percakapan itu email; (2) ikon bintang di bawah badge pesan; (3) pesan `text-truncate` berakhiran "..." bila melewati lebar | (1) Amplop kecil di sudut avatar hanya untuk kanal email (`channelSlug() === 'email'`); (2) bintang di kanan baris cuplikan (tepat di bawah badge), garis bila belum berbintang dan penuh bila berbintang, **hanya penanda, belum dapat diklik**; (3) cuplikan dipotong "…" lewat `text-truncate` + `min-width: 0` pada rantai flex. Ikut berubah mengikuti gambar (tafsiran agen): avatar **dua inisial** dengan warna lembut per nama, badge jumlah **persegi membulat** (bukan pil; titik tetap bulat), baris dibuka bergaris primer tipis dan antarbaris bergaris pemisah. **Tidak diikuti dari gambar:** nama tebal (V29 tetap: biasa, 500 bila belum dibaca) dan bilah "20 selected + tombol Actions" (toolbar saat ini: Select all + ikon aksi massal; bila ingin diganti jadi tombol Actions dropdown, sebutkan), judul kolom "Team inbox" (tetap "Inbox"), ikon filter berupa garis (tetap `bx-filter-alt`). Tes lama "unread badge sits right beside the time" diperbarui (tanpa `rounded-pill`). |

## Revisi pemilik setelah V32 (V33): bintang baris berfungsi dan toolbar Actions

| # | Revisi pemilik | Keputusan / tafsiran agen |
|---|---|---|
| V33 | Pemilik: (1) pastikan ikon bintang di list conversation berfungsi; (2) bagian Select all sesuai gambar: saat select all tampil "20 selected", di kanannya tombol dropdown Actions berisi a) Mark as read b) Mark as unread c) Add star d) Remove star e) Delete conversations, ikon di kiri dan teks di kanan, tampil ketika tombol Actions diklik | (1) Bintang baris dapat diklik (`PUT inbox.star`, tanpa memuat ulang dan tanpa membuka percakapan; `inbox-row-star.js`). Ia berada di dalam tautan baris (HTML tidak ideal untuk kontrol di dalam tautan); dibuat `role="button"` + `tabindex` + `aria-pressed`, dan klik dihentikan agar tidak membuka percakapan. (2) Toolbar: "Select all" menjadi "N selected" untuk pilihan semua **maupun sebagian**; tombol biru "Actions" dengan lima butir (ikon kiri, teks kanan; pemisah sebelum Delete). Ikon pilihan agen: `bx-envelope-open`, `bx-envelope`, `bx-star`, `bxs-star`, `bx-trash`. **Perubahan SDD:** G48/08.3 sebelumnya menyatakan "Tidak ada aksi hapus"; kini ada aksi `delete`. |
| V33-a | **Keputusan agen yang perlu ditinjau pemilik (penghapusan bersifat permanen):** | (i) `delete` memanggil `DELETE /conversations/{id}` GHL (`GoHighLevelApiService::deleteConversation`) **di akun GHL sungguhan**; nama endpoint dan scope `conversations.write` pada API key belum diuji. (ii) Setelah GHL menghapus, **anchor lokal juga dihapus dan cascade menghapus pesan lokal, draf, analisis, kasus percakapan, eksekusi workflow, dan kasus eskalasi** percakapan itu (FK `cascadeOnDelete`); data eskalasi/AI Log tidak dipertahankan. Alternatif bila itu tidak diinginkan: tolak penghapusan percakapan yang punya kasus eskalasi, atau tahan anchor dan sembunyikan dari daftar lokal. (iii) **Siapa saja ber-izin `inbox` (termasuk agent) dapat menghapus**; tidak ada izin khusus. Bila hanya developer/admin yang boleh, sebutkan. (iv) Selalu ada dialog konfirmasi (SweetAlert2; cadangan `window.confirm` bila CDN gagal). (v) 404 dari GHL dianggap sudah terhapus; kegagalan lain membiarkan kedua sisi utuh (dihitung `failed`). Tes memakai `Http::fake` saja, tidak ada panggilan ke GHL. |

## Revisi pemilik setelah V33 (V34): animasi loading bintang dan nama "Tanpa nama" di Starred

| # | Revisi pemilik | Keputusan / tafsiran agen |
|---|---|---|
| V34 | Pemilik: (1) buat animasi loading ketika ikon bintang diklik maupun dihapus; (2) ketika membuka Starred namanya malah menjadi "Tanpa Nama" | (1) Ikon bintang menjadi spinner (`bx-loader-alt bx-spin`) selama `PUT inbox.star` berjalan, lalu kembali ke bintang penuh/garis; gagal → kembali ke keadaan semula. "Dihapus" ditafsirkan sebagai menghapus bintang (toggle dari penuh ke garis); animasi **tidak** dibuat untuk aksi massal Add/Remove star (halaman dimuat ulang, tombol Actions memudar). (2) **Sebab (analisis agen dari kode, belum dilihat di GHL sungguhan):** filter lokal (Starred dkk.) me-refresh tiap anchor lewat `GET /conversations/{id}`, dan respons itu tidak memuat nama/email/telepon kontak (berbeda dengan `/conversations/search`); `liveOrAnchorData` memakai data langsung itu dan mengabaikan nama yang tersimpan di anchor. Anchor yang dibuat dari bintang/aksi massal (`resolveAnchor`) juga lahir tanpa nama karena respons yang sama. **Perbaikan:** nilai kosong dari GHL diganti nilai anchor (nilai langsung tetap menang); anchor tanpa nama/email diisi sekali dari kontak GHL saat daftar dimuat (memulihkan data yang sudah terlanjur kosong, ongkos: satu permintaan kontak per anchor kosong, hanya sekali); `resolveAnchor` mengisi anchor baru dari kontak. Asumsi: respons `GET /conversations/{id}` memang tanpa nama (sesuai gejala yang Anda lihat). Fake pada tes lama (`ghlRow` memuat nama di endpoint tunggal) lebih ramah daripada GHL asli. |

## Revisi pemilik setelah V34 (V35): skeleton saat berpindah tab

| # | Revisi pemilik | Keputusan / tafsiran agen |
|---|---|---|
| V35 | Pemilik: untuk setiap perpindahan tab buat animasi skeleton screen agar tidak terlihat seperti reload | Perpindahan tab tidak lagi memuat ulang halaman: daftar diganti skeleton 7 baris (min. 250 ms), halaman tujuan diambil lewat `fetch`, lalu hanya daftar, tab, tombol filter/urutkan, form pencarian, dan URL polling yang diganti; URL diperbarui lewat `pushState` (`public/js/inbox-tabs.js`). **Tafsiran agen:** (1) **item menu filter dan urutkan ikut** memakai mekanisme yang sama (yang diminta hanya "tab", tetapi bila dibiarkan memuat ulang akan terasa tidak konsisten); (2) server tidak diubah: halaman tab diambil sebagai HTML penuh dan diambil bagiannya di browser (lebih berat dari endpoint khusus, tetapi tanpa kontrak baru); (3) "Muat lebih banyak" dan pagination lokal tetap tautan biasa; (4) tombol Kembali ke entri tab memuat ulang halaman biasa (state `conversation:null` ditangani `inbox-navigation.js`); (5) kegagalan apa pun → muat halaman biasa; (6) polling berhenti selama peralihan dan membuang jawaban untuk tab yang sudah ditinggalkan. |

## Revisi pemilik setelah V35 (V36): Starred tanpa reload dan ikon urutkan tanpa border

| # | Revisi pemilik | Keputusan / tafsiran agen |
|---|---|---|
| V36 | Pemilik: (1) di tab Starred, ketika bintang dihilangkan percakapan masih ada di daftar; maunya setelah loading selesai langsung hilang tanpa reload; (2) jangan ada border pada ikon urutkan ketika di tab Starred | (1) Setelah `PUT inbox.star` berhasil dan hasilnya tidak berbintang, bila tab aktif Starred baris memudar dan menciut lalu dibuang (`inbox-row-star.js`); daftar kosong → "Belum ada percakapan." Tafsiran agen: berlaku juga untuk bintang di **header thread** (event `inbox:star-changed`), agar baris dan header tidak berselisih. Polling membuang jawaban yang dimulai sebelum penghapusan (`data-list-version`). Aksi massal "Remove star" tetap memuat ulang halaman (menampilkan daftar baru). (2) **Sebab (analisis agen dari CSS Bootstrap, belum dilihat di peramban):** tombol urutkan `disabled` di tab Starred; `.btn` polos Bootstrap tidak mengisi variabel warna garis tepi keadaan disabled/hover/terbuka sehingga jatuh ke `currentcolor` dan tergambar. **Perbaikan:** `border: 0` pada tombol filter dan urutkan (bukan hanya urutkan, karena sebabnya sama). |

## Tindak lanjut V36 (V37): baris Starred tetap ada dan bintang tetap menyala setelah dilepas

| # | Laporan pemilik | Keputusan / tafsiran agen |
|---|---|---|
| V37 | Pemilik: baris masih harus reload dulu baru hilang dari Starred, dan setelah klik hapus bintang ikon bintangnya tetap menyala | **Tidak direproduksi (server tidak berjalan di lingkungan agen); penyebab belum terbukti.** Dari kode: (a) URL aset tanpa versi (`asset('js/...')`), sehingga peramban dapat memakai salinan lama; `inbox-navigation.js` (yang kini memberi tahu daftar saat bintang header dilepas) lama tidak berubah sehingga paling mungkin tertahan, dan gejalanya persis laporan; (b) bintang kosong berubah kuning saat hover, jadi tampak "menyala" selama kursor masih di atasnya; (c) kegagalan permintaan bintang mengembalikan ikon secara senyap. **Perbaikan:** URL aset inbox dan `app.css` diberi `?v=<waktu berkas>`; hover bintang tidak lagi kuning (kuning = berbintang saja); kegagalan kini menampilkan toast dan `console.error`. Bila masih terjadi, perlu: bintang mana yang diklik (di baris atau di header thread) dan pesan galat di konsol peramban. |

### Penyelarasan SDD sampai V37: kolom daftar (kiri) selesai (aturan 3.10)

Pemilik menyatakan kolom kiri sudah mantap dan meminta SDD T6 diselaraskan sebelum lanjut ke kolom tengah (percakapan). Revisi V31–V37 sempat membuat 08.3 menjadi satu paragraf panjang berisi tambalan; bagian kolom daftar disusun ulang menjadi sub-bagian tanpa mengubah isi keputusan.

| Berkas | Bagian yang diubah |
|---|---|
| `T6-inbox-antarmuka/08-antarmuka-dan-operasional.md` | 8.3: "Kolom daftar (a), dari atas ke bawah" (judul/filter/urutkan, tab, toolbar, baris), "Filter daftar, tab, dan data item" (+ `is_email`), "Aksi massal dan hapus", "Bintang di baris", "Nama pada filter lokal"; atribut `#inboxApp` (`sort`, `data-list-loading`, `data-list-version`); paragraf "Aset" (`?v=`); kontrak `GET /inbox` (parameter `sort`, halaman tab HTML); polling dan navigasi; 08.12 butir 10–14 |
| `T6-inbox-antarmuka/SDD.md` | catatan revisi V13–V37; "Yang dibangun" (`GhlInboxListService`, `inbox-selection|row-star|tabs|time.js`); "Selesai bila" (butir 10–14); "Tes yang harus ada" (kolom daftar) |
| `T5-ghl/03-ghl-integration.md` | tabel endpoint: parameter pencarian T6, `getConversation` tanpa kontak, baris `deleteConversation`; catatan refresh anchor (V34) |
| `T4-kerangka-antarmuka/02-kerangka-antarmuka.md` | 02.7: kolom (a) memuat filter, urutkan, "N selected" + Actions (V30–V33) |
| `11-rencana-implementasi.md` | T6: `GhlInboxListService` dan skrip kolom daftar |

Tidak ada perubahan kode. **Belum diputuskan / belum tercermin sebagai keputusan final** (butir terbuka sebelum atau saat T6 dianggap selesai): (1) isi filter lain (assignee, tag, tanggal) dan urutan untuk tab selain All/Unread; (2) penghapusan percakapan: izin khusus hapus, nasib kasus eskalasi lokal (cascade, V33-a), dan endpoint/scope GHL yang belum diuji ke GHL sungguhan; (3) nama parameter urutan GHL (`sortBy`/`sort`, V31) belum diuji; (4) sebab laporan V37 (baris Starred tetap/ikon menyala) tidak terbukti; (5) animasi pada aksi massal Add/Remove star; (6) tampilan < 1200 px belum diuji di peramban; (7) tombol New conversation/Import/My inbox/Views GHL (G56 butir 2); (8) tes lama `the old filter dropdown is gone` (`assertDontSee('Filter percakapan')`) bertentangan dengan `aria-label` tombol filter V30; belum diubah. Berikutnya: kolom tengah (`#threadPanel`).

## Kolom tengah (V38): thread seperti GHL dan skeleton berurutan

| # | Permintaan pemilik | Keputusan / tafsiran agen |
|---|---|---|
| V38 | Layout kolom tengah seperti `public/img/kolom-tengah-inbox.png`; skeleton harus berurutan seperti struktur chat terbuka, bukan hanya garis di atas | Header kontak (avatar inisial, nama, status, bintang, amplop); pemisah hari (Today/Yesterday/tanggal); kartu pesan (bar subjek + panah buka/tutup, avatar, pengirim, cuplikan terpotong "…", waktu); composer berbentuk baris (ikon kanal, kolom, kirim; tetap nonaktif sampai tahap 2). **Hanya pesan terakhir terbuka**, isi lengkap tetap lewat penyaringan lama (iframe `sandbox`). Skeleton mengikuti urutan itu. **Tidak dibuat (tidak ada fungsinya):** ikon telepon/assign, balas, titik tiga, ekspansi layar penuh, pemisah "New". Pemisah hari tidak muncul untuk pesan hasil polling. Pilihan status tetap ada di header (fungsi lama). Waktu kartu memakai zona waktu aplikasi (belum zona lokal peramban seperti daftar). |

| V39 | Header thread: hanya nama, tiga ikon (bintang, hapus, baca/belum dibaca), tanpa dropdown status | Email/telepon dan dropdown status dihapus dari header (nama cadangan email/telepon tetap dipakai bila nama kosong). Hapus memakai ulang `inbox.bulk` + dialog konfirmasi; ikon baca/belum dibaca berganti sesuai status. **Akibat:** pengubahan status percakapan (menunggu review/dibalas/selesai) tidak lagi ada di UI; rute `PUT inbox.status` dan handler JS tetap ada tetapi tak terpakai. Perlu keputusan pemilik: status diubah otomatis oleh sistem (tahap 2/T7) atau dikembalikan ke UI di tempat lain. |

| V40 | Pemilik: klik daftar/percakapan tidak otomatis menjadi read seperti GHL | Penyebab: status baca hanya disimpan di anchor lokal; GHL tidak diberi tahu, sehingga tab Unread, badge jumlah, dan GHL tetap menganggap belum dibaca. **Keputusan:** membuka percakapan menyetel dibaca lokal **dan** mengirim `unreadCount: 0` ke GHL (`PUT /conversations/{id}`); baca/belum dibaca manual dan massal ikut (0/1). GHL gagal → flag lokal tetap, log peringatan. Badge tab Unread berkurang langsung di peramban. **Belum terbukti:** apakah `PUT /conversations/{id}` GHL menerima `unreadCount` dengan API key ini (belum diuji; periksa `storage/logs` bila baris tetap belum dibaca di GHL). **Batasan yang sudah ada:** bendera lokal menang atas hitungan GHL, jadi pesan masuk baru pada percakapan yang sudah pernah dibuka belum otomatis menandainya belum dibaca. "Sudah balas → read" menunggu composer tahap 2. |

| V41 | Pemilik: "bagian thread conversation masih bermasalah, tolong di-fix" (tanpa rincian gejala) | Tidak ada log galat dan server tidak berjalan di lingkungan agen, jadi gejala tidak direproduksi. Dari tinjauan kode V38–V40 ditemukan dan diperbaiki tiga cacat nyata: (1) kartu pesan (`overflow:hidden`) di kolom flex bisa **mengecil/terhimpit** alih-alih menggulir bila pesan banyak (`flex-shrink:0`); (2) thread **tidak berada di pesan terakhir** karena iframe isi pesan baru selesai dimuat setelah gulir ke bawah (kini thread mengikuti ±4 detik atau sampai agent menggulir); (3) avatar thread memakai gaya dasar **tebal dan biru** (melanggar aturan tanpa huruf tebal V29). Bila masih bermasalah, perlu gejala konkret (mis. tangkapan layar, pesan galat konsol F12, atau langkah yang memicunya). |

| V42 | Pemilik: membuka thread dari daftar selalu "max execution time 30 seconds" | **Penyebab (dari kode, belum diukur):** pembukaan thread menjalankan semua panggilan GHL berurutan dalam satu permintaan (percakapan, PUT baca V40, sampai 50 halaman pesan, kontak, transaksi + pesanan + detail + receipt), tiap panggilan dapat memakan `GHL_TIMEOUT` (10 dtk) × percobaan ulang. **Keputusan:** (1) profil (kontak + pembayaran) dipindah ke `GET /inbox/{id}/profile` yang dimuat setelah thread tampil; (2) pesan saat dibuka dibatasi 3 halaman terbaru (300 pesan); (3) sinkron baca ke GHL setelah respons. **Tidak** memakai `set_time_limit` besar karena hanya menutupi masalah. **Trade-off:** panel profil muncul belakangan; pesan lebih lama dari 300 belum tampil. **Belum terbukti:** bahwa ini cukup bila GHL sendiri lambat (>10 dtk per panggilan); periksa `storage/logs` untuk "GHL ... failed" dan pertimbangkan menurunkan `GHL_TIMEOUT`/`GHL_RETRY_TIMES` di `.env`. |

| V43 | Pemilik: pada subjek ada ikon perbesar (klik → modal besar) dan panah; klik area kartu (tidak hanya panah) harus membuka/menutup isi, mengikuti `buble-message.png` | Ikon perbesar membuka modal Bootstrap besar berisi salinan pesan (tidak mengubah kartu). **Seluruh header kartu** (bar subjek dan baris pengirim) menjadi area klik; pengecualian tautan, ikon perbesar, dan teks yang sedang diseleksi. Baris "To:" ditampilkan saat kartu terbuka (data `Message::to`). **Tidak dibuat:** ikon balas, titik tiga, dropdown penerima, tombol Reply (tahap 2). Isi kartu di luar header (isi pesan terbuka) tidak melipat saat diklik, agar tautan dan seleksi di isi email tetap normal. |

| V44 | Pemilik: (1) nama kadang "Tanpa Nama" di kolom tengah; (2) nama customer di thread tampil email; (3) thread harus sama dengan GHL | (1) **Regresi V42:** panel profil dipindah sehingga nama tidak lagi diisi dari kontak saat membuka; kini diisi sekali saat buka bila kosong. (2) Pengirim pesan customer yang hanya beralamat email kini memakai nama kontak. (3) Penyebab yang bisa dipastikan dari kode: email diambil **satu per satu berurutan** (lambat, memicu batas 30 dtk) → kini dalam satu pool; batas halaman dinaikkan 3 → 5. **Belum terbukti/diputuskan:** perbedaan lain dengan GHL. Kandidat: email yang gagal/tanpa isi **dibuang** (keputusan T5 03.5 + tes lama; saya tidak mengubahnya tanpa persetujuan pemilik); pesan SMS/panggilan/aktivitas ditampilkan seperti email; pesan lebih lama dari 500 tidak tampil. **Perlu dari pemilik:** contoh percakapan yang berbeda (apa yang ada di GHL tetapi tidak di sistem: pesan hilang, urutan, isi, atau jenis pesan) dan apakah email tanpa isi sebaiknya tetap tampil sebagai placeholder. |

| V45 | Pemilik: "coba cek kenapa pesan-pesan yang lain tidak muncul" | Server/GHL tidak dapat dijangkau dari lingkungan agen (tanpa `.env`, tanpa log), jadi penyebab diperiksa dari kode. **Penyebab terkuat (cacat nyata):** isi email diambil lewat pool tanpa batas (sampai 100 sekaligus per halaman) dan tanpa percobaan ulang; GHL membatasi lonjakan permintaan (429), email yang gagal dicatat null lalu **pesannya dibuang diam-diam** (hanya log warning). V44 memperparah karena kini semua email satu halaman dipool. **Perbaikan:** pool dipecah per 10; email tanpa jawaban tidak lagi dianggap gagal melainkan diambil ulang sendirian dengan percobaan ulang/penantian 429 (`GhlParserService::preloadEmails`). **Penyebab lain yang masih mungkin dan belum diubah:** email benar-benar tanpa isi dibuang (keputusan T5 03.5), pesan >500 terbaru tidak dimuat, entri non-email tampil sebagai email. **Cara memastikan di mesin Anda:** buka satu percakapan yang berbeda, lalu cari di `storage/logs/laravel.log` baris `GHL email could not be loaded`, `GHL email has no body; message skipped`, `GHL getEmailsById skipped a failed response` (menyebut status), dan `GHL thread reached the page limit`; kirim barisnya agar penyebab pastinya terlihat. |

| V46 | Pemilik: "perbaiki thread pesan itu, tidak semua pesannya berhasil diambil" | Keputusan pemilik menggantikan perilaku "email tanpa isi dibuang" (T5 03.5) **khusus untuk thread inbox**: email yang gagal/tanpa isi tetap ditampilkan sebagai kartu placeholder, dan thread memberi tahu bila tidak lengkap (halaman pesan gagal, email tak terbaca, atau batas 5 halaman) dengan tombol Coba lagi. Perilaku lama dipertahankan untuk jalur lain (parser default, AI T7) sehingga tes `an email without a body is treated as failed` tidak berubah. **Belum terbukti** apa penyebab di data pemilik; pemberitahuan kini menampilkan jumlah email tak terbaca dan log memuat statusnya (`GHL getEmailsById skipped a failed response`, `GHL email has no body; message kept as a placeholder`). **Perlu diperbarui (T5 03.5):** catatan hidrasi mengenai email tanpa isi. |

| V47 | Pemilik: dengan tangkapan layar GHL (`contoh-thread-conversation.png`), sebagian pesan tidak terambil sehingga percakapan tidak mirip GHL | Dari lingkungan agen GHL tidak dapat dijangkau dan tangkapan layar hanya menunjukkan hasil akhir di GHL (dua kartu email, satu dari Dom Ricci dan satu dari customer, riwayat kutipan tampil di dalam isi), bukan data mentah API; **penyebab hilangnya pesan tidak dapat ditentukan dari gambar**. Menebak lagi akan mengulang V44–V46, jadi ditambahkan alat pemeriksa `php artisan ghl:thread-report {id}` yang menampilkan, per entri yang dikembalikan GHL, apa yang dilakukan inbox (tampil / placeholder / tidak tampil) tanpa mencetak isi pesan. **Perlu dari pemilik:** jalankan perintah itu pada percakapan yang berbeda (mis. Kenton Day) dan kirim keluarannya; dari situ terlihat apakah (a) GHL tidak mengembalikan entri itu (kurang dari yang tampil di GHL), (b) entri ada tetapi `NOT SHOWN`, atau (c) halaman berikutnya tidak terbaca. **Perbedaan tampilan yang terlihat di gambar dan belum diubah:** GHL menampilkan alamat email pengirim (bukan nama kontak) pada email masuk dan menampilkan riwayat kutipan langsung di isi pesan, sedangkan inbox memakai nama kontak (V44) dan menyembunyikan riwayat di balik "Tampilkan riwayat sebelumnya". |

| V48 | Pemilik: pesan sudah terambil tetapi area gulir (scrollable) sangat kecil | Tidak direproduksi; dugaan terkuat dari kode: tinggi iframe isi pesan diukur dengan `scrollHeight` (tidak pernah di bawah tinggi iframe) hanya saat load, sehingga bila isi bertambah tinggi sesudahnya (gambar/font) atau pengukuran terjadi sebelum dokumen siap, iframe tertinggal pendek dan isinya menggulir di dalam kotak kecil. **Perbaikan:** ukur dari kotak elemen akar, ikuti dengan `ResizeObserver` + ukur ulang berkala, matikan scrollbar iframe. **Belum terbukti:** bila yang kecil adalah area lain (mis. seluruh kolom thread atau area di modal), perlu tangkapan layar yang menunjukkan bagian mana. |

| V49 | Pemilik: (1) riwayat kutipan dapat ditutup juga; (2) normalisasi isi pesan tanpa white space berlebih dan tanpa mengubah tampilan; (3) gambar yang ditampilkan/dilampirkan harus muncul, bukan "Lampiran 1 2 3", versi besar, klik membuka tanpa mengunduh | (1) Label mengikuti keadaan + tombol tutup di ujung riwayat. (2) Normalisasi konservatif: hanya blok kosong, rangkaian `<br>`, `&nbsp;` berulang, dan baris kosong di tepi; isi, tautan, gambar tidak diubah. (3) Lampiran gambar tampil besar lewat proxy bertanda tangan dan dibuka di penampil modal (bukan unduhan); proxy kini mengikuti ≤ 3 redirect yang diperiksa per lompatan dan mengenali gambar `octet-stream` dari byte awal (dugaan penyebab gambar tak muncul sebelumnya: storage GHL sering mengalihkan, dan redirect ditolak); lampiran berupa objek `{url,name,type}` yang sebelumnya dibuang kini terbaca. **Tidak diubah:** gambar inline `cid:` tetap tidak tampil (tes lama menjaga `cid:` apa adanya; tanpa URL tidak dapat diambil); SVG tetap ditolak (keamanan). **Belum terbukti** bahwa penyebab gambar tidak muncul di data pemilik adalah redirect/objek lampiran; bila masih ada yang kosong, kirim contoh (apakah gambar inline atau lampiran, dan URL tanpa token) atau jalankan `ghl:thread-report`. Lampiran non-gambar membuka tab baru (dapat terunduh bila server GHL mengirimnya sebagai unduhan; tidak dapat diubah dari sini). |

| V50 | Pemilik: kolom kiri belum sinkron dengan GHL; "Muat lebih banyak" tidak boleh reload dan mengganggu pesan yang sedang dibuka | Baca/bintang/waktu daftar mengikuti GHL (aturan di 08.3), bintang dikirim balik ke GHL; muat lebih banyak lewat fetch + append. **Belum terbukti:** apakah field `starred` dan `PUT {starred}` benar di API GHL pemilik (bila tidak, hanya log peringatan; bintang lokal tetap). Selisih daftar lain (mis. filter/urutan/jumlah) belum diperiksa: kirim contoh baris yang beda. |

| V51 | Pemilik: daftar di sistem berhenti di 30 Nov sedangkan GHL sudah sampai hari ini; lalu "tidak perlu cron, manfaatkan API-nya, datanya real-time dari API" | Cron `ghl:sync-conversations` yang sempat dibuat **dihapus** atas permintaan pemilik. Daftar dibaca langsung dari API GHL pada tiap muat dan lewat polling; urutan terbaru kini dikirim eksplisit (`sortBy=last_message_date&sort=desc`, dugaan penyebab daftar tertinggal, **belum terbukti**); kursor muat-lebih-banyak memakai `lastMessageDate` (V50). API GHL bersifat tanya-jawab (bukan dorongan): "real time" berarti polling; dorongan sungguhan hanya lewat webhook GHL (belum dibangun, keputusan terbuka). |

| V52 | Pemilik: daftar percakapan di sistem tertunda dan tidak menampilkan pesan terbaru otomatis dibanding GHL | Penyebab yang ditemukan di kode: polling daftar (7 dtk) hanya mengganti isi baris yang sudah ada dan menyisipkan baris baru, tetapi **tidak memindahkan** baris yang naik ke atas karena pesan baru; percakapan lama yang mendapat pesan tetap di posisi lama (dan jam/pratinjau berubah di tempat), sehingga urutan berbeda dari GHL. Kini baris dipindahkan ke urutan jawaban GHL (`inbox-polling.js`). **Belum terbukti** itu satu-satunya sebab; bila baris baru yang benar-benar tidak muncul, buka konsol browser dan tab Network pada permintaan `/inbox?...` tiap 7 dtk lalu kirim hasilnya. |

| V53 | Pemilik: fokus kolom kiri; daftar masih tidak sinkron dengan GHL; audit dulu, perbaiki setelah celah ditemukan | **Audit (kode, tanpa akses data GHL pemilik):** alur daftar = `InboxController::index` → `GhlInboxListService::ghlList` → `GET /conversations/search` (langsung, tanpa cache; header no-store). Celah yang terbukti dari kode: (a) polling hanya mengganti/menyisipkan baris, tidak memindahkan (V52) dan **tidak menghapus** baris yang sudah keluar dari jawaban GHL (mis. dihapus, atau tab Unread setelah dibaca di GHL) → kini dihapus bila berada di jendela yang dipoll; (b) kursor muat-lebih-banyak memakai `dateUpdated` bukan tanggal urutan (V50); (c) urutan bawaan tidak dikirim eksplisit (V51); (d) tab Starred/Recent/Waiting/Closed/AI Draft membaca tabel lokal (anchor), bukan GHL, sehingga **tidak akan pernah sama** dengan GHL untuk tab itu (Starred hanya berisi yang diberi bintang di sini; Recent hanya 24 jam dari halaman pertama); (e) tab Unread menyembunyikan baris yang dibaca agen setelah aktivitas terakhir. **Tidak dapat dibuktikan dari kode:** apa yang sebenarnya dikembalikan GHL (field tanggal, urutan, `total`). Untuk itu ditambah `php artisan ghl:list-report` (mencetak baris pertama dari GHL beserta waktu yang diturunkan; tanpa isi pesan). **Keputusan terbuka untuk pemilik:** apakah tab Starred/Recent dipindah ke filter bawaan GHL (`status=starred`/`recents`)? Jalankan perintah itu dan kirim keluarannya beserta tab mana yang berbeda. |

| V54 | Pemilik: yang dimaksud adalah urutan pesan yang masuk di daftar, tidak terkait starred | Urutan baris pada halaman kini dipaksa mengikuti waktu yang ditampilkan (pesan terbaru di atas; "terlama" kebalikannya; tanpa waktu di akhir; waktu sama mempertahankan urutan GHL), apa pun urutan jawaban pencarian GHL. Batas: hanya dalam halaman yang diambil (20 baris); bila GHL mengirim percakapan terbaru di halaman berikutnya, pengurutan lokal tidak dapat memperbaikinya. **Belum terbukti** bahwa urutan jawaban GHL yang salah; bila masih berbeda, jalankan `php artisan ghl:list-report` dan kirim keluarannya. |

| V55 | Pemilik: (1) pesan yang belum dibalas/ditandai read: badge jangan hilang dan posisi tetap; (2) bila sudah dibalas hilang dari Unread, bukan turun; (3) daftar masih mentok 30 Nov | (1) **Membuka percakapan tidak lagi menandai read** (membalik V40; keputusan pemilik). Read hanya lewat tanda read agen (dikirim ke GHL) atau balasan. (2) Status belum dibaca = GHL `unreadCount > 0` **dan** pesan terakhir bukan `outbound` (`lastMessageDirection`); percakapan yang sudah dibalas dihitung terbaca sehingga keluar dari tab Unread (dan baris dihapus oleh polling, V53). (3) **Dugaan penyebab (belum terbukti):** bila daftar yang dilihat adalah tab Unread, flag baca lokal agen (hasil buka otomatis dahulu) menyembunyikan baris yang di GHL masih belum dibaca, sehingga yang tampil paling atas tampak 30 Nov. Kini flag lokal tidak lagi menyembunyikan; GHL yang menentukan, dan anchor disinkronkan dari GHL saat percakapan dibuka. Tab All tidak pernah disaring menurut baca, jadi bila 30 Nov muncul di tab All penyebabnya lain: kirim tab yang dilihat dan hasil Network (lihat V53). **Catatan:** tanda read agen bergantung `PUT /conversations/{id}` `unreadCount` yang belum terverifikasi di GHL pemilik; bila GHL menolaknya, baris akan kembali belum dibaca pada polling berikutnya (tercatat di log). |

| V56 | Pemilik: daftar kini sesuai GHL; perbaiki tahap T5 terlebih dahulu karena berhubungan dengan GHL | Tafsiran: **revisi spesifikasi T5 (`03-ghl-integration.md`, `T5/SDD.md`) agar sama dengan perilaku yang kini terbukti dan sudah dikode** (V31–V55); tidak ada perubahan kode. Diubah: tabel endpoint (fakta terverifikasi dari `ghl:list-report`: bentuk baris, epoch ms, `total` maks 10000; `PUT` membawa `unreadCount` dan `starred`), 3.4 (urutan eksplisit, urutan menurut waktu tampil, kursor `lastMessageDate`, status baca ditentukan GHL, bintang), 3.5 (prioritas `lastActivityAt`, `starred`, `lastMessageDirection`, lampiran objek, pool 10 id + ambil ulang tunggal, placeholder email gagal untuk inbox), 3.6 (`syncReadFromLiveData`, buka tidak menandai read). **Belum diaudit:** 3.7 (pembayaran) dan 3.8 (pengiriman) — tidak disentuh T6; bila yang dimaksud pemilik memperbaiki hal lain di T5 (mis. kode pengiriman/pembayaran), sebutkan. |

| V57 | Pemilik: error max execution 30 detik menyebalkan; buka chat jangan menampilkan semua, melainkan sedikit demi sedikit seperti on-scroll dengan skeleton saat giliran memuat | Buka thread = 8 entri terbaru (1 panggilan GHL); pesan lama dimuat saat menggulir ke atas lewat `GET /inbox/{id}/older?before=` dengan skeleton dan posisi gulir terjaga; polling hanya 1 halaman. Alasan angka 8: beban utama adalah hidrasi email per entri, jadi potongan kecil membuat pembukaan cepat; ubah `THREAD_CHUNK` bila perlu. Batas: satu entri GHL dapat berisi beberapa email sehingga jumlah gelembung bisa lebih dari 8; urutan pesan lama bergantung pada kursor `lastMessageId` GHL (dipakai sejak T5). **Belum diuji** ke GHL sungguhan dan di browser (gulir/IntersectionObserver). Tes lama "membuka dengan halaman terbaru" dan "halaman yang tak dijawab GHL" diubah menyesuaikan. |

| V58 | Pemilik: gunakan Server-Sent Events atau WebSockets, bukan seperti yang dibuat ini | **Tafsiran agen (tidak dikonfirmasi):** "ini" = polling berkala untuk pembaruan real-time daftar dan thread. Dipilih **SSE** (tanpa dependensi baru; WebSockets/Reverb butuh paket baru dan proses terpisah sehingga menunggu persetujuan). Endpoint `/inbox/stream` + klien `EventSource` dengan cadangan polling; rincian di T6/08.3. **Batas yang harus diketahui:** (1) GHL tidak mendorong data, server tetap bertanya ke GHL tiap 4 dtk per koneksi (beban GHL per pengguna terbuka; limit rate perlu dipantau) — real-time murni butuh webhook GHL; (2) `php artisan serve` tidak cocok (satu permintaan sekali waktu) sehingga stream otomatis dimatikan di sana dan polling dipakai; (3) tidak diuji ke server sungguhan/browser. Bila yang dimaksud pemilik adalah pemuatan pesan lama saat menggulir (V57), sebutkan: itu juga bisa diganti. |

| V59 | Pemilik: animasi skeleton saling menimpa dengan yang sudah ada | Penyebab dari CSS (belum dilihat di browser): `.thread-older` adalah item flex pada kolom `#threadMessages` dengan tinggi minimum 1px dan boleh menyusut, sehingga kartu skeleton meluap ke atas pesan di bawahnya. Kini `.thread-older` tidak menyusut (`flex-shrink: 0`), menyusun kartunya dalam kolom dengan jarak, dan kartunya tidak menyusut. Tes menjaga aturan CSS-nya. Bila masih menumpuk, kirim tangkapan layar dan ukuran jendela. |

| V60 | Pemilik: saat membuka lampiran muncul `{"error":"Authentication required. Please provide a valid token.","error_code":"unauthenticated"}` | Penyebab (diperkirakan dari kode, bentuk pesan bukan milik aplikasi): lampiran non-gambar dibuka langsung ke URL GHL di tab baru, padahal URL itu butuh token GHL yang tidak dimiliki browser (gambar sudah lewat proxy yang menambahkan token, V49). Kini lampiran non-gambar dibuka lewat `GET /inbox/attachment` (URL bertanda tangan; server mengambil dengan token GHL, hanya untuk host GHL, tiap lompatan redirect diperiksa seperti proxy gambar, maks 25 MB). PDF dibuka di browser; tipe lain diunduh (`Content-Disposition: attachment`, tidak pernah menyajikan HTML/SVG dari alamat kita). Gagal diambil → 404. **Belum terbukti** URL lampiran Anda memang host GHL; bila error yang sama tetap muncul, kirim host URL lampiran (tanpa token) dan baris log "Email image refused/could not be fetched". |

| V61 | Pemilik: tampilkan gambar seperti tadi (besar), tetapi diklik langsung mengunduh | Membalik keputusan V49 (klik = buka di penampil, tanpa unduh) atas permintaan pemilik: gambar tetap besar di kartu; klik = unduh lewat `/inbox/attachment?download=1` (token GHL ditambahkan server; ini juga mengatasi "Authentication required" bila URL gambar butuh token). Penampil modal beserta JS/CSS-nya dihapus. **Belum diuji** ke GHL/browser; atribut `download` HTML hanya berlaku bila respons berasal dari asal yang sama (benar di sini) dan tetap bergantung pada `Content-Disposition` server. |

| V62 | Pemilik: hasil unduhan gambar tidak berbentuk gambar | Penyebab yang paling mungkin (dari kode): URL lampiran GHL sering tanpa ekstensi sehingga berkas terunduh tanpa ekstensi dan tidak dikenali sebagai gambar; tipe yang dilaporkan juga bisa `application/octet-stream`. Kini unduhan mendapat ekstensi dari tipe sebenarnya (png/jpg/gif/webp/bmp/avif/pdf/zip/txt/csv) dan tipe `octet-stream` dikenali dari byte awal gambar. **Belum terbukti:** bila berkas tetap tidak dapat dibuka sebagai gambar, isinya bukan gambar (mis. halaman galat/JSON dari GHL): buka berkas itu dengan editor teks dan kirim 200 karakter pertama (tanpa data pribadi) beserta host URL lampirannya. |

| V63 | Pemilik: ganti lampiran pada thread menjadi "Lihat di GHL" disabled | Membalik V49, V60, V61, dan V62 untuk tampilan thread: pesan yang memiliki lampiran kini hanya menampilkan satu tombol `Lihat di GHL` (`<button disabled>`, ikon klip) di `.message-bubble-attachments`. Gambar besar, lencana nama berkas, tautan, dan unduhan dari thread **tidak ada lagi**. Tombol belum berfungsi (disabled) sampai ada keputusan tautan ke GHL. Rute `inbox.image-proxy` dan `/inbox/attachment` beserta CSS-nya **tidak dihapus** (tidak dipakai bubble; dibersihkan bila pemilik menyetujui). Tes lampiran diganti: memeriksa tombol disabled dan memastikan proxy, tautan lampiran, dan nama berkas tidak muncul. |

| V64 | Pemilik: kolom kanan T6 hanya 2 tab (Kontak, Pembayaran), semua item dapat disalin, mata uang tampil sebagai simbol | Tab "AI Case" dihapus dari `info-panel.blade.php`. Nama, perusahaan, email, telepon, alamat, zona waktu, sumber, tag, kolom kustom, serta produk, jumlah, tanggal, dan nomor receipt pada tab Pembayaran menjadi `<button class="copyable" data-copy>`; klik menyalin nilainya (`public/js/inbox-copy.js`, handler terdelegasi karena panel dimuat belakangan; cadangan `execCommand` bila bukan konteks aman; teks berubah hijau sesaat). `GhlPaymentService::formatPrice` memakai simbol (USD `$`, EUR `€`, GBP `£`, JPY `¥`, IDR `Rp`, AUD `A$`, CAD `CA$`, SGD `S$`, MYR `RM`, INR `₹`) tanpa spasi (`$49`); kode mata uang di luar daftar tetap tampil sebagai `KODE jumlah`. **Belum diuji** di browser/tes (PHP tidak ada di lingkungan penulis). |

| V65 | Pemilik: ikon eskalasi di header kolom tengah membuka modal berisi tombol eskalasi, bukan dropdown | Header thread (`thread.blade.php`) mendapat ikon `bx-error-circle` (`#threadEscalationButton`, setelah ikon baca/belum dibaca; hanya bila pengguna punya izin `manage escalations`). Klik membuka modal Bootstrap `#threadEscalationModal` (di `index.blade.php`, di luar HTML thread agar tidak ikut diganti saat berpindah percakapan) berjudul "Eskalasi". Isinya satu tombol (`btn btn-outline-primary`) per template `Escalation` yang `enabled` (urut `sort_order` lalu nama), menaut ke `escalations.index?type={key}`; bila tidak ada → teks "Belum ada eskalasi yang dikonfigurasi." Bukan dropdown. Tes `InboxPageTest` (tiga tes eskalasi) diubah. **Belum dijalankan/diuji** (PHP tidak ada di lingkungan penulis). |

| V66 | Pemilik: T7 (Pipeline Generate Reply) dan T8 (AI Center) tidak perlu; jadikan satu T7 berupa konfigurasi AI lewat `.env` seperti GHL | Folder `T7-pipeline-generate-reply` (05, 05a) dan `T8-ai-center` (06) **dihapus**; `T7-konfigurasi-ai/SDD.md` dibuat: `AI_PROVIDER`, `AI_API_KEY` (satu key menggantikan key per provider), `AI_BASE_URL`, `AI_MODEL`, `AI_TEMPERATURE`, `AI_MAX_TOKENS`, perintah `php artisan ai:check`. Nomor T8 dilewati agar T9–T12 tidak berubah. Dampak: tidak ada Generate Reply, AI tools, AI Center, rekomendasi eskalasi oleh AI; T6 tahap 2 hanya composer manual; T9 hanya butuh T3, T10 hanya butuh T9; 11, 00, cara-menjalankan, T1, T2, T3, T6 disesuaikan. **Belum dilakukan (butuh keputusan pemilik):** kode lama masih ada (`app/Services/AI*`, `config/ai.php` dengan variabel lama, `app/Services/AiCenter`, tabel T1 untuk kasus/draf/KB/`ai_logs`, `AiCostEstimator`/biaya AI di T10) dan akan dirapikan saat T7 dikerjakan atau lewat keputusan terpisah. Teks asli ada di riwayat git (commit sebelum V66). **Catatan keamanan:** contoh `.env` dari pemilik memuat API key sungguhan; key itu **tidak** ditulis ke dokumen mana pun dan sebaiknya dirotasi bila pernah dibagikan. |

| V67 | Pemilik: kerjakan T7; AI dipakai meringkas seluruh percakapan menjadi alasan dan detail masalah pada fitur eskalasi, dipicu tombol eskalasi di T6 | Dibangun: `AI_API_KEY` tunggal (`config/ai.php`, `AiProvider`, `.env.example`, helper tes), `EscalationSummaryService` + `EscalationSummaryController` + rute `inbox.escalation-summary` (`manage escalations`), `InboxConversationService::fullThread`, `php artisan ai:check`, `public/js/inbox-escalation.js`, modal `#threadEscalationModal` kini berisi tombol (bukan tautan) yang memanggil ringkasan. Keluaran: `reason`, `problem_details` (Inggris) + `reason_id`, `problem_details_id` (Indonesia), mengikuti kolom `escalation_cases`; tidak disimpan (penyimpanan = T9). Parameter AI opsional, embedding, dan `AiCostEstimator` **dibiarkan** di kode (tak terpakai) agar tes T3 tetap utuh. **Belum dijalankan/diuji** (PHP tidak ada di lingkungan penulis); belum dicoba ke GHL/Gemini sungguhan. |

| V68 | Pemilik: cukup enam variabel `AI_*` (`AI_PROVIDER`, `AI_API_KEY`, `AI_BASE_URL`, `AI_MODEL`, `AI_TEMPERATURE`, `AI_MAX_TOKENS`), tanpa variabel tambahan | `.env.example` hanya memuat enam variabel itu (model contoh `gemini-flash-latest`); `config/ai.php` hanya membaca enam itu lewat `env()`, sisanya (`enabled`, `timeout`, parameter opsional, embedding, analisis, KB) menjadi nilai tetap. `ai:check` tidak lagi menampilkan `AI_ENABLED`. `.env` pemilik **tidak diubah** oleh agen; key di contoh pemilik tidak ditulis ke berkas mana pun. |

| V69 | Pemilik: T9 diganti namanya menjadi T8 lalu langsung dieksekusi | Folder `T9-eskalasi` → `T8-eskalasi`, rujukan di 00, 11, cara-menjalankan, T4, T6, T7, T10 disesuaikan (T10 tetap T10; tidak ada T9). Dibangun tahap 1: template eskalasi (tim + prioritas + petunjuk AI), `EscalationConfirmController` (`inbox.escalation-confirm`, tombol "Buat kasus eskalasi" di modal T7), `EscalationCaseService` (aturan satu kasus belum selesai per percakapan+tim, status/prioritas/catatan/resolve/close, update ke customer lewat GHL), daftar + detail + aksi kasus, enum berlabel; rute eskalasi dirapikan (grup `escalations.*`, `escalation-summary` yang terdaftar dua kali dihapus satu). **Ditunda/dibatalkan:** lihat `T8-eskalasi/SDD.md` (email otomatis, teks WA/sheet, detail-json, SLA, refund stage, penugasan, REC; `escalate-dynamic`, precheck, `recordHumanEscalation`, AI Center → Escalations, hapus kasus). **Belum dijalankan/diuji** (PHP tidak ada di lingkungan penulis). |

| V70 | Pemilik: satu seed untuk masalah Billing (refund, cancel, dll.) | `database/seeders/BillingEscalationSeeder.php` (dipanggil `DatabaseSeeder`): template `Escalation` `key=billing`, tim `billing`, prioritas `high`, `ai_instructions` untuk refund, pembatalan, tagihan ganda, gagal bayar, dan sengketa (AI hanya melaporkan, tidak menyetujui refund). `firstOrCreate` per `key`: aman dijalankan ulang dan tidak menimpa edit admin. Tes `BillingEscalationSeederTest`. Jalankan sendiri: `php artisan db:seed --class=BillingEscalationSeeder`. **Belum dijalankan/diuji.** |

| V71 | Pemilik: (1) menu Eskalasi di sidebar hanya untuk mengonfigurasi template dan penanganannya; (2) daftar kasus ada di sidebar Conversations → Daftar Eskalasi dan dinamis mengikuti template; (3) di kelola kasus dan template yang diatur adalah template teks, bukan hanya petunjuk AI | (1) Sidebar Eskalasi → `escalations.types.index`, izin `manage escalations` + `manage ai center` (agent tidak melihat menunya; ini **tafsiran**: konfigurasi memang sudah developer-only). (2) Rail Conversations: butir dari template `enabled`, lencana kasus belum selesai, tautan `escalations.index?type={key}`; judul daftar memakai nama template. (3) Form template: daftar template teks (`templates[]`) + tiga template email, placeholder `{key}`/`[key]` (`EscalationTextRenderer`), dipakai di modal eskalasi, detail kasus, dan email ke customer (`escalations.notify`: diproses → `in_progress`, disetujui → `resolved`, ditolak → `closed`). Bagian ini mengambil kembali sebagian butir yang sebelumnya ditunda di T8 (V69). Tafsiran "penanganannya" = tim, prioritas, dan template email per langkah penanganan. T4 02 dan T6 08.3 direvisi. **Belum dijalankan/diuji.** |

| V72 | Pemilik: placeholder dibuat menu khusus yang dinamis; isinya AI Instruction, Deskripsi, Format, dan satu lagi untuk nilai bukan-AI (contoh signature nama agent) | Tabel `escalation_placeholders` + halaman `escalations.placeholders.*` (menu sidebar tersendiri "Placeholder", terpisah dari menu Eskalasi/template; izin `manage escalations` + `manage ai center`). Kolom: kunci, nama, deskripsi, **sumber** (`ai` = AI menulis sesuai AI Instruction; `system` = isian sistem, bukan AI: nama agent, customer, tim, prioritas, tanggal, tautan; `text` = teks/format, mis. signature, boleh memakai placeholder lain), AI Instruction, isian sistem, format (`{value}` = nilai asli). 14 placeholder bawaan tidak dapat dihapus/diubah kunci dan sumbernya. Placeholder AI kustom otomatis masuk prompt ringkasan (T7), nilainya disimpan di `escalation_cases.placeholder_values`. Nama sumber "Sistem (bukan AI)" dan "Teks / format" adalah **tafsiran** untuk "1 lagi yang saya tidak tahu namanya". **Belum dijalankan/diuji.** |

| V73 | Pemilik: halaman Placeholder berbentuk tabel (kunci, nama, aksi); tambah, lihat, edit, hapus semuanya lewat modal, tanpa halaman lain | Satu halaman `escalations.placeholders.index`; modal per baris dirender di server (`placeholderView-/Edit-/Delete-{key}`) plus `placeholderAddModal`. Placeholder bawaan tidak punya tombol Hapus. Bila validasi tambah gagal, modal tambah dibuka kembali; galat edit hanya tampil sebagai daftar galat (isian edit tidak dipulihkan). **Belum dijalankan/diuji.** |

| V74 | Pemilik: bagaimana placeholder nomor receipt mengambil receipt sesuai produk yang dimaksud customer | Tiga isian sistem baru (bukan AI): `receipt_number`, `purchase_date`, `payment_amount`, sehingga placeholder bawaan `{receipt_number}` dst. Sistem mencocokkan **produk hasil AI** (`product_name`) dengan produk pada riwayat pembayaran GHL kontak (`EscalationPaymentMatcher`: kata nama produk ≥ 3 huruf, skor ≥ 50%, seri → pembelian terbaru). Tidak cocok / tanpa produk → `-` (receipt tidak ditebak). Saat kasus dibuka, hasilnya disimpan (`receipt_number`; tanggal dan nominal di `placeholder_values`) agar tetap sama di detail kasus. **Belum dijalankan/diuji.** |

| V75 | Pemilik: buatkan seeder untuk `receipt_number`, `purchase_date`, `date_first_refund_request` | `EscalationPlaceholderSeeder` (dipanggil `DatabaseSeeder` sebelum `BillingEscalationSeeder`; `firstOrCreate`, tidak menimpa suntingan). `receipt_number` dan `purchase_date` = sumber Sistem (V74, bawaan). `date_first_refund_request` = sumber **AI** (tafsiran: tanggal pesan pertama customer meminta refund/batal, format `DD Mon YYYY`, kosong bila tidak ada), placeholder kustom yang dapat dihapus; nilainya masuk `placeholder_values` kasus. **Belum dijalankan/diuji.** |
| V76 | Pemilik: SDD v0.1 hapus T10; fokus menghubungkan GHL dan AI dalam satu sistem agar AI dapat mengelola dan meringkas percakapan | Folder `T10-dashboard-reports` (SDD + 08) **dihapus**; rujukan di 00, 11 (bagian T10, peta dependensi), ATURAN-EKSEKUSI, cara-menjalankan, T6/SDD, T7/SDD disesuaikan: tugas kini T0–T8 lalu T11 (deployment) dan T12 (verifikasi). Dampak: tidak ada Dashboard/Reports final dan metrik tanpa sumber (G28, D16) gugur; kriteria 08.12 butir 7 dihapus. **Tidak diubah:** `DashboardController` placeholder (T2/T4) dan rute `dashboard` tetap agar login berfungsi; menu Reports di sidebar muncul hanya bila rute ada. Teks asli ada di riwayat git. **Belum dilakukan (butuh keputusan):** apakah T11/T12 ikut dipertahankan. |
| V77 | Pemilik: gabungkan .md di luar folder T, buat satu berkas eksekusi dengan Superpowers, ubah folder T ke format SDD (spec, implementation_plan, tasks, acceptance_criteria), mulai T0 | Dibuat `execution_with_superpowers.md` (titik masuk tunggal: pengaturan `MODE`/`TITIK_HENTI`/`CABANG`, aturan dan batasan global dari ATURAN-EKSEKUSI + 11, prosedur 11 langkah dengan urutan skill Superpowers, tabel tahap, prompt T0–T8 dan T11, T12). T0 diubah: `SDD.md` dihapus, dibuat `spec.md`, `implementation_plan.md`, `tasks.md`, `acceptance_criteria.md`; `10-konfigurasi-dan-deployment.md` tetap sebagai referensi T11. Tiga tes baru direncanakan (alias middleware, pengaman jaringan, kunci config) dan **belum ditulis**. `ai_pricing` dinyatakan bukan T0. **Berkas di luar folder T (00, 11, ATURAN-EKSEKUSI, cara-menjalankan, REVISI, KEPUTUSAN, LAPORAN, JOURNEY) belum dihapus**: isi aturan dan prosedurnya sudah digabung, tetapi folder T1–T8 masih merujuknya; dihapus setelah semua folder bermigrasi. Titik henti default tetap "tiap tahap" agar pemilik sempat menguji (ubah di berkas eksekusi bila ingin tanpa henti). |
| V78 | Pemilik: Dockerfile dan topik sejenis tidak ada di tahap pengembangan, hanya di tahap deploy; hapus semuanya. `10-konfigurasi-dan-deployment.md` hanya acuan pembuatan spec/tasks dan dihapus setelah disempurnakan | Berkas `10-konfigurasi-dan-deployment.md` **dihapus**; isi yang relevan (kontrak env, skrip Composer, konfigurasi `phpunit.xml`, antrean/cache, dependensi) dipindah ke `T0-fondasi/spec.md` bagian 3 dan 6. Folder `T0-fondasi-deployment` diganti nama `T0-fondasi`. **Tahap T11 dihapus** dari rangkaian (tidak ada lagi Dockerfile, entrypoint, compose, nginx, CI, CODEOWNERS, cabang `deploy`, DEPLOY.md); T12 menjadi "Verifikasi akhir" tanpa nomor. Kriteria A11 (docker compose) dihapus dari `acceptance_criteria.md` T0; larangan menyentuh Dockerfile/ci.yml dan batasan global `main`→`deploy` dihapus dari `execution_with_superpowers.md`, `11`, ATURAN, cara-menjalankan. Cacat D11 (DEPLOY.md vs SSL) gugur. Mengganti sebagian V77 dan G1. **Tidak dihapus (kode, bukan dokumen):** `docker-compose.yml` dan folder `deploy/` di akar repo bila masih ada; hapus atau pertahankan menurut Anda. Catatan historis di LAPORAN/JOURNEY/KEPUTUSAN lama dibiarkan sebagai riwayat. |
