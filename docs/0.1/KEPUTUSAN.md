# Keputusan

> Tabel keputusan cacat D1–D19 diisi pemilik (lihat `cara-menjalankan-sdd-0.1.md`). Agen hanya menambah bagian "Celah SDD".

## Celah SDD

| # | Fitur | Butir | Celah / asumsi agen |
|---|---|---|---|
| G1 | T0 | `T0/SDD.md` vs `11-rencana` | Daftar T0 memuat `Dockerfile`, `entrypoint.sh`, compose dev/prod, nginx, sementara T11 juga memuat compose prod dan vhost nginx. Atas keputusan pemilik, `Dockerfile` dan `entrypoint.sh` ditunda ke T11. Asumsi agen: compose prod dan vhost nginx juga di T11; T0 hanya `docker-compose.yml` (dev). |
| G2 | T0 | 10.7 / 08.11 | `bootstrap/app.php` men-alias `admin` dan `nostore.json` ke `App\Http\Middleware\EnsureUserIsAdmin` dan `App\Http\Middleware\PreventJsonResponseCaching`. SDD hanya menyebut nama kelas, bukan namespace; kelasnya baru dibuat di T2/T6. Alias tidak error selama belum dipakai rute. |
| G3 | T0 | 04.9 | Bentuk array `config/ai_pricing.php` tidak ditentukan; dipilih `kunci => ['prompt' => x, 'completion' => y]` plus `default`. T3 harus menyesuaikan bila berbeda. |
| G4 | T0 | "composer test hijau" | `tests/Feature/ExampleTest.php` bawaan kerangka memanggil `GET /` (view `welcome` memakai `@vite`) dan dapat gagal tanpa `npm run build`. Tidak dihapus (butuh persetujuan); pemilik memutuskan. |
| G5 | T0 | 10.5 | `.env.example` mengisi `DB_CONNECTION=mysql`; tes memakai sqlite lewat `phpunit.xml`. `LOG_CHANNEL=stderr` hanya diberi catatan karena wajib untuk produksi saja. |
| G6 | T0 | D11, D12 | Tabel keputusan belum diisi. Agen mereproduksi perilaku SDD: tanpa `ATTR_SSL_VERIFY_SERVER_CERT` (`config/database.php` bawaan kerangka sudah memuat `ATTR_SSL_CA` saja), default kode `2021-07-28` dan `.env.example` `2021-04-15`. |
| G7 | T1 | `T1/SDD.md` "76 migrasi kronologis" | Riwayat 76 migrasi tidak tersedia di docs (hanya skema akhir dan beberapa nama migrasi). Agen menulis migrasi **terkonsolidasi per kelompok tabel** (13 berkas termasuk bawaan kerangka) dengan hasil akhir sesuai 01. Kriteria "hasil akhir identik" dipenuhi menurut spesifikasi, bukan jumlah berkas. |
| G8 | T1 | 01.3–01.7 | Banyak kolom tidak diberi tipe di 01. Asumsi: nama bertipe teks → `string`/`text` nullable; kolom jamak/struktur (`*_ids`, `*_steps`, `missing_info`, `raw_json`, `matched_*`) → `json` nullable; `analyses.customer_status` default `unknown`; `canvas_pan_x/y`, `position_x/y` → integer default 0; token/latency `uint` nullable; kolom "FK (null)" → `nullOnDelete`; `conversation_cases.stage` tanpa default. Tipe sebenarnya perlu dicocokkan dengan dump. |
| G9 | T1 | "dump `db_ai_email_assistant.sql` bila tersedia" | Dump tidak ada di repo; skema tidak dapat dibandingkan dengan dump. |
| G10 | T1 | 01.9 | `RecommendedActionType` tidak punya daftar nilai lengkap di docs (hanya sebagian di 05.11) sehingga enum itu tidak dibuat; ditunda ke T7. Tabel alias `coerce` enum kasus (05.13) juga ditunda ke T7. Enum lain dibuat sesuai 01.9/04.1/07.5. |
| G11 | T1 | Model | Namespace model tidak ditentukan; semua di `App\Models` (datar). Perilaku non-relasi (mis. `AiModel::default()`, `Escalation` aksesor, `Draft::wasEditedByAgent`, `activeEscalation()`, SLA kasus) milik T3/T7/T9 dan tidak dibuat. Factory/seeder tidak dibuat (di luar SDD; `CLAUDE.md` menyarankannya). |
| G12 | T1 | 01.1 | Migrasi Spatie (`2026_07_30_000000_create_permission_tables`) ditulis tangan mengikuti skema bawaan v6 dengan nama tabel dari `config('permission.*')` + nilai bawaan. **Jangan** `vendor:publish` migrasi Spatie (akan menggandakan tabel). `users.is_admin` ditambah lewat migrasi tersendiri karena migrasi `users` kerangka milik pemilik. |
