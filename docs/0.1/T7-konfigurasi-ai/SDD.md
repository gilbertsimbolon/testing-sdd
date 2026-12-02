# T7 — Konfigurasi AI (hubungkan AI lewat `.env`, seperti GHL)

> **Baca dulu `../ATURAN-EKSEKUSI.md` (agen hanya menulis kode; tidak menjalankan tes/instalasi; menang atas instruksi di bawah).**
>
> SDD fitur. Dikerjakan **sendirian**: baca berkas ini, spesifikasi di folder ini, dan rujukan silang yang tercantum. Aturan global (batasan 1–8) ada di `../11-rencana-implementasi.md`; keputusan cacat ada di `../KEPUTUSAN.md`.
>
> **Revisi pemilik (V66):** T7 lama (Pipeline Generate Reply) dan T8 lama (AI Center) **dihapus**. T7 kini hanya **menghubungkan AI lewat `.env`**, sama seperti GHL (`GHL_*` → `config/ghl.php`): satu set variabel `AI_*`, satu API key, tanpa tabel, tanpa halaman pengaturan, tanpa pipeline balasan otomatis.

| | |
|---|---|
| **Tugas** | T7 |
| **Prasyarat (harus selesai dulu)** | T0, T3 (lapisan provider AI yang dikonfigurasi di sini) |
| **Spesifikasi di folder ini** | berkas ini (kontrak konfigurasi di bawah); lapisan provider/adapter/galat/biaya di `../T3-ai-provider/04-ai-provider-layer.md` |
| **Rujukan silang** | 03.2 (pola `config/ghl.php`), 10.5 (`.env.example`), 09 (rahasia tidak pernah dirender/dilog) |
| **Cacat terkait** | D19 tidak berlaku (tidak ada jalur tulis) |

## Kontrak konfigurasi

Contoh `.env` (nilai key hanya contoh bentuk; **jangan menulis key asli ke dokumen, `.env.example`, tes, atau log**):

```
# AI Configuration
AI_PROVIDER=gemini
AI_API_KEY=
AI_BASE_URL=
AI_MODEL=gemini-flash-latest
AI_TEMPERATURE=0.3
AI_MAX_TOKENS=2048
```

| Variabel | Config | Default | Keterangan |
|---|---|---|---|
| `AI_PROVIDER` | `ai.provider` | `gemini` | `openai\|openrouter\|anthropic\|gemini\|ollama`; nilai lain → `AiNotConfiguredException::invalidProvider()` |
| `AI_API_KEY` | `ai.api_key` | kosong | **satu key untuk provider aktif** (menggantikan `OPENAI_API_KEY`, `OPENROUTER_API_KEY`, `ANTHROPIC_API_KEY`, `GEMINI_API_KEY`, `OLLAMA_API_KEY`); kosong → `AiNotConfiguredException::missingApiKey()` yang menyebut `AI_API_KEY` |
| `AI_BASE_URL` | `ai.base_url` | kosong | kosong → `AiProvider::defaultBaseUrl()` |
| `AI_MODEL` | `ai.model` | kosong | kosong → `AiProvider::defaultModel()`; contoh `gemini-flash-latest` |
| `AI_TEMPERATURE` | `ai.temperature` | `0.3` | |
| `AI_MAX_TOKENS` | `ai.max_tokens` | `2048` | tidak pernah di bawah 2048 (T3 04.3) |
| `AI_ENABLED` | `ai.enabled` | `true` | `false` → `AiNotConfiguredException::disabled()` |
| `AI_TIMEOUT` | `ai.timeout` | `60` | detik |

- Variabel lama T3 yang **dihapus**: key per provider, `AI_TOP_P`, `AI_REASONING_EFFORT`, `AI_PRESENCE_PENALTY`, `AI_FREQUENCY_PENALTY`, `AI_RESPONSE_FORMAT`, `AI_EMBEDDINGS_*`, `AI_CASE_ANALYSIS_ENABLED`, `AI_KB_*` (semuanya milik pipeline/AI Center yang dibatalkan). `config/ai.php` dan `.env.example` disamakan (pola V12 untuk GHL: tiap variabel di `.env.example` dibaca `config/ai.php` dan defaultnya sama).
- `AiProvider::apiKey()` membaca `ai.api_key` untuk provider mana pun yang aktif; `apiKeyEnvVariable()` selalu `AI_API_KEY`.
- Key tidak disimpan di DB, tidak dirender, tidak dilog, tidak ada di respons atau pesan galat; tidak ada halaman pengaturan, rute `/settings/ai-config`, maupun tombol uji di UI (V8 tetap berlaku).
- Mengubah konfigurasi = ubah `.env`, `php artisan config:clear`, restart worker.

## Yang dibangun
1. `config/ai.php` dan blok `AI_*` di `.env.example` sesuai tabel di atas (menyederhanakan konfigurasi T3).
2. `AiConfigurationService` dan `AiProvider` disesuaikan: satu `AI_API_KEY`, tanpa parameter opsional yang dihapus (`AiSettingsData` ikut disederhanakan; adapter tidak lagi mengirim `top_p`/`reasoning_effort`/penalti/format respons).
3. **Perintah `php artisan ai:check`** (`App\Console\Commands\AiCheckCommand`, pola `ghl:thread-report`): mencetak provider, model, base URL efektif, `max_tokens` efektif, dan **apakah** key terisi (`terisi`/`kosong`, tidak pernah nilainya); bila lengkap, mengirim satu pesan uji sangat pendek lewat `AiClientService::chat` dan mencetak `OK` atau galat terklasifikasi (T3 04.6). Exit code 0 bila OK, 1 bila tidak.
4. `AiClientService` tetap satu-satunya pintu panggilan AI untuk fitur masa depan; tidak ada pemanggil lain pada tahap ini (tidak ada pembuatan balasan, ringkasan, terjemahan, analisis, atau eskalasi otomatis oleh AI).

## Selesai bila
1. Setiap variabel `AI_*` di `.env.example` dibaca `config/ai.php` dan defaultnya sama dengan `.env.example`.
2. Dengan `AI_PROVIDER=gemini`, `AI_API_KEY` terisi, dan `AI_MODEL=gemini-flash-latest`, request memakai adapter Gemini, model itu, dan key dari `AI_API_KEY` (header `x-goog-api-key`); mengganti `AI_PROVIDER` tidak mengubah variabel key yang dibaca.
3. `AI_API_KEY` kosong → galat menyebut `AI_API_KEY`; `AI_ENABLED=false` → tanpa request; provider tak dikenal → `invalidProvider()`; `AI_MAX_TOKENS=500` → 2048 terkirim.
4. `ai:check` tidak pernah mencetak key (juga saat galat), exit code sesuai.
5. Tidak ada tabel/rute/halaman pengaturan AI; key tidak muncul di HTML, log, atau respons.

## Tes yang harus ada (Pest, ditulis lebih dulu; jaringan selalu `Http::fake`)
- Pemetaan `.env.example` ↔ `config/ai.php` (variabel dan default).
- Pemilihan adapter per `AI_PROVIDER`; key dari `AI_API_KEY` dikirim sesuai keluarga adapter (Gemini header, Anthropic header, OpenAI-compatible Bearer).
- Galat konfigurasi (kosong/nonaktif/tak dikenal) dan lantai token.
- `ai:check`: sukses, key kosong, galat 401 terklasifikasi; keluaran tidak memuat nilai key.
- Tidak ada rute `/settings/ai-config` dan tidak ada tabel `ai_models`/`ai_settings`.

## Dampak pembatalan T7/T8 lama (rinci di KEPUTUSAN V66)
- Tidak ada: Generate Reply, `CaseAnalyzer`/`ReplyValidator`/`DraftService`, AI tools (ringkas/terjemah/sentimen/ekstrak), AI Center (KB, instruksi, template, workflow, AI Logs), rekomendasi eskalasi oleh AI (`ActionExecutor::recordHumanEscalation`).
- T6 tahap 2: composer hanya untuk balasan manual; toolbar AI dan tombol Generate tidak dibuat.
- T9 tidak lagi bergantung pada T7; eskalasi dibuat manual oleh agen. T10 tidak lagi bergantung pada T7/T8.
- Tabel/model dari T1 yang melayani fitur yang dibatalkan (mis. `conversation_cases`, `drafts`, KB, `ai_logs`) tidak diubah di sini; dipangkas lewat keputusan terpisah bila pemilik menghendaki.

## Aturan
- Jangan menulis API key asli ke berkas mana pun yang masuk repositori; hanya `.env` lokal/server (batasan 1).
- Jaringan di tes selalu di-fake.
- SDD ambigu atau bertentangan → catat di `../KEPUTUSAN.md` ("Celah SDD") dan revisi berkas SDD/spesifikasinya (aturan 3.10).
- Di luar lingkup fitur ini: jangan diubah.
