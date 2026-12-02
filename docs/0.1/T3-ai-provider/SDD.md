# T3 — Lapisan Provider AI

> **Baca dulu `../ATURAN-EKSEKUSI.md` (agen hanya menulis kode; tidak menjalankan tes/instalasi; menang atas instruksi di bawah).**
>
> SDD fitur. Dikerjakan **sendirian**: baca berkas ini, spesifikasi di folder ini, dan rujukan silang yang tercantum. Aturan global (batasan 1–8) ada di `../11-rencana-implementasi.md`; keputusan cacat ada di `../KEPUTUSAN.md`.

| | |
|---|---|
| **Tugas** | T3 |
| **Prasyarat (harus selesai dulu)** | T0, T1 |
| **Spesifikasi di folder ini** | `04-ai-provider-layer.md` |
| **Rujukan silang (bagian di folder lain)** | 06 (AI Logs memakai hasil panggilan dan kolom `provider`/`model`) |
| **Cacat terkait (lihat KEPUTUSAN.md)** | D19 (`AiConfigurationService::save()`): tidak berlaku, tidak ada jalur tulis |

> **Revisi V66:** variabel konfigurasi disederhanakan di T7 (satu `AI_API_KEY`; parameter opsional, embedding, analisis, dan KB dihapus). **Revisi pemilik (V7/V8):** seluruh konfigurasi AI (provider, model, parameter, **dan API key**) hanya di `.env` → `config/ai.php`. Tidak ada tabel `ai_models`/`ai_settings`, tidak ada halaman *Settings → AI Configuration*, tidak ada rute `/settings/ai-config`.

## Yang dibangun
`AiProvider` (label, base URL/model bawaan, nama variabel key), DTO (`AiSettingsData`, `AiChatResponse`), `AiProviderFactory`, 3 keluarga adapter (5 provider), `AiConfigurationService` (membaca `config/ai.php`; lantai 2048 token), `AiClientService` (`chat`/`json`), `GenerateReplyException` + klasifikasi galat, `AiNotConfiguredException`, `OpenAiEmbeddingClient`, `AiCostEstimator`, `config/ai.php`, variabel AI di `.env.example`. Kunci API hanya dibaca dari `.env` (04.1a): tidak disimpan di DB, tidak dirender, tidak dilog.

## Selesai bila
kriteria 04.10 lolos (semua uji dengan `Http::fake`).

## Tes yang harus ada (Pest, ditulis lebih dulu)
- Setiap provider dipetakan ke adapter yang benar; key dibaca dari `.env` per provider.
- Konfigurasi dibaca dari `config/ai.php` (default, fallback provider, lantai 2048, provider tak dikenal).
- Format request tiap keluarga adapter (OpenAI-compatible, Anthropic, Gemini); retry hanya 429/5xx.
- Klasifikasi galat; estimasi biaya; embedding.
- Tidak ada tabel `ai_models`/`ai_settings` dan `ai_logs` punya `provider`/`model`.

## Aturan
- Salin teks/regex/seeder dari sumbernya (`database/seeders`); jangan menulis ulang dari ingatan. Jaringan di tes selalu di-fake.
- SDD ambigu atau bertentangan → catat di `../KEPUTUSAN.md` ("Celah SDD") dan revisi berkas SDD/spesifikasinya (aturan 3.10).
- Di luar lingkup fitur ini: jangan diubah.
