# T3 — Rencana Implementasi (implementation_plan)

## Keadaan awal (diaudit statis, belum dijalankan)

| Komponen | Berkas di repo | Status |
|---|---|---|
| Klien AI | `app/Services/AI/{AiClientInterface,AiClientService,AiConfigurationService,AiProviderFactory,AiProviderAdapterInterface}.php`, `Adapters/*` | ada |
| Embedding | `EmbeddingClientInterface`, `OpenAiEmbeddingClient` | ada, **tanpa pemakai** (V67) |
| Biaya | `AiCostEstimator`, `config/ai_pricing.php` | sisa, **tanpa pemakai** (V67, V76) |
| Enum | `app/Enums/AiProvider.php` (`AiConnectionStatus` tak dipakai) | ada |
| Config | `config/ai.php` (enam variabel `AI_*`, V68) | ada |
| Tes | `tests/Feature/Ai/{AiClientServiceTest,AiConfigurationServiceTest,AiCostEstimatorTest,GenerateReplyExceptionTest,OpenAiEmbeddingClientTest}.php` | ada |

## Keputusan yang mengikat (dari eksekusi)

- **Seluruh konfigurasi AI hanya di `.env`** (V7, V8): tidak ada tabel `ai_models`/`ai_settings`, halaman pengaturan, rute `/settings/ai-config`, atau tombol uji koneksi. `ai_logs` memakai `provider` dan `model` (string).
- **Satu `AI_API_KEY`** untuk provider aktif; **enam variabel** `AI_PROVIDER`, `AI_API_KEY`, `AI_BASE_URL`, `AI_MODEL`, `AI_TEMPERATURE`, `AI_MAX_TOKENS` (V66, V68). Nilai lain di `config/ai.php` tetap.
- Provider tak dikenal → `AiNotConfiguredException::invalidProvider()`, bukan jatuh diam-diam ke OpenAI (G26).
- Lantai token efektif 2048. Retry hanya untuk 429/5xx/koneksi (maks 3×); 401/403 tidak diulang.
- Kode tak terpakai (embedding, biaya, parameter opsional) **dibiarkan** agar tes tetap utuh; pembersihannya keputusan pemilik terpisah.
- Mengubah konfigurasi: ubah `.env` → `php artisan config:clear` → restart worker; `APP_KEY` tidak memengaruhi konfigurasi AI.

## Urutan langkah

1. Audit `config/ai.php` dan `AiProvider` terhadap kontrak T7 dan spec 4.1a–4.3 (tugas 1).
2. Audit adapter per keluarga dan format request (tugas 2).
3. Audit klasifikasi galat dan retry (tugas 3).
4. Audit tes terhadap kriteria 4.10 yang sudah direvisi (tugas 4); laporan (tugas 5).

## Risiko

| Risiko | Mitigasi |
|---|---|
| Spec 4.x lama masih menyebut key per provider dan `AI_ENABLED` | kriteria di `acceptance_criteria.md` sudah direvisi; bagian rinci 4.x yang bertentangan dianggap tidak berlaku (lihat tabel celah) |
| Key asli tertulis di berkas/tes/log | batasan global 1; tes memakai key palsu |
