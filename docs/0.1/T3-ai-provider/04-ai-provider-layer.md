# 04 — Lapisan Provider AI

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

**[Direvisi V66, kontrak final di `../T7-konfigurasi-ai/SDD.md`]** API key kini **satu variabel `AI_API_KEY`** untuk provider aktif; tabel per provider di bawah adalah desain lama dan tidak dipakai lagi:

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

## 4.10 Kriteria penerimaan (lapisan AI)

1. Dengan `AI_PROVIDER=anthropic`, `chat()` mengirim `POST {base}/v1/messages` berisi `system` hasil gabungan pesan system, tanpa pesan `system` di `messages`.
2. Dengan provider `gemini`, role `assistant` dipetakan ke `model`, dan kunci API dikirim sebagai header `x-goog-api-key` (bukan query).
3. `AI_MAX_TOKENS=500` → request mengirim 2048; `4000` → 4000.
4. `AI_ENABLED=false` → `AiNotConfiguredException::disabled()` tanpa request. Key `.env` provider aktif kosong → `missingApiKey(provider)` (menyebut variabel, mis. `ANTHROPIC_API_KEY`). `AI_PROVIDER` tak dikenal → `invalidProvider()`.
5. Respons JSON dibungkus ```` ```json ```` tetap ter-decode oleh `json()`; JSON rusak → `RuntimeException`.
6. Konfigurasi hanya dari `.env`: tidak ada tabel `ai_models`/`ai_settings`, tidak ada rute `/settings/ai-config`, `ai_logs` punya `provider`/`model` (bukan `ai_model_id`); key tidak pernah muncul di HTML, log, atau respons, dan galat yang keluar dari klien tidak memuatnya.
7. Hanya key milik provider aktif yang dipakai; mengganti `AI_PROVIDER` mengganti key yang dipakai.
8. Request sementara gagal (429/5xx/koneksi) diulang hingga 3 kali; 401/403 tidak diulang.
9. Embedding hanya tersedia untuk provider `openai`/`openrouter` dengan key terisi; lainnya melempar `EmbeddingException::notConfigured`.
10. Mengganti konfigurasi AI = mengubah `.env` lalu `php artisan config:clear` dan restart worker. `APP_KEY` tidak memengaruhi konfigurasi AI (tidak ada lagi nilai terenkripsi untuk integrasi lain; Gmail dihapus, V9).
