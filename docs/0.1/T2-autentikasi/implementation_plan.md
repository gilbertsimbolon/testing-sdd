# T2 — Rencana Implementasi (implementation_plan)

## Keadaan awal (diaudit statis, belum dijalankan)

| Komponen | Berkas di repo | Status |
|---|---|---|
| Controller | `app/Http/Controllers/Auth/*`, `UserController`, `ProfilController`, `DashboardController` (sementara) | ada |
| Request | `LoginRequest`, `ForgotPasswordRequest`, `ResetPasswordRequest`, `StoreUserRequest`, `UpdateUserRequest`, `UpdateProfileRequest`, `UpdatePasswordRequest` | ada |
| Middleware | `EnsureUserIsAdmin` (T0) | ada |
| Seeder | `RolePermissionSeeder`, `UserSeeder` (dua akun, `firstOrCreate`) | ada |
| View | `resources/views/auth/*`, `users/*`, `profile/*`, `dashboard.blade.php` | ada (dibangun T4/T6) |
| Tes | `tests/Feature/Auth/{LoginTest,PasswordResetTest,PermissionTest,ProfileTest,UserManagementTest,DashboardTest}.php` | ada |

## Keputusan yang mengikat (dari eksekusi)

- Nama peran di sistem tetap `developer`/`agent`; "Admin" hanya label tampilan (V2). `Gate::before` memberi `manage everything` kepada developer.
- D1 **reproduksi** (view `emails.lupa-password` tidak dibuat; `POST /lupa-password` tetap 500 setelah token ditulis, didokumentasikan tes), D9 **perbaiki** (`firstOrCreate`, password akun yang ada tidak di-reset), D10 **perbaiki** (throttle login 5/menit per email+IP; token reset kedaluwarsa 60 menit).
- Seeder hanya dua akun: `administrator@katalis.app` dan `agent@katalis.app` (password `password`, **hanya dev/lokal**; jangan seeding database berisi data).
- `GET /` → `/dashboard`; dashboard sementara menampilkan "Anda berhasil login sebagai Admin/Agent" + tombol Logout. Agent langsung ke Conversations (V11).
- Nama rute tidak ditentukan SDD awal; dipilih `login.index`, `login.store`, `logout`, `lupa-password.*`, `reset-password.*`, `profil.*`, `users.*` (G16).

## Urutan langkah

1. Audit seeder dan peta rute→izin terhadap spec 9.2 (tugas 1).
2. Audit alur autentikasi 9.1: login, logout, lupa/reset password, throttle (tugas 2).
3. Audit manajemen pengguna 9.3 dan profil (tugas 3).
4. Audit akun bawaan dan aturan rahasia 9.4–9.5 (tugas 4).
5. Tes dan laporan (tugas 5–6).

## Risiko

| Risiko | Mitigasi |
|---|---|
| Rute area lain belum ada saat T2 diuji | kriteria 1–2 diuji dengan rute uji (*probe*) bermiddleware yang sama (lihat acceptance) |
| Pesan galat login berbeda dari kontrak | tes mencocokkan teks persis |
| Password dev bocor ke produksi | catatan keamanan 9.4; seeder tidak dijalankan pada DB berisi data |
