# T2 — Autentikasi, Peran, Izin: Spesifikasi (spec)

| | |
|---|---|
| **Tugas** | T2 |
| **Prasyarat (harus selesai dulu)** | T0, T1 |
| **Rujukan silang (bagian di folder lain)** | 02 di T4 (layout/sidebar tempat menu), 01.1 (tabel pengguna & izin) |
| **Cacat terkait ** | D1 (view `lupa-password`), D9 (UserSeeder), D10 (throttle & kedaluwarsa token), D4 (izin `manage escalations` dipakai agent) |

> **Revisi V11:** agent yang login langsung ke Conversations dan tidak melihat Dashboard (T4 02.11); Admin tetap ke Dashboard.
> **Revisi (disetujui pemilik):** `GET /` → `/dashboard`; dashboard sementara dengan teks per role + tombol Logout; seeder hanya `administrator@katalis.app` dan `agent@katalis.app` (password `password`); halaman tamu bergaya dengan logo `public/img/logo.png` dan judul dari `APP_NAME`; keputusan D1 reproduksi, D9 dan D10 diperbaiki. Rincian di 09.1, 09.4, 09.6. View `users/*` dan form profil dibuat di T6.

Login/logout/profil/reset password (9.1), `RolePermissionSeeder` dan peta rute→izin (9.2), `Gate::before` (`manage everything`), `UserController` + `StoreUserRequest`/`UpdateUserRequest` (9.3), akun bawaan seeder (9.4), aturan rahasia (9.5). Manajemen pengguna dibangun di sini, bukan di T10.

## Lingkup (yang dibangun)

Login/logout/profil/reset password (9.1), `RolePermissionSeeder` dan peta rute→izin (9.2), `Gate::before` (`manage everything`), `UserController` + `StoreUserRequest`/`UpdateUserRequest` (9.3), akun bawaan seeder (9.4), aturan rahasia (9.5). Manajemen pengguna dibangun di sini, bukan di T10.


## Spesifikasi rinci

> Bagian di bawah adalah isi spesifikasi bernomor yang sudah direvisi selama eksekusi. Nomor bagian dipertahankan karena dirujuk berkas lain.


> SDD 0.1 · Diaudit dari: `routes/web.php`, `bootstrap/app.php`, `app/Providers/AppServiceProvider.php`, `app/Models/User.php`, `app/Http/Controllers/{Auth/*,UserController,ProfilController}.php`,
> `app/Http/Requests/*`, `app/Http/Middleware/*`, `database/seeders/{RolePermissionSeeder,UserSeeder}.php`, `config/{auth,session,permission}.php`.

## 9.1 Autentikasi

- Guard `web` (session, tabel `sessions`, `SESSION_DRIVER=database`, `SESSION_LIFETIME=120` menit), provider `users` (Eloquent `App\Models\User`).
- **Login** `POST /login` (`LoginRequest`: `email` required|email, `password` required|string): `Auth::attempt($credentials, $request->remember)`; sukses → `session()->regenerate()` dan redirect ke **halaman tujuan peran** (`User::homeRoute()`: Admin/`developer` → `dashboard`, agent → `inbox.index`; revisi V11, lihat T4 02.11); gagal → kembali dengan error `email`: `Email atau password yang Anda masukkan salah.` (`onlyInput('email')`). **Throttle (keputusan D10: diperbaiki; kode asli tidak punya):** `RateLimiter` per kunci `email|ip` (huruf kecil), maksimal 5 kegagalan per 60 detik; lewat batas → error `email`: `Terlalu banyak percobaan login. Silakan coba lagi dalam {n} detik.`; login sukses menghapus hitungan.
- **Halaman awal dan dashboard (revisi pemilik):** `GET /` dialihkan ke `/dashboard`; tamu diteruskan oleh middleware `auth` ke `login.index`, pengguna yang sudah login langsung ke halaman tujuannya (`guest` → redirect ke `homeRoute()`). **Dashboard hanya untuk Admin (V11):** agent yang membuka `/dashboard` dialihkan ke Conversations dan tidak melihat menu Dashboard. Sebelum T10, `dashboard` adalah halaman sementara (view `dashboard`) berisi teks `Anda berhasil login sebagai Admin` (role `developer`; teks "… sebagai Agent" tidak lagi tampil karena agent tidak melihat dashboard), nama dan email pengguna, serta tombol **Logout** (form `POST /logout`); T10 menggantinya.
- **Halaman tamu (revisi pemilik):** `layouts/guest` dipakai login, lupa password, dan reset password: latar gradien, kartu tengah, logo `public/img/logo.png`, judul kartu dan `<title>` memakai `config('app.name')` (`APP_NAME`), ikon pada input, tombol tampil/sembunyikan password, tautan "Lupa password?" dan "Ingat saya".
- **Logout** `POST /logout`: `Auth::logout()`, `session()->invalidate()`, `regenerateToken()`, redirect `login.index` dengan flash `Anda berhasil Logout!`.
- **Lupa password** `POST /lupa-password` (`ForgotPasswordRequest`: `email` required|email|`exists:users,email`, pesan `Email tidak terdaftar di sistem kami.`): token acak 64 karakter; `password_reset_tokens` `updateOrInsert` per email dengan `token = bcrypt(token)` dan `created_at=now()`; email dikirim `Mail::send('emails.lupa-password', ['token','email'])` dengan subjek `Notifikasi Reset Password` ke alamat yang dimasukkan; flash `Kami telah mengirimkan link reset password ke email Anda.` (hanya tercapai bila email terdaftar; lihat cacat di bawah untuk pengiriman email).
- **Reset** `GET /reset-password/{token}/{email}` (form) dan `POST /reset-password` (`ResetPasswordRequest`: `email` required|email|exists:users,email; `token` required; `password` required|string|min:8|confirmed): ambil baris token per email; tidak ada atau `Hash::check(token, row.token)` gagal → error `email`: `Token reset password tidak valid atau sudah kadaluarsa.`; sukses → `User::where(email)->update(password: Hash::make(...))`, hapus baris token, redirect login dengan flash `Password Anda berhasil diperbarui.`
  **Kedaluwarsa (keputusan D10: diperbaiki):** token yang `created_at`-nya lebih dari 60 menit (mengikuti `config/auth.php` `passwords.users.expire=60`) ditolak dengan pesan yang sama. (Kode asli hanya memeriksa kecocokan hash.)
  **CACAT TERVERIFIKASI (keputusan D1: direproduksi, view tidak dibuat):** `Mail::send('emails.lupa-password', …)` memanggil view `resources/views/emails/lupa-password.blade.php` yang **tidak ada** — direktori `resources/views/emails` tidak ada di working tree, tidak pernah ada di riwayat git (`git log --all`), dan tidak di-ignore. Akibatnya `POST /lupa-password` melempar `View [emails.lupa-password] not found` (HTTP 500) setelah token ditulis ke `password_reset_tokens`; tautan reset tidak pernah terkirim. Alur ini **tidak dapat berfungsi pada kode saat ini**. Dicatat di register cacat (00.4); keputusan memperbaiki atau mereproduksi ada pada pemilik SDD.
- Mail default `MAIL_MAILER=log` pada `.env.example` (email reset hanya masuk log kecuali dikonfigurasi).
- **Profil** `POST /profil/update` (`UpdateProfileRequest`: `name` nullable string ≤255; `email` nullable email ≤255 unik kecuali diri sendiri): `name` (bila ada), `email` (bila terisi) diperbarui; flash `Profil berhasil diperbarui.` `POST /profil/password` (`UpdatePasswordRequest`: `current_password` required; `password` required|string|min:8|confirmed): `current_password` harus cocok (`Password lama tidak sesuai.`), password baru tidak boleh sama dengan lama (`Password baru tidak boleh sama dengan password lama.`), flash `Password berhasil diubah.`
- Seluruh rute selain login/lupa/reset berada dalam grup `Route::middleware('auth')` (tamu → redirect ke rute `login` / `login.index`).

## 9.2 Peran dan izin (Spatie `laravel-permission ^6`)

Dua peran (guard `web`):
- **`developer`** — semua izin; juga bypass total lewat `Gate::before`: `AppServiceProvider::boot` memanggil `$user->hasPermissionTo('manage everything') ? true : null` (dibungkus try/catch sehingga galat tabel izin tidak memutus request). Semua `permission:*` middleware dan `@can()` lolos untuk developer; set izin penuh tetap disinkronkan ke role agar `hasPermissionTo()` langsung juga lolos.
- **`agent`** — operasional saja.

Izin (`RolePermissionSeeder`, idempoten `firstOrCreate` + `syncPermissions`):

| Kelompok | Izin |
|---|---|
| **Agent (10)** | `inbox`, `generate ai`, `regenerate ai`, `summarize thread`, `translate email`, `approve draft`, `edit draft`, `send email`, `view reports`, `manage escalations` |
| **Developer-only (10)** | `manage everything`, `manage ai center`, `manage models`, `manage workflow`, `manage users`, `manage gmail` (tidak dipakai rute mana pun sejak Gmail dihapus, V9), `manage settings`, `manage reports`, `view ai logs`, `manage template variables` |

Developer memegang gabungan seluruh 20 izin.
**Fakta:** `manage settings`, `manage reports`, `view ai logs`, `manage template variables` dibuat tetapi **tidak dipakai** oleh rute mana pun; `AI Logs` dan `Template Variables` dilindungi `manage ai center`.

### Peta rute → izin (dari `routes/web.php`)

| Izin | Rute |
|---|---|
| `inbox` | seluruh `/inbox/*` (+ `nostore.json`) |
| `edit draft` | `PUT /inbox/drafts/{draft}` |
| `approve draft` | `POST /inbox/drafts/{draft}/approve`, `…/reject` |
| `generate ai` **atau** `regenerate ai` | `POST /inbox/{conversation}/drafts/generate` |
| `send email` | `POST /inbox/{conversation}/drafts/send` |
| `summarize thread` | `POST …/ai-tools/summarize` |
| `translate email` | `POST …/ai-tools/translate` |
| *(hanya `inbox`)* | `POST …/ai-tools/extract-info`, `…/sentiment` |
| `manage escalations` | `POST /inbox/{c}/escalate-dynamic|escalate-precheck|escalate-confirm`; seluruh `/escalations/*` |
| `manage escalations` **+** `manage ai center` | `POST /escalations/settings`, `POST|PUT|DELETE /escalations/types…` |
| `manage gmail` | (tidak dipakai rute mana pun sejak Gmail dihapus, V9; izin tetap di seeder agar jumlah 20 tetap) |
| `manage models` | (tidak dipakai rute mana pun sejak halaman AI Configuration dihapus, V8; izin tetap di seeder agar jumlah 20 tetap) |
| `manage ai center` | `/ai-center/*` kecuali Workflow |
| `manage workflow` | `/ai-center/workflows/*` |
| `view reports` | `GET /reports` |
| `manage users` | `/users` (resource kecuali `show`) |
| *(hanya `auth`)* | `/dashboard` (agent dialihkan ke Conversations), `/profil/*` |

Alias middleware (`bootstrap/app.php`): `admin` → `App\Http\Middleware\EnsureUserIsAdmin` (`abort_unless($user?->isAdmin(), 403)`; **tidak dipakai** di rute), `role` → Spatie `RoleMiddleware`, `permission` → Spatie `PermissionMiddleware`, `nostore.json` → `App\Http\Middleware\PreventJsonResponseCaching` (dibuat di T6).

## 9.3 Otorisasi data

- **Percakapan** (`AuthorizesConversationAccess::authorizeConversation`): percakapan dengan `ghl_conversation_id` **lolos untuk semua pengguna ber-izin `inbox`** (tidak ada kepemilikan per-pengguna di GHL).
- **Manajemen pengguna** (`UserController`): `StoreUserRequest`/`UpdateUserRequest` — `name` req ≤255; `email` req email ≤255 unik (update mengabaikan diri sendiri); `password` (store: required, update: nullable) `Password::defaults()`; `role` ∈ {`developer`,`agent`}. `store` membuat user dengan `is_admin = (role==='developer')` lalu `syncRoles([role])`; `update` memperbarui nama/email/`is_admin` (+ password bila diisi) dan `syncRoles`; `destroy` menolak menghapus diri sendiri (`abort 403 'Tidak dapat menghapus akun Anda sendiri.'`). Flash: `Pengguna berhasil dibuat.` / `…diperbarui.` / `…dihapus.`
  `index` urut `name` dengan `roles`.
- `is_admin` pada `users` adalah legacy (kolom dipertahankan, tidak otoritatif).

## 9.4 Akun bawaan (seeder) — catatan keamanan

`UserSeeder` hanya membuat **dua akun** dan hanya bila belum ada (`firstOrCreate` per email; keputusan D9: diperbaiki, password akun yang sudah ada tidak pernah di-reset): `administrator@katalis.app` (nama `Administrator`, role `developer`, `is_admin=true`) dan `agent@katalis.app` (nama `Agent`, role `agent`), **password keduanya `password`** (revisi pemilik; menggantikan `batordev@katalis.app`/`batordev` dan `agentdemo` pada kode asli). `DatabaseSeeder` memanggil `RolePermissionSeeder` lalu `UserSeeder`.
> Catatan keamanan: password `password` hanya layak untuk dev/lokal. Jangan menjalankan seeder pada database berisi data.

## 9.5 Rahasia dan data sensitif

| Rahasia | Penyimpanan | Perlindungan |
|---|---|---|
| Konfigurasi AI (`AI_*`) dan API key AI (`OPENAI_API_KEY`, `OPENROUTER_API_KEY`, `ANTHROPIC_API_KEY`, `GEMINI_API_KEY`, `OLLAMA_API_KEY`) | `.env` saja | `config/ai.php`; tidak disimpan di DB, tidak ada UI untuk mengubahnya, key tidak pernah di-render/dilog (V7/V8) |
| `GHL_API_KEY` | `.env` saja | hanya di header `Authorization`; log hanya fingerprint 12 hex + panjang; `redactSensitive()` pada log payload/respons |
| `APP_KEY` | `.env` | **jangan regenerate pada database berisi data** (semua nilai `encrypted` tak terbaca); juga dasar HMAC image proxy |

AI Logs dan `SecretRedactor` dibatalkan bersama AI Center (V66); API key AI hanya di `.env` (T7) dan tidak pernah dirender/dilog.


## Kriteria penerimaan

Dipindah ke `acceptance_criteria.md` di folder ini.

## Celah dan asumsi selama eksekusi

| # | Bagian | Celah / asumsi / keputusan |
|---|---|---|
| G13 | spec T2 | View `users/*` dan form profil memakai `layouts/app` yang dibangun di T6. Di T2 hanya view tamu (`layouts/guest`, `auth/login`, `auth/lupa-password`, `auth/reset-password`) yang dibuat. `UserController@index/create/edit` merujuk view yang baru ada di T6 (tes T2 hanya mencakup `store/update/destroy`). |
| G14 | 09.2 / 09.6 | Peta rute→izin mencakup rute fitur lain (`/ai-center`, `/settings/*`, `/inbox`, `/escalations`, `/reports`) yang belum ada. T2 hanya membangun rute auth, profil, `users`, dan `dashboard`; tes 09.6 #1–#2 memakai rute *probe* bermiddleware yang sama. Butir 09.6 #6 (Gmail antar-pengguna → 403) membutuhkan `AuthorizesConversationAccess` (T6) dan rute Gmail (T4); ditunda. |
| G15 | 09.1 | Redirect login memakai rute `dashboard` yang baru dibangun di T10; T2 membuat `DashboardController` placeholder (menampilkan "Anda berhasil login sebagai Admin/Agent" menurut role, lihat V2) agar login berfungsi. T10 menggantinya. |
| G16 | 09.1 | Nama rute tidak ditentukan selain `login.index`/`dashboard`; dipilih `login.store`, `logout`, `lupa-password.{index,store}`, `reset-password.{index,store}`, `profil.{update,password}`, `users.*`. `bootstrap/app.php` (berkas T0) ditambah `redirectGuestsTo(login.index)` dan `redirectUsersTo(dashboard)`. Kunci flash diasumsikan `success`. |
| G17 | D10 | Pesan throttle tidak ditentukan SDD; dipakai "Terlalu banyak percobaan login. Silakan coba lagi dalam {n} detik." (5 percobaan/60 dtk per email+IP). Umur token 60 menit (mengikuti `config/auth.php passwords.users.expire`). |
| G18 | 09.4 | `DatabaseSeeder` bawaan kerangka (membuat "Test User") diganti: memanggil `RolePermissionSeeder` lalu `UserSeeder` (SDD hanya menyebut `UserSeeder`; urutan ini perlu karena `UserSeeder` memberi peran). |
| G29 | kode yang sudah dibangun | **sudah dibersihkan.** Semula kode lama masih memuat sisa Gmail yang belum dibersihkan (SDD sudah direvisi, kode belum): `config/gmail.php`; migrasi T1 `..._000001_create_gmail_tables`, kolom `gmail_*` pada `conversations`/`messages`, model `GmailAccount`/`GmailSetting`, relasi `Conversation::gmailAccount`, enum/tes terkait di `tests/Feature/ModelData/*`; izin `manage gmail` di `RolePermissionSeeder` (tetap, 20 izin); variabel `GOOGLE_*`/`GMAIL_*` di `.env.example`; entri jadwal Gmail bila ada. Pembersihan kode dikerjakan atas perintah pemilik; sisa yang sengaja dipertahankan: izin `manage gmail` (jumlah 20 izin) dan probe-nya di `PermissionTest`. |
| G36 | 09.1, 02.11 | Halaman tujuan: `User::homeRoute()` = `dashboard` untuk role `developer`; `inbox.index` untuk pengguna ber-izin `inbox` (agent); selain itu `dashboard` (pengguna tanpa peran tetap bisa membuka dashboard sementara). `GET /dashboard` oleh non-Admin dialihkan (302) ke halaman tujuannya, bukan 403. `GET /` tetap → `/dashboard` (agent: dua redirect). `redirectUsersTo` (halaman tamu) memakai halaman tujuan peran. Menu Dashboard hanya untuk role `developer`. |
