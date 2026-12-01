# 10 — Konfigurasi, Deployment, Antrian, CI

> SDD 0.1 · Diaudit dari: `Dockerfile`, `entrypoint.sh`, `docker-compose.yml`, `docker-compose.prod.yml`, `DEPLOY.md`, `deploy/nginx/*`, `.github/*`, `.env.example`, `.gitignore`, `phpunit.xml`, `composer.json`, `package.json`, `config/*`, `routes/console.php`, `bootstrap/app.php`, `CLAUDE.md`.

## 10.1 Percabangan dan promosi

- `main` = tempat pengembangan. `deploy` = yang berjalan di produksi; memuat commit khusus deployment (`docker-compose.prod.yml`, vhost nginx, `DEPLOY.md`) yang tidak ada di `main`.
- Promosi **satu arah**: merge `main` → `deploy`, **tidak pernah sebaliknya** (merge terbalik menghapus konfigurasi deploy dan merusak produksi).
- **`Dockerfile` dan `entrypoint.sh` dibagikan** (identik) di kedua cabang: image `php:8.3-apache` yang membangun composer + npm dan melayani `public/` langsung. Perubahan `Dockerfile` harus dilakukan serupa pada **kedua cabang dalam PR yang sama**; pernah ada insiden (Dockerfile `php:8.3-fpm` tanpa web server terpromosikan → container `app` unhealthy, port 80 tidak mendengarkan).
- `Dockerfile`, `entrypoint.sh`, `CLAUDE.md`, `.github/workflows/ci.yml` dilindungi `CODEOWNERS` (pemilik: `@csahat`); keempat file pernah terhapus/ter-revert tanpa sengaja. Perubahan harus disengaja dan direview.

## 10.2 Image dan runtime (`Dockerfile`, `entrypoint.sh`)

`FROM php:8.3-apache`; paket sistem (libpng/jpeg/freetype/onig/xml/zip/pq, zip, unzip, git, curl, ca-certificates, gnupg); ekstensi PHP: `gd` (freetype+jpeg), `pdo`, `pdo_mysql`, `pdo_pgsql`, `mbstring`, `exif`, `pcntl`, `bcmath`, `zip`; Node.js 20 (nodesource); `a2enmod rewrite`; Composer dari `composer:latest`.
`WORKDIR /var/www/html`; `COPY . .`; `APACHE_DOCUMENT_ROOT=/var/www/html/public` (ditulis ke `000-default.conf`, `apache2.conf`, `conf-available/*`); **Apache `Listen ${PORT}`** dan `<VirtualHost *:${PORT}>` (komentar Dockerfile: mengikuti `$PORT` dari Render; `ENV PORT=80`, `EXPOSE 80`).
Build: `composer install --no-dev --optimize-autoloader --no-interaction`; `npm install && npm run build` bila ada `package.json`; `chown www-data` + `chmod 775` pada `storage` dan `bootstrap/cache`; `chmod +x entrypoint.sh`; `CMD ["bash","entrypoint.sh"]`.
`entrypoint.sh` (`set -e`): `php artisan config:clear`, `config:cache`, `route:cache`, `view:cache`, lalu **`php artisan migrate --force`**, lalu `exec apache2-foreground`. (Migrasi berjalan otomatis pada setiap start container `app`; container `queue`/`scheduler` menimpa `command` dan tidak memakai entrypoint.)
> Konsekuensi `route:cache`: closure di `routes/*.php` tidak boleh ada. `routes/console.php` memakai `Artisan::command`/`Schedule::call` (konsol, bukan route cache).

## 10.3 Compose

**Dev** (`docker-compose.yml`): `app` (build `.`, bind-mount `.:/var/www/html`, port `8000:80`, env `APP_ENV/APP_DEBUG/APP_URL`, `DB_*` default `mysql`/`db_ai_email_assistant`/`laravel`/`secret`, `depends_on mysql healthy`) dan `mysql:8.0` (port `3307:3306`, volume `mysql_data`, healthcheck `mysqladmin ping`); jaringan `ai-email-network`.
**Produksi** (`docker-compose.prod.yml`) — tiga layanan dari satu image `email-support-ai:latest`, semuanya `env_file: .env`, `restart: unless-stopped`, mount `./certs/aiven-ca.pem:/etc/ssl/certs/aiven-ca.pem:ro`:
| Layanan | Perintah | Catatan |
|---|---|---|
| `app` | (CMD image → entrypoint) | `127.0.0.1:8081:80` (hanya localhost; nginx host me-reverse-proxy); healthcheck `curl -f http://localhost/up` tiap 10 s, timeout 5 s, 6 retry, `start_period 30s` |
| `queue` | `php artisan queue:work --sleep=3 --tries=3 --max-time=3600` | `depends_on app healthy` |
| `scheduler` | `php artisan schedule:work` | `depends_on app healthy` |
Basis data produksi: **MySQL eksternal (Aiven)**; tidak ada container DB. `MYSQL_ATTR_SSL_CA=/etc/ssl/certs/aiven-ca.pem` (`config/database.php` mengisi opsi PDO `ATTR_SSL_CA` hanya bila env terisi). **Ketidaksesuaian terverifikasi:** `DEPLOY.md` menyatakan `config/database.php` mengatur `ATTR_SSL_VERIFY_SERVER_CERT => false`, tetapi `grep VERIFY config/database.php` tidak menemukan apa pun; yang ada hanya `ATTR_SSL_CA` (pada koneksi `mysql` dan `mariadb`). Perilaku validasi sertifikat server karenanya mengikuti default PDO/driver, bukan yang dinyatakan `DEPLOY.md`. `certs/` di-gitignore; **buat `certs/aiven-ca.pem` sebelum `up`** atau Docker membuat direktori di path itu dan koneksi MySQL gagal.
Di belakang proxy: `bootstrap/app.php` `trustProxies(at: '*')` (jangan dihapus; penyebab URL `https://` benar dan IP klien) + `URL::forceScheme('https')` di production atau bila `HTTP_X_FORWARDED_PROTO=https`.
**Antrian dan scheduler berjalan di container sendiri**: job yang dihapus dari kode dapat tetap berada di `failed_jobs`/dikirim scheduler lama; periksa `routes/console.php` saat mengganti nama/menghapus job.

### Jadwal (`routes/console.php`)
Satu entri: `Schedule::call(...)->name('gmail-sync-dispatch')->everyThirtySeconds()->withoutOverlapping()` — dispatch `SyncGmailAccountJob` untuk tiap `GmailAccount` (02.4). Command `inspire` bawaan. Tidak ada scheduler GHL.
Antrian: `QUEUE_CONNECTION=database` (`jobs`, `job_batches`, `failed_jobs`); satu-satunya job: `SyncGmailAccountJob` (`ShouldQueue`, `ShouldBeUnique`, `uniqueFor=120`, `uniqueId='gmail-sync-{id}'`). Cache memakai `database` (tabel `cache`, `cache_locks`; dipakai juga oleh `Cache::lock` Generate Reply — 05.3 — dan cache payment/unread/AI tools/image proxy).

## 10.4 nginx host (`deploy/nginx/email-support.katalis.app.conf`)

`server_name email-support.katalis.app`; `listen 80` (+ IPv6); `client_max_body_size 25m`; access/error log `/var/log/nginx/email-support.katalis.app.*.log`; `location /` → `proxy_pass http://127.0.0.1:8081`, HTTP/1.1, header `Host`, `X-Real-IP`, `X-Forwarded-For`, `X-Forwarded-Proto $scheme`, timeout connect/send/read **60 s**. TLS: `sudo certbot --nginx -d email-support.katalis.app` (certbot menulis ulang berkas; jangan hapus blok HTTP). DNS di Cloudflare (proxied) — mempengaruhi penerbitan sertifikat.
Kendala host (dari `DEPLOY.md`): port 8080 dipakai cadvisor stack lain; pakai 8081 (ubah di compose **dan** `proxy_pass` bila diganti).

## 10.5 Variabel lingkungan (`.env.example`)

| Kelompok | Kunci (default contoh) |
|---|---|
| App | `APP_NAME`, `APP_ENV=local`, `APP_KEY` (kosong; **`composer setup` menjalankan `key:generate`; jangan pada DB berisi data**), `APP_DEBUG=true`, `APP_URL`, `APP_LOCALE=en`, `APP_FALLBACK_LOCALE=en`, `APP_FAKER_LOCALE=en_US`, `APP_MAINTENANCE_DRIVER=file` |
| DB | `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE=ai_email_assistant`, `DB_USERNAME`, `DB_PASSWORD`, `MYSQL_ATTR_SSL_CA` |
| Session/Cache/Queue | `SESSION_DRIVER=database`, `SESSION_LIFETIME=120`, `SESSION_ENCRYPT=false`, `QUEUE_CONNECTION=database`, `CACHE_STORE=database` |
| Mail | `MAIL_MAILER=log`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME` |
| Gmail | `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI="${APP_URL}/settings/gmail/callback"`, `GMAIL_SYNC_INTERVAL_SECONDS=30`, `GMAIL_HISTORY_MAX_RESULTS=100` (hanya fallback; DB menang) |
| GHL | `GHL_BASE_URL`, `GHL_API_KEY`, `GHL_LOCATION_ID`, `GHL_CONVERSATION_PROVIDER_ID`, `GHL_API_VERSION=2021-07-28`, `GHL_CONVERSATIONS_API_VERSION=2021-04-15`, `GHL_TIMEOUT=10`, `GHL_CONNECT_TIMEOUT=5`, `GHL_RETRY_TIMES=2` |
| AI (provider, model, parameter) | `AI_ENABLED`, `AI_PROVIDER`, `AI_MODEL`, `AI_BASE_URL`, `AI_TEMPERATURE`, `AI_MAX_TOKENS`, `AI_TIMEOUT`, `AI_TOP_P`, `AI_REASONING_EFFORT`, `AI_PRESENCE_PENALTY`, `AI_FREQUENCY_PENALTY`, `AI_RESPONSE_FORMAT` — **hanya di `.env`**, tidak ada di DB/UI (04.1a) |
| AI (rahasia) | `OPENAI_API_KEY`, `OPENROUTER_API_KEY`, `ANTHROPIC_API_KEY`, `GEMINI_API_KEY`, `OLLAMA_API_KEY` — hanya `.env`; hanya key provider aktif yang dipakai (04.1a) |
| AI (embedding/KB) | `AI_EMBEDDINGS_ENABLED`, `AI_EMBEDDINGS_MODEL`, `AI_EMBEDDINGS_BATCH_SIZE`, `AI_CASE_ANALYSIS_ENABLED`, `AI_KB_SEMANTIC_RETRIEVAL`, `AI_KB_*` (04.8) |
| Produksi tambahan (DEPLOY.md) | `LOG_CHANNEL=stderr` (**wajib**: `entrypoint.sh` menjalankan artisan sebagai root sementara Apache sebagai www-data; log berbasis file meninggalkan `laravel.log` milik root dan semua request web berikutnya 500) |

Aturan yang mengikat (CLAUDE.md): **baris DB menang atas env** untuk Gmail; **konfigurasi AI sebaliknya hanya di env** (V8; tidak ada tabel AI); jangan menambah "perbaikan" berbasis env untuk hal yang otoritatifnya DB. Cadangan `.env` bernama **`.env.backup`** (`.env.bak` tidak di-gitignore dan akan ter-commit).

## 10.6 Provisioning dan redeploy (ringkas dari `DEPLOY.md`)

Ubuntu 22.04: (1) pasang Docker; (2) clone cabang `deploy` ke `/opt/email-support-ai` (default clone = `main` tidak punya file deploy); (3) buat `certs/aiven-ca.pem`; (4) `cp .env.example .env` dan isi minimal (APP_*, `LOG_CHANNEL=stderr`, DB Aiven, `MYSQL_ATTR_SSL_CA`, driver `database`, Google, `GHL_API_KEY`…); **database Aiven sudah berisi skema+pengguna → jangan regenerate `APP_KEY`, jangan seed**; (5) `docker compose -f docker-compose.prod.yml up -d --build`; (6) pasang vhost nginx + certbot. Redeploy: `git pull` (butuh PAT untuk repo privat), rebuild/`up -d`.

## 10.7 Pengujian dan CI

- Tes: Pest 4 (`pestphp/pest ^4.7`, `pest-plugin-laravel ^4.1`). `phpunit.xml`: `APP_ENV=testing`, `BCRYPT_ROUNDS=4`, `CACHE_STORE=array`, `DB_CONNECTION=sqlite` `DB_DATABASE=:memory:`, `MAIL_MAILER=array`, `QUEUE_CONNECTION=sync`, `SESSION_DRIVER=array`. `tests/Feature` memakai `RefreshDatabase` otomatis (`tests/Pest.php`). Suite: `tests/Feature/*` (mis. `GhlInboxTest`, `GmailSyncTest`, `DraftGenerationTest`, `EscalationCaseTest`, `EscalationUniquenessTest`, `DynamicEscalationFeatureTest`, `AiClientServiceTest`, `AiSettingsTest`, `InboxImageProxyTest`, …), `tests/Feature/Case/*` (29 file; 19 file Feature tingkat atas, 9 file Unit: konteks, memori, prompt, validator, retriever, embedding, skenario dukungan), `tests/Unit/*` (`GhlParserServiceTest`, `GhlPaymentServiceTest`, `GhlThreadLoaderTest`, `GmailParserServiceTest`, `EmailBodyRendererTest`, `TemplateVariableResolverTest`, `ConversationThreadFormatterTest`, `CaseNextActionTest`), `tests/Support/FakeEmbeddingClient.php`.
- Perintah (`composer.json`): `setup` (install, copy `.env`, `key:generate`, `migrate --force`, `npm install --ignore-scripts`, `npm run build`), `dev` (`concurrently`: `php artisan serve`, `php artisan queue:listen --tries=1`, `npm run dev`), `test` (`config:clear` lalu `php artisan test`). Format: `vendor/bin/pint` (preset `laravel`; CI menjalankan `pint --test`).
- CI (`.github/workflows/ci.yml`, push/PR ke `main` dan `deploy`; `concurrency` membatalkan run lama; `permissions: contents: read`): job `php` (PHP 8.3; ekstensi `mbstring, pdo_sqlite, sqlite3, bcmath, intl, zip, gd, dom`; `cp .env.example .env`, `composer install`, `key:generate`, `php artisan test`, lalu `pint --test` dan PHPStan **hanya bila** `phpstan.neon`/`.dist` ada), job `assets` (Node 22, `npm ci`, `npm run build`), job `audit` (`continue-on-error`: `composer audit --locked`, `npm audit --audit-level=high --package-lock-only`; tidak untuk required checks). Workflow lain: `claude.yml`, `claude-code-review.yml`, `claude-review.yml`.
- Static analysis opsional: tambah Larastan `^3.0` + `phpstan.neon` (level 4) + `composer.lock` untuk mengaktifkan langkah PHPStan.
- Dependensi utama (`composer.json`): `php ^8.3`, `laravel/framework ^13.8`, `laravel/tinker ^3.0`, `spatie/laravel-permission ^6.0`, `barryvdh/laravel-dompdf *`, `maatwebsite/excel *` (dua terakhir tanpa pemakai di kode, 08.8).

## 10.8 Kriteria penerimaan (konfigurasi & deployment)

1. `docker compose -f docker-compose.prod.yml up -d --build` menghasilkan tiga container; `app` healthy (`/up`), terikat hanya ke `127.0.0.1:8081`.
2. Start `app` menjalankan `config:cache`, `route:cache`, `view:cache`, `migrate --force` lalu Apache mendengarkan `$PORT` (80).
3. Di belakang nginx dengan `X-Forwarded-Proto: https`, `url()`/`route()` menghasilkan URL `https://`.
4. Scheduler men-dispatch `SyncGmailAccountJob` tiap 30 detik; worker memprosesnya; job ganda untuk satu akun tidak menumpuk (unique lock 120 s).
5. `php artisan test` hijau pada sqlite in-memory tanpa MySQL; CI menjalankan test + `pint --test` + build aset.
6. Mengubah `.env` `GOOGLE_CLIENT_ID` tidak mengubah perilaku bila baris `gmail_settings` ada.
7. Perubahan pada `Dockerfile`/`entrypoint.sh`/`CLAUDE.md`/`ci.yml` memerlukan review CODEOWNERS.
