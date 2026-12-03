# T3 — Daftar Tugas (tasks)

> Prasyarat: T0 dan T1. Semua uji dengan `Http::fake`; tanpa key asli.

- [ ] **1. Audit konfigurasi**: `config/ai.php` hanya membaca enam `AI_*`; default; `AiProvider::apiKey()` membaca `ai.api_key`; `apiKeyEnvVariable()` = `AI_API_KEY`. (B4, B6, B7, B10)
- [ ] **2. Audit adapter**: OpenAI-compatible, Anthropic (`system` digabung, tanpa pesan `system` di `messages`), Gemini (role `assistant`→`model`, header `x-goog-api-key`). (B1, B2)
- [ ] **3. Audit `AiClientService`**: lantai 2048, `chat`/`json` (JSON dibungkus code fence ter-decode; rusak → `RuntimeException`), retry, `GenerateReplyException` + klasifikasi galat. (B3, B5, B8)
- [ ] **4. Audit tes** terhadap `acceptance_criteria.md`; tambahkan yang kurang (TDD). Pastikan tidak ada tabel `ai_models`/`ai_settings` dan `ai_logs` punya `provider`/`model`. (B6)
- [ ] **5. Laporan** (di bawah) dan berhenti.

## Laporan tahap (diisi agen setelah selesai)

| Item | Isi |
|---|---|
| Berkas dibuat/diubah | |
| Tes ditulis dan butir yang dicakup | |
| Perintah untuk pemilik | `php artisan test --filter=Ai`, `vendor/bin/pint --test` |
| Paket baru | |
| Asumsi/celah baru | (catat juga di tabel celah `spec.md`) |
| Status | Belum dijalankan/diuji. |
| Usulan pesan komit (Inggris, satu tahap satu komit) | |

Setelah laporan: **jangan commit**, berhenti dan tunggu pemilik (`../execution_with_superpowers.md` bagian 4, langkah 10).
