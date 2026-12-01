# 09 — Autentikasi, Peran, Izin, Keamanan

> SDD 0.1 · Diaudit dari: `routes/web.php`, `bootstrap/app.php`, `app/Providers/AppServiceProvider.php`, `app/Models/User.php`, `app/Http/Controllers/{Auth/*,UserController,ProfilController}.php`,
> `app/Http/Requests/*`, `app/Http/Middleware/*`, `database/seeders/{RolePermissionSeeder,UserSeeder}.php`, `config/{auth,session,permission}.php`.

## 9.1 Autentikasi

- Guard `web` (session, tabel `sessions`, `SESSION_DRIVER=database`, `SESSION_LIFETIME=120` menit), provider `users` (Eloquent `App\Models\User`).
- **Login** `POST /login` (`LoginRequest`: `email` required|email, `password` required|string): `Auth::attempt($credentials, $request->remember)`; sukses → `session()->regenerate()` dan redirect `dashboard`; gagal → kembali dengan error `email`: `Email atau password yang Anda masukkan salah.` (`onlyInput('email')`). **Throttle (keputusan D10: diperbaiki; kode asli tidak punya):** `RateLimiter` per kunci `email|ip` (huruf kecil), maksimal 5 kegagalan per 60 detik; lewat batas → error `email`: `Terlalu banyak percobaan login. Silakan coba lagi dalam {n} detik.`; login sukses menghapus hitungan.
- **Halaman awal dan dashboard (revisi pemilik):** `GET /` dialihkan ke `/dashboard`; tamu diteruskan oleh middleware `auth` ke `login.index`, pengguna yang sudah login langsung ke dashboard (`guest` → redirect ke `dashboard`). Sebelum T10, `dashboard` adalah halaman sementara (view `dashboard`) berisi teks `Anda berhasil login sebagai Admin` (role `developer`) atau `Anda berhasil login sebagai Agent`, nama dan email pengguna, serta tombol **Logout** (form `POST /logout`); T10 menggantinya.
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
| **Developer-only (10)** | `manage everything`, `manage ai center`, `manage models`, `manage workflow`, `manage users`, `manage gmail`, `manage settings`, `manage reports`, `view ai logs`, `manage template variables` |

Developer memegang gabungan seluruh 20 izin.
**Fakta:** `manage settings`, `manage reports`, `view ai logs`, `manage template variables` dibuat tetapi **tidak dipakai** oleh rute mana pun; `AI Logs` dan `Template Variables` dilindungi `manage ai center`.

### Peta rute → izin (dari `routes/web.php`)

| Izin | Rute |
|---|---|
| `inbox` | seluruh `/inbox/*` dan `/gmail-inbox/*` (+ `nostore.json`) |
| `edit draft` | `PUT /inbox/drafts/{draft}` |
| `approve draft` | `POST /inbox/drafts/{draft}/approve`, `…/reject` |
| `generate ai` **atau** `regenerate ai` | `POST /inbox/{conversation}/drafts/generate` |
| `send email` | `POST /inbox/{conversation}/drafts/send` |
| `summarize thread` | `POST …/ai-tools/summarize` |
| `translate email` | `POST …/ai-tools/translate` |
| *(hanya `inbox`)* | `POST …/ai-tools/extract-info`, `…/sentiment` |
| `manage escalations` | `POST /inbox/{c}/escalate-dynamic|escalate-precheck|escalate-confirm`; seluruh `/escalations/*` |
| `manage escalations` **+** `manage ai center` | `POST /escalations/settings`, `POST|PUT|DELETE /escalations/types…` |
| `manage gmail` | `/settings/gmail-config/*` |
| `manage models` | (tidak dipakai rute mana pun sejak halaman AI Configuration dihapus, V8; izin tetap di seeder agar jumlah 20 tetap) |
| `manage ai center` | `/ai-center/*` kecuali Workflow |
| `manage workflow` | `/ai-center/workflows/*` |
| `view reports` | `GET /reports` |
| `manage users` | `/users` (resource kecuali `show`) |
| *(hanya `auth`)* | `/dashboard`, `/profil/*`, `/settings` (index), `/settings/gmail/{connect,callback}` dan `DELETE /settings/gmail/{gmailAccount}` |

Alias middleware (`bootstrap/app.php`): `admin` → `App\Http\Middleware\EnsureUserIsAdmin` (`abort_unless($user?->isAdmin(), 403)`; **tidak dipakai** di rute), `role` → Spatie `RoleMiddleware`, `permission` → Spatie `PermissionMiddleware`, `nostore.json` → `App\Http\Middleware\PreventJsonResponseCaching` (dibuat di T6).

## 9.3 Otorisasi data

- **Percakapan** (`AuthorizesConversationAccess::authorizeConversation`): percakapan dengan `ghl_conversation_id` **lolos untuk semua pengguna ber-izin `inbox`** (tidak ada kepemilikan per-pengguna di GHL); percakapan Gmail wajib `gmailAccount.user_id === auth user` atau 403.
- **Akun Gmail**: `DELETE /settings/gmail/{gmailAccount}` hanya pemilik (403 bila bukan). Daftar `/gmail-inbox`, dashboard "recent", dan badge sidebar hanya akun milik pengguna.
- **Kasus eskalasi**: tidak ada pembatasan per-pengguna selain izin `manage escalations`; siapa pun ber-izin dapat melihat/mengelola/**menghapus** semua kasus (`DELETE /escalations/{id}` — 07.5).
- **Manajemen pengguna** (`UserController`): `StoreUserRequest`/`UpdateUserRequest` — `name` req ≤255; `email` req email ≤255 unik (update mengabaikan diri sendiri); `password` (store: required, update: nullable) `Password::defaults()`; `role` ∈ {`developer`,`agent`}. `store` membuat user dengan `is_admin = (role==='developer')` lalu `syncRoles([role])`; `update` memperbarui nama/email/`is_admin` (+ password bila diisi) dan `syncRoles`; `destroy` menolak menghapus diri sendiri (`abort 403 'Tidak dapat menghapus akun Anda sendiri.'`). Flash: `Pengguna berhasil dibuat.` / `…diperbarui.` / `…dihapus.`
  `index` urut `name` dengan `roles`.
- `is_admin` pada `users` adalah legacy (kolom dipertahankan, tidak otoritatif).

## 9.4 Akun bawaan (seeder) — catatan keamanan

`UserSeeder` hanya membuat **dua akun** dan hanya bila belum ada (`firstOrCreate` per email; keputusan D9: diperbaiki, password akun yang sudah ada tidak pernah di-reset): `administrator@katalis.app` (nama `Administrator`, role `developer`, `is_admin=true`) dan `agent@katalis.app` (nama `Agent`, role `agent`), **password keduanya `password`** (revisi pemilik; menggantikan `batordev@katalis.app`/`batordev` dan `agentdemo` pada kode asli). `DatabaseSeeder` memanggil `RolePermissionSeeder` lalu `UserSeeder`.
> Catatan keamanan: password `password` hanya layak untuk dev/lokal. `DEPLOY.md` melarang seeding pada database produksi (lihat 10).

## 9.5 Rahasia dan data sensitif

| Rahasia | Penyimpanan | Perlindungan |
|---|---|---|
| Konfigurasi AI (`AI_*`) dan API key AI (`OPENAI_API_KEY`, `OPENROUTER_API_KEY`, `ANTHROPIC_API_KEY`, `GEMINI_API_KEY`, `OLLAMA_API_KEY`) | `.env` saja | `config/ai.php`; tidak disimpan di DB, tidak ada UI untuk mengubahnya, key tidak pernah di-render/dilog (V7/V8) |
| `gmail_accounts.access_token/refresh_token` | DB | `encrypted`, `$hidden` |
| `gmail_settings.client_secret` | DB | `encrypted`, `$hidden`; form tak menampilkan; kosong = pertahankan |
| `GHL_API_KEY` | `.env` saja | hanya di header `Authorization`; log hanya fingerprint 12 hex + panjang; `redactSensitive()` pada log payload/respons |
| `GOOGLE_CLIENT_SECRET` (env fallback) | `.env` | hanya terbaca bila tidak ada baris `gmail_settings` |
| `APP_KEY` | `.env` | **jangan regenerate pada database berisi data** (semua nilai `encrypted` tak terbaca); juga dasar HMAC image proxy |

AI Logs menampilkan `prompt/response` dengan `SecretRedactor` (06.9); prompt memuat data pelanggan (bukan kredensial).

## 9.6 Kriteria penerimaan (autentikasi & izin)

1. Pengguna `agent` login mendapat 403 pada `/ai-center/*`, `/users`, `/settings/gmail-config`, dan `POST /escalations/types`; dapat membuka `/inbox`, `/escalations`, `/reports`.
2. Pengguna `developer` lolos semua rute (termasuk bila izin tertentu dihapus dari role, karena `manage everything` + `Gate::before`).
3. Developer tidak dapat menghapus akunnya sendiri; email pengguna unik.
4. Login gagal menampilkan tepat pesan `Email atau password yang Anda masukkan salah.` dan mempertahankan input email.
5. Reset password dengan token salah/tidak ada/kedaluwarsa (>60 menit) gagal dengan pesan Indonesia di atas; token dihapus setelah dipakai.
6. Pengguna A tidak dapat membaca/mengunduh lampiran percakapan Gmail milik pengguna B (403); percakapan GHL tidak dibatasi per pengguna. *(Diuji setelah T4/T6: butuh `AuthorizesConversationAccess` dan rute Gmail.)*
7. Membuka `/` sebagai tamu menampilkan halaman login; login sebagai developer/agent menampilkan "Anda berhasil login sebagai Admin"/"…Agent"; tombol Logout mengembalikan ke login; judul kartu login mengikuti `APP_NAME`; `db:seed` hanya membuat `administrator@katalis.app` dan `agent@katalis.app` (password `password`).
8. Login dibatasi 5 kegagalan/menit per email+IP.

> **Pembagian tahap:** T2 membangun rute auth, profil, `users`, dan `dashboard` sementara. Rute/izin area lain (`/ai-center`, `/settings/*`, `/inbox`, `/escalations`, `/reports`) dipasang oleh tahap masing-masing; di T2 butir 1–2 diuji dengan rute uji (*probe*) bermiddleware yang sama. View `users/*` dan form profil memakai `layouts/app` sehingga dibuat di T6.
