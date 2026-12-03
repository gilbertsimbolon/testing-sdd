# T3 — Kriteria Penerimaan (acceptance_criteria)

> Dijalankan **pemilik**. Agen hanya menulis kode dan tes dan melapor "ditulis, belum dijalankan" (lihat `../execution_with_superpowers.md`). Tahap selesai bila semua butir lolos.

## A. Selesai bila

kriteria 04.10 lolos (semua uji dengan `Http::fake`).


## B. Kriteria rinci


1. Dengan `AI_PROVIDER=anthropic`, `chat()` mengirim `POST {base}/v1/messages` berisi `system` hasil gabungan pesan system, tanpa pesan `system` di `messages`.
2. Dengan provider `gemini`, role `assistant` dipetakan ke `model`, dan kunci API dikirim sebagai header `x-goog-api-key` (bukan query).
3. `AI_MAX_TOKENS=500` → request mengirim 2048; `4000` → 4000.
4. (V66, V68) Key `AI_API_KEY` kosong → `missingApiKey()` yang menyebut `AI_API_KEY`. `AI_PROVIDER` tak dikenal → `invalidProvider()`. Tidak ada `AI_ENABLED`; AI dianggap aktif (`enabled=true` tetap).
5. Respons JSON dibungkus ```` ```json ```` tetap ter-decode oleh `json()`; JSON rusak → `RuntimeException`.
6. Konfigurasi hanya dari `.env`: tidak ada tabel `ai_models`/`ai_settings`, tidak ada rute `/settings/ai-config`, `ai_logs` punya `provider`/`model` (bukan `ai_model_id`); key tidak pernah muncul di HTML, log, atau respons, dan galat yang keluar dari klien tidak memuatnya.
7. (V66) Satu `AI_API_KEY` dipakai provider aktif mana pun; mengganti `AI_PROVIDER` tidak mengubah variabel key yang dibaca.
8. Request sementara gagal (429/5xx/koneksi) diulang hingga 3 kali; 401/403 tidak diulang.
9. (V67) `OpenAiEmbeddingClient` dan `AiCostEstimator` dibiarkan di kode tanpa pemakai; tesnya tetap dijaga sampai pemilik memutuskan pembersihan.
10. Mengganti konfigurasi AI = mengubah `.env` lalu `php artisan config:clear` dan restart worker. `APP_KEY` tidak memengaruhi konfigurasi AI (tidak ada lagi nilai terenkripsi untuk integrasi lain; Gmail dihapus, V9).

## C. Tes Pest yang harus ada (ditulis lebih dulu)

- Setiap provider dipetakan ke adapter yang benar; key dibaca dari `AI_API_KEY` (V66).
- Konfigurasi dibaca dari `config/ai.php` (default, fallback provider, lantai 2048, provider tak dikenal).
- Format request tiap keluarga adapter (OpenAI-compatible, Anthropic, Gemini); retry hanya 429/5xx.
- Klasifikasi galat; estimasi biaya; embedding.
- Tidak ada tabel `ai_models`/`ai_settings` dan `ai_logs` punya `provider`/`model`.


## Bukti selesai (diisi pemilik)

| Butir | Hasil | Tanggal |
|---|---|---|
| A | (diisi pemilik) | |
| B | (diisi pemilik) | |
| C | (diisi pemilik) | |
