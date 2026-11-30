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
