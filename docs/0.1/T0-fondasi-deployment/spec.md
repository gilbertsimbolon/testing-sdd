# T0 — Fondasi: Spesifikasi (requirement/spec)

| | |
|---|---|
| **Tugas** | T0 — kerangka aplikasi dan infrastruktur dasar |
| **Tujuan sistem** | Menghubungkan GoHighLevel (GHL) dan AI dalam satu sistem: agen membaca percakapan GHL langsung dari API, lalu AI membantu mengelola dan **meringkas** percakapan itu (T5, T7, T8). T0 hanya menyiapkan landasan yang dipakai semua tugas lain. |
| **Prasyarat** | tidak ada. Kerangka Laravel sudah dibuat pemilik; T0 melanjutkan dari kerangka itu. |
| **Dibaca bersama** | `acceptance_criteria.md`, `implementation_plan.md`, `tasks.md` (folder ini); `../execution_with_superpowers.md` (aturan eksekusi). |
| **Referensi (belum dimigrasi ke format baru)** | `10-konfigurasi-dan-deployment.md`: 10.5 (daftar variabel env), 10.7 (tes dan CI). Bagian deployment lainnya milik T11. |

## 1. Lingkup

**Termasuk T0**
1. Proyek Laravel 13 / PHP 8.3 dengan paket produksi `spatie/laravel-permission ^6` dan paket dev `pestphp/pest ^4.7`, `pestphp/pest-plugin-laravel ^4.1`, `laravel/pint`. `laravel/tinker` ada bawaan kerangka. Paket dompdf/excel **tidak dipasang** (tanpa pemakai).
2. `bootstrap/app.php`: rute web/api/console, health `/up`, alias middleware, `trustProxies(at: '*')`, dan `shouldRenderJsonWhen`.
3. Dua middleware: `App\Http\Middleware\EnsureUserIsAdmin` (alias `admin`) dan `App\Http\Middleware\PreventJsonResponseCaching` (alias `nostore.json`). Alias `role` dan `permission` memakai kelas Spatie.
4. `config/ghl.php` dan `config/ai.php` (kontrak variabel di bagian 3). `.env.example`.
5. `public/css/app.css` berstruktur (isinya dibangun di T4 dan T6); UI memakai Bootstrap 5.3 dari CDN, tanpa template Sneat.
6. `docker-compose.yml` untuk pengembangan lokal (app + mysql:8.0).
7. Tes dasar (`tests/Feature/FoundationTest.php`) dan pengaman jaringan di `tests/TestCase.php`.

**Bukan T0**
- `Dockerfile`, `entrypoint.sh`, `docker-compose.prod.yml`, vhost nginx, `DEPLOY.md`, CI, `CODEOWNERS` → **T11** (keputusan pemilik G1).
- Migrasi dan model → T1. Autentikasi dan izin → T2. Klien AI → T3 dan T7. Integrasi GHL → T5.
- `config/ai_pricing.php`: sisa dari fitur biaya AI yang gugur (V66, V76). **Tidak dibangun ulang**; bila masih ada di repo, dirapikan bersama T3/T7.

## 2. Perilaku yang wajib

| # | Perilaku |
|---|---|
| R1 | `GET /up` menjawab 200 (health bawaan Laravel). |
| R2 | `trustProxies(at: '*')` aktif. Permintaan dengan `X-Forwarded-Proto: https` menghasilkan URL `https://`. Pengaturan ini tidak boleh dihapus. |
| R3 | Pada `AppServiceProvider`, `URL::forceScheme('https')` aktif di production atau bila `HTTP_X_FORWARDED_PROTO=https`. |
| R4 | Rute yang `expectsJson()` atau berawalan `api/*` merender galat sebagai JSON; rute web biasa tetap HTML. |
| R5 | Alias middleware `admin`, `role`, `permission`, `nostore.json` terdaftar dan menunjuk kelas yang ada. |
| R6 | Pengguna belum login diarahkan ke rute `login.index`; pengguna login yang membuka halaman tamu diarahkan ke `homeRoute()` (default `dashboard`). Rute-rute itu dibangun di T2. |
| R7 | Semua tes tidak pernah memanggil jaringan nyata dan tidak memakai kredensial GHL dari `.env` (`Http::preventStrayRequests()`, `ghl.api_key` dan `ghl.location_id` dikosongkan). |
| R8 | Tes memakai sqlite in-memory (`phpunit.xml`); `tests/Feature` memakai `RefreshDatabase`. Tidak ada SQL khusus MySQL pada jalur yang diuji. |
| R9 | Tidak ada rahasia di repo: `.env` di-gitignore, cadangan bernama `.env.backup`, `.env.example` hanya berisi nilai contoh atau kosong. |

## 3. Kontrak konfigurasi

Hanya `.env` → `config/*.php`. **Tidak ada tabel atau halaman pengaturan** untuk GHL maupun AI.

**`config/ghl.php`**

| Kunci config | Env (default) |
|---|---|
| `base_url` | `GHL_BASE_URL` (`https://services.leadconnectorhq.com`) |
| `api_key` | `GHL_API_KEY` (kosong) |
| `location_id` | `GHL_LOCATION_ID` |
| `conversation_provider_id` | `GHL_CONVERSATION_PROVIDER_ID` |
| `version` | `GHL_API_VERSION` (`2021-07-28`) |
| `conversations_version` | `GHL_CONVERSATIONS_API_VERSION` (`2021-04-15`; GHL hanya menerima nilai ini untuk keluarga conversations, D12) |
| `timeout`, `connect_timeout` | `GHL_TIMEOUT` (10), `GHL_CONNECT_TIMEOUT` (5) |
| `retry_times`, `retry_delay_ms` | `GHL_RETRY_TIMES` (2), `GHL_RETRY_DELAY_MS` (500) |
| `verify_ssl` | `GHL_VERIFY_SSL` (true) |

**`config/ai.php`** (kontrak final dan perilakunya ada di `../T7-konfigurasi-ai`)

| Kunci config | Env (default) |
|---|---|
| `provider` | `AI_PROVIDER` (`gemini`) |
| `api_key` | `AI_API_KEY` (satu key untuk provider aktif; kosong) |
| `base_url`, `model` | `AI_BASE_URL`, `AI_MODEL` |
| `temperature`, `max_tokens` | `AI_TEMPERATURE` (0.3), `AI_MAX_TOKENS` (2048) |

**`.env.example`** memuat: grup App, DB (`DB_CONNECTION=mysql`, `MYSQL_ATTR_SSL_CA`), Session/Cache/Queue (`database`), Mail (`log`), GHL, AI, dan `INBOX_STREAM`. `LOG_CHANNEL=stderr` hanya diberi catatan karena wajib untuk produksi saja (T11).

## 4. Batasan yang mengikat T0 (dari batasan global)

1. Jangan menjalankan `key:generate` pada lingkungan berisi data. `GHL_API_KEY` dan `AI_API_KEY` tidak pernah muncul di Blade, log, atau respons.
2. Konfigurasi AI hanya di `.env` (V8, V66).
3. `trustProxies(at: '*')` tidak boleh dihapus.
4. Cadangan `.env` bernama `.env.backup` (`.env.bak` tidak di-gitignore).
5. Jangan menyentuh `CLAUDE.md`, `Dockerfile`, `entrypoint.sh`, `.github/workflows/ci.yml` tanpa izin pemilik.

## 5. Keputusan dan celah yang sudah ada (ringkas; rincian di `../KEPUTUSAN.md`)

| Rujukan | Isi |
|---|---|
| G1 | Dockerfile/entrypoint/compose prod/nginx ditunda ke T11. |
| G2 | Namespace middleware: `App\Http\Middleware\EnsureUserIsAdmin` dan `App\Http\Middleware\PreventJsonResponseCaching`. |
| G4 | `ExampleTest` bawaan diganti: `/` dialihkan ke login bagi tamu. |
| G5 | `.env.example` memakai `DB_CONNECTION=mysql`; tes memakai sqlite lewat `phpunit.xml`. |
| G6 / D11 / D12 | Tanpa `ATTR_SSL_VERIFY_SERVER_CERT`; default versi conversations disamakan dengan `.env.example`. |
| G45 | `tests/TestCase.php` mengunci jaringan dan kredensial GHL. |
| V66, V76 | Konfigurasi AI lewat `.env`; Dashboard/Reports (T10) dihapus, jadi `ai_pricing` tidak dibangun. |
