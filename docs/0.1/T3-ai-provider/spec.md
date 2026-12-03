# T3 — Lapisan Provider AI: Spesifikasi (spec)

| | |
|---|---|
| **Tugas** | T3 |
| **Prasyarat (harus selesai dulu)** | T0, T1 |
| **Rujukan silang (bagian di folder lain)** | 06 (AI Logs memakai hasil panggilan dan kolom `provider`/`model`) |
| **Cacat terkait ** | D19 (`AiConfigurationService::save()`): tidak berlaku, tidak ada jalur tulis |

> **Revisi V66:** variabel konfigurasi disederhanakan di T7 (satu `AI_API_KEY`; parameter opsional, embedding, analisis, dan KB dihapus). **Revisi pemilik (V7/V8):** seluruh konfigurasi AI (provider, model, parameter, **dan API key**) hanya di `.env` → `config/ai.php`. Tidak ada tabel `ai_models`/`ai_settings`, tidak ada halaman *Settings → AI Configuration*, tidak ada rute `/settings/ai-config`.

## Lingkup (yang dibangun)
`AiProvider` (label, base URL/model bawaan, nama variabel key), DTO (`AiSettingsData`, `AiChatResponse`), `AiProviderFactory`, 3 keluarga adapter (5 provider), `AiConfigurationService` (membaca `config/ai.php`; lantai 2048 token), `AiClientService` (`chat`/`json`), `GenerateReplyException` + klasifikasi galat, `AiNotConfiguredException`, `OpenAiEmbeddingClient`, `AiCostEstimator`, `config/ai.php`, variabel AI di `.env.example`. Kunci API hanya dibaca dari `.env` (04.1a): tidak disimpan di DB, tidak dirender, tidak dilog.


## Spesifikasi rinci

> Bagian di bawah adalah isi spesifikasi bernomor yang sudah direvisi selama eksekusi. Nomor bagian dipertahankan karena dirujuk berkas lain.


> SDD 0.1 · Diaudit dari: `app/Services/AI/*`, `app/Services/AI/Adapters/*`, `app/Enums/AiProvider.php`,
> `app/DataTransferObjects/Ai*.php`, `app/Exceptions/*`, `config/{ai,ai_pricing}.php`,
> `app/Services/Reports/AiCostEstimator.php`, `app/Providers/AppServiceProvider.php`.
>
> **Revisi pemilik (V7/V8, G25–G26): seluruh konfigurasi AI, termasuk API key, hanya ada di `.env` → `config/ai.php`.** Tidak dinamis: tidak ada tabel `ai_models`/`ai_settings`, tidak ada halaman *Settings → AI Configuration*, tidak ada rute `/settings/ai-config`, dan key tidak pernah disimpan di database. Mengubah konfigurasi = mengubah `.env`, lalu `php artisan config:clear` dan restart queue worker. Bagian tentang halaman, tabel, dan "dua tabel yang tidak sinkron" di versi awal dokumen ini sudah dihapus.

Lapisan ini **agnostik provider**. Pemanggil memakai `AiClientService` (diikat sebagai
`AiClientInterface`); menambah provider = menambah case enum `AiProvider` + satu adapter,
**bukan** percabangan string di tempat pemanggilan.

---

## 4.1 Provider yang didukung (`AiProvider`, backed string enum)

| Case | value | label | defaultBaseUrl | defaultModel | Adapter |
|---|---|---|---|---|---|
| `OpenAi` | `openai` | OpenAI | `https://api.openai.com/v1` | `gpt-4o` | `OpenAiAdapter` |
| `OpenRouter` | `openrouter` | OpenRouter | `https://openrouter.ai/api/v1` | `openai/gpt-4o` | `OpenRouterAdapter` |
| `Anthropic` | `anthropic` | Anthropic Claude | `https://api.anthropic.com` | `claude-sonnet-4-5` | `AnthropicAdapter` |
| `Gemini` | `gemini` | Google Gemini | `https://generativelanguage.googleapis.com/v1beta` | `gemini-2.0-flash` | `GeminiAdapter` |
| `Ollama` | `ollama` | Ollama | `http://localhost:11434/v1` | `llama3.1` | `OllamaAdapter` |

`AiProviderFactory::make(AiProvider)` memetakan case → kelas adapter lewat `match` dan
me-resolve dari container. Kontrak: `AiProviderAdapterInterface { chat(array $messages, AiSettingsData): AiChatResponse }`.

### 4.1a Konfigurasi dari `.env` (`config/ai.php`)

| Variabel `.env` | Config | Default | Keterangan |
|---|---|---|---|
| `AI_ENABLED` | `ai.enabled` | `true` | `false` → `AiNotConfiguredException::disabled()` |
| `AI_PROVIDER` | `ai.provider` | `openai` | `openai\|openrouter\|anthropic\|gemini\|ollama`; nilai lain → `AiNotConfiguredException::invalidProvider()` |
| `AI_MODEL` | `ai.model` | kosong | kosong → `AiProvider::defaultModel()` |
| `AI_BASE_URL` | `ai.base_url` | kosong | kosong → `AiProvider::defaultBaseUrl()` |
| `AI_TEMPERATURE` | `ai.temperature` | `0.3` | |
| `AI_MAX_TOKENS` | `ai.max_tokens` | `2048` | nilai efektif tidak pernah di bawah 2048 (4.3) |
| `AI_TIMEOUT` | `ai.timeout` | `60` | detik |
| `AI_TOP_P`, `AI_REASONING_EFFORT`, `AI_PRESENCE_PENALTY`, `AI_FREQUENCY_PENALTY` | `ai.top_p`, … | kosong | kosong = tidak dikirim |
| `AI_RESPONSE_FORMAT` | `ai.response_format` | `text` | `text\|json`; nilai lain dianggap `text` |

**[Direvisi V66, kontrak final di `../T7-konfigurasi-ai/spec.md`]** API key kini **satu variabel `AI_API_KEY`** untuk provider aktif; tabel per provider di bawah adalah desain lama dan tidak dipakai lagi:

| Provider | Variabel `.env` | Config |
|---|---|---|
| `openai` | `OPENAI_API_KEY` | `ai.providers.openai.api_key` |
| `openrouter` | `OPENROUTER_API_KEY` | `ai.providers.openrouter.api_key` |
| `anthropic` | `ANTHROPIC_API_KEY` | `ai.providers.anthropic.api_key` |
| `gemini` | `GEMINI_API_KEY` | `ai.providers.gemini.api_key` |
| `ollama` | `OLLAMA_API_KEY` | `ai.providers.ollama.api_key` |

`AiProvider::apiKey()` membaca config itu (kosong → `null`); `AiProvider::apiKeyEnvVariable()` memberi nama variabelnya. Key tidak dilog, tidak dirender, tidak ada di DB, dan tidak dapat diubah dari UI.

---

## 4.2 DTO

- **`AiSettingsData`** (immutable): `provider, apiKey?` (dari `.env`), `baseUrl, model, temperature(float), maxTokens(int), timeout(int), enabled(bool), topP?, reasoningEffort?, presencePenalty?, frequencyPenalty?, responseFormat?(string 'text'|'json')`.
- **`AiChatResponse`**: `content(string), usage(array)=[], model?`; `toArray()` → `{content, usage, model}`.

---

## 4.3 Konfigurasi aktif (`AiConfigurationService`)

Hanya membaca `config('ai.*')` (4.1a); tanpa database, tanpa memo, **tanpa jalur tulis** (D19: `save()` tidak ada).

| Getter | Nilai |
|---|---|
| `getProvider()` | `AiProvider::tryFrom(ai.provider)`; tidak dikenal → `AiNotConfiguredException::invalidProvider(value)` |
| `getApiKey()` | `getProvider()->apiKey()` (key provider aktif dari `.env`) |
| `getBaseUrl()` | `ai.base_url` bila terisi, selain itu `provider.defaultBaseUrl()` |
| `getModel()` | `ai.model` bila terisi, selain itu `provider.defaultModel()` |
| `getTemperature()` | `(float) ai.temperature` |
| `getMaxTokens()` | **`max((int) ai.max_tokens, 2048)`** — lantai 2048, karena respons Generate Reply berupa JSON `{reasoning:{~20 field}, reply_body}`; budget lebih kecil memotong JSON di tengah |
| `getTimeout()` | `(int) ai.timeout` |
| `getTopP/ReasoningEffort/PresencePenalty/FrequencyPenalty()` | nilai config bila terisi, selain itu `null` |
| `getResponseFormat()` | `'json'` atau `'text'` (nilai tak dikenal → `'text'`) |
| `isEnabled()` | `(bool) ai.enabled` |
| `isConfigured()` | `filled(getApiKey())` |

`toSettingsData()` merangkai semuanya menjadi `AiSettingsData`. Konfigurasi dibaca langsung dari config pada tiap panggilan, sehingga worker antrean memakai nilai yang dimuat saat worker dimulai (ubah `.env` → `config:clear` → restart worker).

> **Catatan perubahan:** versi awal membaca `AiModel::default() ?? AiSetting::current()` dan mensyaratkan invarian "baca dan tulis menuju baris yang sama" (jebakan "dua tabel"). Dengan konfigurasi hanya di `.env`, kedua tabel dan jebakan itu hilang.

---

## 4.4 `AiClientService`

- `chat(array $messages): array`:
  1. `!config.isEnabled()` → `AiNotConfiguredException::disabled()` ("AI is not enabled. Set AI_ENABLED=true in the server .env file.")
  2. `!config.isConfigured()` → `AiNotConfiguredException::missingApiKey(provider)` ("AI provider API key is not configured. Set {ENV_VARIABLE} in the server .env file.", mis. `OPENAI_API_KEY`)
  3. `factory.make(provider).chat(messages, settings)` → `->toArray()`.
  4. Exception apa pun: log `error` (`provider`, `message`) lalu lempar ulang.
- `json(array $messages): array`: `chat()` lalu `cleanJson(content)` (trim; buang awalan ```` ```json ````/```` ``` ```` dan akhiran ```` ``` ````),
  `json_decode(…, true)`; galat → log `error` dan `RuntimeException('AI provider returned invalid JSON: …')`.
- Format pesan: array `[{role: 'system'|'user'|'assistant', content}]`.

---

## 4.5 Adapter

### Dasar (`AbstractAiProviderAdapter`)
- `client(settings)`: `Http::baseUrl(rtrim(baseUrl,'/'))->timeout(settings.timeout)->acceptJson()->contentType('application/json')`.
- `retryTransientOnly()`: bukan `RequestException` → retry; `429` atau `>=500` → retry; selainnya tidak.

### Keluarga OpenAI-compatible (`OpenAiCompatibleAdapter`; dipakai `OpenAi`, `OpenRouter`, `Ollama`)
- `POST /chat/completions`, `Authorization: Bearer {apiKey}`, `retry(3, 1000, retryTransientOnly)`, `->throw()`.
- Payload = `array_filter` (buang `null`) dari: `model, messages, temperature, max_tokens, top_p, reasoning_effort, presence_penalty, frequency_penalty`.
  Bila `responseFormat === 'json'` → tambah `response_format: {type: 'json_object'}`.
- Konten = `choices[0].message.content`; kosong → `RuntimeException("{label} returned an empty response.")`.
- Mengembalikan `AiChatResponse(trim(content), usage, model)`. Log `info` request (provider, model) dan response (provider, model, usage).

### Anthropic (`AnthropicAdapter`)
- `POST /v1/messages`; header `x-api-key: {apiKey}`, `anthropic-version: 2023-06-01`; `retry(3,1000,…)`.
- Semua pesan `role=system` digabung `"\n\n"` menjadi field `system` (null bila kosong); sisanya tetap di `messages`.
- Payload `array_filter`: `model, messages, system, temperature, max_tokens`. (Tidak mengirim `top_p`, penalti, dll.)
- Konten = gabungan `content[]` bertipe `text`; kosong → `RuntimeException('Anthropic Claude returned an empty response.')`. `usage` dari `usage`.

### Gemini (`GeminiAdapter`)
- `POST /models/{model}:generateContent`; header `x-goog-api-key`; `retry(3,1000,…)`.
- `system` digabung ke `systemInstruction: {parts:[{text}]}`; sisanya `contents:[{role: assistant→'model' | lainnya→'user', parts:[{text}]}]`.
- `generationConfig: {temperature, maxOutputTokens: maxTokens}`.
- Konten = gabungan `candidates[0].content.parts[].text`; kosong → `RuntimeException('Google Gemini returned an empty response.')`.
  `usage` dari `usageMetadata`, `model` dari `modelVersion`.

---

## 4.6 Klasifikasi galat Generate Reply (`GenerateReplyException`)

Galat provider diterjemahkan oleh `GenerateReplyException::fromProviderFailure(Throwable)` (urutan pemeriksaan penting):
1. Pesan mengandung `timed out|timeout|time-out|operation timed out` → `AI_TIMEOUT`; kelas `ConnectionException` tanpa kata timeout → `AI_PROVIDER_ERROR` (detail `connection`).
2. HTTP 401/403, atau pesan mengandung `api-key is blocked|api key is blocked|invalid_api_key|invalid api key|incorrect api key|invalid x-api-key|unauthorized|authentication` → `AI_AUTH_ERROR`.
3. HTTP 402, atau `insufficient_quota|insufficient quota|exceeded your current quota|billing|payment required` → `AI_QUOTA_EXCEEDED`.
4. Selain itu `AI_PROVIDER_ERROR` dengan detail pesan.

Status HTTP diambil dari `$e->response->status()`, atau regex `status code (\d{3})` pada pesan. Detail provider = `response.json().error.message ?? .message ?? $e->getMessage()`.

Kode galat dan pesan (Indonesia) yang dirender ke pengguna:

| `errorCode` | Pesan |
|---|---|
| `MISSING_CONVERSATION` | Percakapan ini belum memiliki pesan yang dapat dianalisis AI. Tunggu pesan masuk dari pelanggan, atau jawab secara manual. |
| `NO_CUSTOMER_MESSAGE` | (tanpa `sinceLastReply`) Percakapan ini belum memiliki pesan dari pelanggan untuk dibalas. AI tidak akan membuat balasan tanpa ada permintaan dari pelanggan. — (dengan `sinceLastReply`) Belum ada pesan baru dari pelanggan sejak balasan terakhir. Tidak ada yang perlu dibalas untuk saat ini. — details `{next_best_action:'no_action'}` |
| `NO_KNOWLEDGE` | Knowledge Base belum dikonfigurasi. Tambahkan minimal satu knowledge di AI Knowledge → Knowledge Base sebelum AI dapat membuat balasan yang aman, atau jawab secara manual. |
| `AI_PROVIDER_ERROR` | Layanan AI sedang tidak tersedia atau mengembalikan respons yang tidak valid. Silakan coba lagi sebentar lagi. |
| `AI_TIMEOUT` | AI membutuhkan waktu terlalu lama untuk merespons. Silakan coba lagi. |
| `AI_RESPONSE_TRUNCATED` | Balasan AI terpotong sebelum selesai. Naikkan `AI_MAX_TOKENS` di file .env server (disarankan 2048 atau lebih), lalu coba Generate lagi. — details `{fix:'increase_max_tokens'}` |
| `AI_AUTH_ERROR` | API key AI ditolak oleh penyedia layanan (mis. "API-key is blocked" / HTTP 401). Perbarui API key yang valid di file .env server (mis. OPENAI_API_KEY), lalu coba Generate lagi. — details `{fix:'update_api_key', provider_message}` |
| `AI_QUOTA_EXCEEDED` | Kuota atau saldo penyedia layanan AI sudah habis. Isi ulang saldo/kuota pada akun penyedia, atau ganti API key di file .env server. — details `{fix:'top_up_or_change_key', provider_message}` |

`AiResponseException extends GenerateReplyException` (konstruktor `message, errorCode='AI_PROVIDER_ERROR', details, previous`).
`EmbeddingException`: `notConfigured` ("No OpenAI-compatible AI provider is configured, so embeddings cannot be generated."),
`providerFailure(detail)` ("Embedding provider request failed: …"), `malformedResponse` ("Embedding provider returned a response without a usable vector.").

> Catatan: teks galat tidak lagi merujuk halaman pengaturan (tidak ada); semuanya mengarah ke file `.env` server.

---

## 4.7 Tidak ada halaman pengaturan AI

Tidak ada halaman *Settings → AI Configuration*, rute `/settings/ai-config`, controller, form request, maupun tombol "Test Connection". Semua pengaturan AI diubah lewat `.env` (4.1a). Izin `manage models` tetap ada di `RolePermissionSeeder` (jumlah izin tetap 20, 09.2) tetapi tidak dipakai rute mana pun.

Untuk memeriksa konfigurasi, pemilik memakai alat Laravel biasa (mis. `php artisan config:show ai`, tanpa menampilkan key) atau memicu Generate Reply; kegagalan key/provider muncul sebagai `AI_AUTH_ERROR` / `AI_PROVIDER_ERROR` (4.6) atau `AiNotConfiguredException` (4.4).

Tabel `ai_models` dan `ai_settings` **tidak ada**. `ai_logs` mencatat provider dan model yang dipakai pada kolom string `provider` dan `model` (menggantikan `ai_model_id`).

---

---

## 4.8 Embedding (`OpenAiEmbeddingClient`, `EmbeddingClientInterface`)

Diikat `EmbeddingClientInterface → OpenAiEmbeddingClient`. Kontrak: `embed(array $texts): array`, `embedOne(string)`, `isAvailable()`, `model()`.
- `isAvailable()`: API key `.env` provider aktif terisi **dan** provider aktif ∈ {`OpenAi`, `OpenRouter`}. Tidak ada rahasia terpisah; memakai key `.env` + base URL provider aktif.
- `model()`: `config('ai.embeddings.model')` (default `text-embedding-3-small`); bila provider `OpenRouter` dan nama tanpa `/` → awalan `openai/`.
- `embed(texts)`: kosong → `[]`; tidak tersedia → `EmbeddingException::notConfigured`; `POST {baseUrl}/embeddings` `{model, input: texts}`,
  bearer, `timeout(config.getTimeout())`; kegagalan transport/HTTP → `providerFailure("HTTP {status} {500 char awal body}")`; `data` kosong/bukan array → `malformedResponse`;
  baris diurutkan ulang menurut `index`; tiap `embedding` harus array tidak kosong (di-`floatval`); jumlah vektor harus sama dengan jumlah teks.

Saklar `config/ai.php` (semua non-rahasia):

| Kunci | Env | Default |
|---|---|---|
| `embeddings.enabled` | `AI_EMBEDDINGS_ENABLED` | `true` |
| `embeddings.model` | `AI_EMBEDDINGS_MODEL` | `text-embedding-3-small` |
| `embeddings.batch_size` | `AI_EMBEDDINGS_BATCH_SIZE` | `96` |
| `analysis.enabled` | `AI_CASE_ANALYSIS_ENABLED` | **`false`** |
| `kb.semantic_retrieval` | `AI_KB_SEMANTIC_RETRIEVAL` | **`false`** |
| `kb.semantic_weight` | `AI_KB_SEMANTIC_WEIGHT` | `0.65` |
| `kb.keyword_weight` | `AI_KB_KEYWORD_WEIGHT` | `0.35` |
| `kb.min_combined_score` | `AI_KB_MIN_COMBINED_SCORE` | `0.15` |
| `kb.product_match_boost` | `AI_KB_PRODUCT_MATCH_BOOST` | `0.10` |

Key rahasia provider (4.1a) berada di `ai.providers.*.api_key`, bukan di tabel saklar ini.
Pemakai saklar ini (pipeline) dibatalkan di V66; embedding tidak dibangun lagi di T7.

---

## 4.9 Estimasi biaya (`AiCostEstimator`, `config/ai_pricing.php`)

`estimate(modelName, promptTokens, completionTokens)` = `round(prompt/1000 × rate.prompt + completion/1000 × rate.completion, 4)`.
Tarif dipilih dengan mencocokkan `strtolower(modelName)` mengandung kunci tabel (**kecocokan pertama menurut urutan array menang**), kalau tidak ada → `default`.

| Kunci | prompt / 1K | completion / 1K |
|---|---|---|
| `gpt-5.5-mini` | 0.00025 | 0.00100 |
| `gpt-5.5` | 0.00500 | 0.01500 |
| `gpt-4o-mini` | 0.00015 | 0.00060 |
| `gpt-4o` | 0.00250 | 0.01000 |
| `claude` | 0.00300 | 0.01500 |
| `gemini` | 0.00025 | 0.00100 |
| *(default)* | 0.00100 | 0.00300 |

Bentuk `config/ai_pricing.php`: array berurutan `kunci => ['prompt' => float, 'completion' => float]` dengan kunci terakhir `default`.

Urutan array dipertahankan agar `gpt-5.5-mini` diperiksa sebelum `gpt-5.5`, dan `gpt-4o-mini` sebelum `gpt-4o`.

---


## Kriteria penerimaan

Dipindah ke `acceptance_criteria.md` di folder ini.

## Celah dan asumsi selama eksekusi

| # | Bagian | Celah / asumsi / keputusan |
|---|---|---|
| G19 | 04.3 / D19 | D19 (`AiConfigurationService::save()` tanpa pemanggil) belum diputuskan pemilik. Agen **tidak membuat** `save()`: tanpa pemanggil, metode itu hanya jebakan tulis ke `ai_settings` yang tidak dibaca (04.3 mewajibkan invarian "tidak ada jalur tulis ke baris yang tidak dibaca"). Halaman AI Configuration menulis ke `ai_models`. Bila pemilik memilih "reproduksi", `save()` perlu ditambahkan. |
| G20 | 04.7 vs T6 | Halaman *Settings → AI Configuration* butuh `layouts/app` (T6). Seperti dashboard placeholder (V5), view `settings/ai-config.blade.php` dibuat mandiri (HTML penuh, Bootstrap CDN, navbar sederhana) dan diganti memakai layout T6 nanti. Rute `settings.ai-config.{index,store,update,activate,destroy,test}` di bawah `permission:manage models`. |
| G21 | 04.6 | Bentuk `details` untuk `AI_PROVIDER_ERROR` tidak ditentukan selain "detail pesan"/"connection"; dipakai `['detail' => ...]`. `AI_AUTH_ERROR`/`AI_QUOTA_EXCEEDED` memakai `fix` + `provider_message` sesuai SDD. Pembuat galat statis (`missingConversation`, `noCustomerMessage`, `noKnowledge`, `timeout`, `responseTruncated`, ...) dibuat di `GenerateReplyException` agar T7 memakainya; `AiResponseException` dipakai untuk galat provider. |
| G22 | 04.4 | Log `error` di `AiClientService::chat()` hanya membungkus panggilan adapter; galat "AI tidak aktif/key kosong" dilempar tanpa log (itu kondisi konfigurasi, bukan kegagalan provider). `json()` juga menolak hasil decode yang bukan array/objek. |
| G23 | 04.3 | `AiConfigurationService` didaftarkan `scoped` (bukan `singleton`) agar memo "sekali per request/job" ikut reset per job antrean; ada `reload()` untuk tes. `AiClientInterface` dan `EmbeddingClientInterface` di-bind di `AppServiceProvider`; kontrak ditaruh di `app/Services/AI/` (tanpa folder dasar baru). |
| G24 | 04.5 | Konten Anthropic/Gemini digabung dengan `''` (tanpa pemisah), lalu di-`trim`. Anthropic tidak mengirim `system` bila kosong; Gemini tidak mengirim `systemInstruction` bila kosong. |
| G25 | V7 / 04.1a | Satu variabel per provider (`OPENAI_API_KEY`, `OPENROUTER_API_KEY`, `ANTHROPIC_API_KEY`, `GEMINI_API_KEY`, `OLLAMA_API_KEY`) di `config/ai.php` → `providers.*.api_key`, karena halaman mengelola beberapa konfigurasi berbeda provider. Kolom `api_key` dihapus dari `ai_models` dan `ai_settings` lewat migrasi baru `2026_12_01_000001_drop_api_key_from_ai_tables` (bukan dengan mengubah migrasi T1 yang mungkin sudah dijalankan pemilik). Cast `encrypted`/`hidden` untuk `api_key` dihapus dari `AiModel` dan `AiSetting`. Halaman tidak punya input key; hanya menampilkan nama variabel + status Terisi/Belum diisi. Test connection memakai key `.env` provider terpilih; bila kosong, 422 `API Key belum diisi di file .env ({VAR}).` `AiNotConfiguredException::missingApiKey()` kini menerima provider dan menyebut variabelnya. Pesan `AI_AUTH_ERROR`/`AI_QUOTA_EXCEEDED` kini mengarah ke file `.env` (bukan AI Settings). Hal ini menggantikan G19 butir "tulis ke `ai_models`" untuk key; G19 (`save()` tidak dibuat) tetap. Data lama: bila ada key tersimpan di DB pada lingkungan yang sudah ber-data, pindahkan manual ke `.env` **sebelum** `migrate` (kolom dihapus tanpa menyalin). |
| G26 | V8 / 04.1a, 04.3, 04.7 | (1) Variabel baru: `AI_ENABLED` (default `true`), `AI_PROVIDER` (default `openai`), `AI_MODEL`, `AI_BASE_URL`, `AI_TEMPERATURE`, `AI_MAX_TOKENS`, `AI_TIMEOUT`, `AI_TOP_P`, `AI_REASONING_EFFORT`, `AI_PRESENCE_PENALTY`, `AI_FREQUENCY_PENALTY`, `AI_RESPONSE_FORMAT`; nama-nama ini dipilih agen. Hanya key milik provider aktif yang dipakai. (2) `AI_PROVIDER` tak dikenal → `AiNotConfiguredException::invalidProvider()` (bukan jatuh diam-diam ke OpenAI). (3) Tabel `ai_models`/`ai_settings` dihapus dari migrasi T1 (`..._000003`), model `AiModel`/`AiSetting` dihapus. `ai_logs.ai_model_id` (FK) diganti dua kolom string `provider` dan `model` (migrasi `..._000005`, model `AiLog` tanpa relasi `aiModel`). Migrasi T1 diedit langsung (bukan migrasi baru) sehingga DB yang sudah ter-migrasi perlu `php artisan migrate:fresh --seed` (hanya dev/lokal). (4) `testConnection`, `AiConnectionTestResult`, controller, form request, view, rute, dan tes halaman dihapus (dead code tanpa halaman). Enum `AiConnectionStatus` dibiarkan (milik T1, dicek `EnumValuesTest`) tetapi tidak dipakai; pemilik boleh menghapusnya bersama tesnya. (5) Izin `manage models` tetap di `RolePermissionSeeder` agar jumlah 20 izin dan `PermissionTest` tidak berubah; tidak dipakai rute mana pun. (6) T7 dan T10 dirujuk ulang: `AiLog.provider/model` diisi dari `config('ai.provider')`/`getModel()`; dashboard memakai `AiConfigurationService` dan mengelompokkan `model_usage` per `ai_logs.provider + model`. (7) Konfigurasi dibaca langsung dari `config()` (tanpa memo/scoped); worker antrean memakai nilai saat dimulai, jadi ubah `.env` → `config:clear` → restart worker. |
