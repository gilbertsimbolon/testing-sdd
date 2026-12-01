# 04 — Lapisan Provider AI

> SDD 0.1 · Diaudit dari: `app/Services/AI/*`, `app/Services/AI/Adapters/*`, `app/Enums/{AiProvider,AiConnectionStatus}.php`,
> `app/DataTransferObjects/Ai*.php`, `app/Models/{AiSetting,AiCenter/AiModel}.php`, `app/Http/Controllers/AiSettingsController.php`,
> `app/Exceptions/*`, `config/{ai,ai_pricing}.php`, `app/Services/Reports/AiCostEstimator.php`, `app/Providers/AppServiceProvider.php`,
> migrasi `ai_settings`, `ai_models`, `migrate_ai_setting_to_ai_models`.

> **Revisi pemilik (G25): API key AI hanya ada di `.env`, per provider (`config/ai.php` → `providers.<provider>.api_key`). Key tidak dinamis: tidak disimpan di database (kolom `api_key` dihapus dari `ai_models` dan `ai_settings`), tidak bisa diisi/diubah dari UI, dan tidak dienkripsi dengan `APP_KEY`. Hanya provider, model, dan parameter lain yang dikelola di `ai_models`.**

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
me-resolve dari container. Kontrak: `AiProviderAdapterInterface { chat(array $messages, AiSettingsData): AiChatResponse;
testConnection(AiSettingsData): AiConnectionTestResult }`.

### 4.1a API key per provider (hanya `.env`)

| Provider | Variabel `.env` | Config |
|---|---|---|
| `openai` | `OPENAI_API_KEY` | `ai.providers.openai.api_key` |
| `openrouter` | `OPENROUTER_API_KEY` | `ai.providers.openrouter.api_key` |
| `anthropic` | `ANTHROPIC_API_KEY` | `ai.providers.anthropic.api_key` |
| `gemini` | `GEMINI_API_KEY` | `ai.providers.gemini.api_key` |
| `ollama` | `OLLAMA_API_KEY` | `ai.providers.ollama.api_key` |

`AiProvider::apiKey()` membaca config itu (kosong → `null`); `AiProvider::apiKeyEnvVariable()` memberi nama variabelnya. Halaman 4.7 hanya menampilkan nama variabel dan status "Terisi/Belum diisi" per provider, serta lencana peringatan pada konfigurasi yang key-nya belum diisi. Mengganti key = mengubah `.env` (dan `php artisan config:clear` bila konfigurasi di-cache). Key tidak dilog, tidak dirender, dan tidak ada di DB.

---

## 4.2 DTO

- **`AiSettingsData`** (immutable): `provider, apiKey?` (diisi dari `.env`, bukan dari DB), baseUrl, model, temperature(float), maxTokens(int), timeout(int), enabled(bool),
  topP?, reasoningEffort?, presencePenalty?, frequencyPenalty?, responseFormat?(string 'text'|'json')`.
- **`AiChatResponse`**: `content(string), usage(array)=[], model?`; `toArray()` → `{content, usage, model}`.
- **`AiConnectionTestResult`**: `status(AiConnectionStatus), message`; `make(status, message=defaultMessage)`;
  `toArray()` → `{success, status(value), message}`.
- **`AiConnectionStatus`**: `connected, authentication_failed, invalid_api_key, invalid_base_url, timeout, provider_unreachable, error`
  dengan pesan default `Connected. | Authentication Failed. | Invalid API Key. | Invalid Base URL. | Timeout. | Provider Unreachable. | An unexpected error occurred.`

---

## 4.3 Sumber konfigurasi aktif (`AiConfigurationService`, singleton)

Dibaca sekali per request/job (memo `loaded`). **Sumber efektif** = `AiModel::default() ?? AiSetting::current()`:
- `AiModel::default()` = baris `ai_models` pertama dengan `is_default = true`. **Tidak** memeriksa `enabled`.
- `AiSetting::current()` = baris pertama `ai_settings` (tabel lama; cadangan).

| Getter | Nilai |
|---|---|
| `getProvider()` | `setting.provider ?? AiProvider::OpenAi` |
| `getApiKey()` | **`getProvider()->apiKey()`** = `config("ai.providers.{provider}.api_key")` dari `.env`; string kosong dianggap tidak ada (`null`). Tidak pernah dibaca dari DB |
| `getBaseUrl()` | `setting.base_url ?: provider.defaultBaseUrl()` |
| `getModel()` | `setting.model ?: provider.defaultModel()` |
| `getTemperature()` | `(float)(setting.temperature ?? 0.3)` |
| `getMaxTokens()` | **`max(setting.max_tokens ?? 0, 2048)`** — lantai 2048, karena respons Generate Reply berupa JSON `{reasoning:{~20 field}, reply_body}`; budget lebih kecil memotong JSON di tengah |
| `getTimeout()` | `setting.timeout ?? 60` |
| `getTopP/ReasoningEffort/PresencePenalty/FrequencyPenalty/ResponseFormat` | hanya bila sumber adalah `AiModel`, selain itu `null` (`response_format` → `->value`) |
| `isEnabled()` | `setting.enabled ?? false` (tanpa baris sama sekali → `false`) |
| `isConfigured()` | `filled(getApiKey())` |

`toSettingsData()` merangkai semuanya menjadi `AiSettingsData`.

**Fakta penting (diverifikasi dengan `grep`):**
- `AiConfigurationService::save()` (menulis hanya ke `AiSetting`) **tidak dipanggil dari mana pun** di `app/`, `routes/`, `resources/`. Pada bangun ulang metode ini **tidak dibuat** (G19); `AiConfigurationService` tidak punya jalur tulis.
- Halaman *Settings → AI Configuration* (`AiSettingsController`) menulis ke **`ai_models`**, yaitu baris
  yang benar-benar dibaca. Jadi pada kode saat ini baca dan tulis menuju baris yang sama.
- `ai_settings` hanya hidup sebagai tabel lama dan cadangan baca; migrasi
  `2026_07_28_152300_migrate_ai_setting_to_ai_models` menyalin baris `ai_settings` pertama (jika ada) ke
  `ai_models` sebagai `name='Migrated Default'`, `is_default=true`, (tanpa `api_key`: key tidak lagi disimpan di DB, G25),
  `status='published'`, `version=1`.
- **Catatan terhadap CLAUDE.md:** peringatan "dua tabel yang tidak sinkron" di CLAUDE.md menggambarkan keadaan
  sebelum halaman `ai-config` dialihkan ke `AiModel`. Pada kode saat ini jebakan itu hanya tersisa sebagai
  metode `save()` yang tidak terpakai. Reimplementasi **harus** menjaga invariannya: tidak boleh ada jalur tulis yang menuju baris yang tidak dibaca.

---

## 4.4 `AiClientService`

- `chat(array $messages): array`:
  1. `!config.isEnabled()` → `AiNotConfiguredException::disabled()` ("AI is not enabled. An administrator must enable it in Settings > AI Configuration.")
  2. `!config.isConfigured()` → `AiNotConfiguredException::missingApiKey(provider)` ("AI provider API key is not configured. Set {ENV_VARIABLE} in the server .env file.", mis. `OPENAI_API_KEY`)
  3. `factory.make(provider).chat(messages, settings)` → `->toArray()`.
  4. Exception apa pun: log `error` (`provider`, `message`) lalu lempar ulang.
- `json(array $messages): array`: `chat()` lalu `cleanJson(content)` (trim; buang awalan ```` ```json ````/```` ``` ```` dan akhiran ```` ``` ````),
  `json_decode(…, true)`; galat → log `error` dan `RuntimeException('AI provider returned invalid JSON: …')`.
- `testConnection(AiSettingsData)`: langsung ke `adapter.testConnection`.
- Format pesan: array `[{role: 'system'|'user'|'assistant', content}]`.

---

## 4.5 Adapter

### Dasar (`AbstractAiProviderAdapter`)
- `client(settings)`: `Http::baseUrl(rtrim(baseUrl,'/'))->timeout(settings.timeout)->acceptJson()->contentType('application/json')`.
- `retryTransientOnly()`: bukan `RequestException` → retry; `429` atau `>=500` → retry; selainnya tidak.
- `probe(callable)`: `ConnectionException` → status dari `classifyConnectionException` (pesan mengandung `timed out`/`timeout` → `Timeout`, selain itu `ProviderUnreachable`);
  response sukses → `Connected`; gagal → `classifyHttpStatus`: `401→InvalidApiKey`, `403→AuthenticationFailed`, `404→InvalidBaseUrl`, lainnya `Error`;
  pesan = `"{defaultMessage} (HTTP {status})"`.

### Keluarga OpenAI-compatible (`OpenAiCompatibleAdapter`; dipakai `OpenAi`, `OpenRouter`, `Ollama`)
- `POST /chat/completions`, `Authorization: Bearer {apiKey}`, `retry(3, 1000, retryTransientOnly)`, `->throw()`.
- Payload = `array_filter` (buang `null`) dari: `model, messages, temperature, max_tokens, top_p, reasoning_effort, presence_penalty, frequency_penalty`.
  Bila `responseFormat === 'json'` → tambah `response_format: {type: 'json_object'}`.
- Konten = `choices[0].message.content`; kosong → `RuntimeException("{label} returned an empty response.")`.
- Mengembalikan `AiChatResponse(trim(content), usage, model)`. Log `info` request (provider, model) dan response (provider, model, usage).
- `testConnection`: `GET /models` dengan bearer (`OpenAi`, `Ollama`); **`OpenRouter`: `GET /auth/key`** (karena `/models` publik, tidak memvalidasi key).

### Anthropic (`AnthropicAdapter`)
- `POST /v1/messages`; header `x-api-key: {apiKey}`, `anthropic-version: 2023-06-01`; `retry(3,1000,…)`.
- Semua pesan `role=system` digabung `"\n\n"` menjadi field `system` (null bila kosong); sisanya tetap di `messages`.
- Payload `array_filter`: `model, messages, system, temperature, max_tokens`. (Tidak mengirim `top_p`, penalti, dll.)
- Konten = gabungan `content[]` bertipe `text`; kosong → `RuntimeException('Anthropic Claude returned an empty response.')`. `usage` dari `usage`.
- `testConnection`: `GET /v1/models`.

### Gemini (`GeminiAdapter`)
- `POST /models/{model}:generateContent`; header `x-goog-api-key`; `retry(3,1000,…)`.
- `system` digabung ke `systemInstruction: {parts:[{text}]}`; sisanya `contents:[{role: assistant→'model' | lainnya→'user', parts:[{text}]}]`.
- `generationConfig: {temperature, maxOutputTokens: maxTokens}`.
- Konten = gabungan `candidates[0].content.parts[].text`; kosong → `RuntimeException('Google Gemini returned an empty response.')`.
  `usage` dari `usageMetadata`, `model` dari `modelVersion`.
- `testConnection`: `GET /models`.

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
| `AI_RESPONSE_TRUNCATED` | Balasan AI terpotong sebelum selesai. Naikkan "Max Tokens" pada model di AI Settings → Advanced → AI Models (disarankan 2048 atau lebih), lalu coba Generate lagi. — details `{fix:'increase_max_tokens'}` |
| `AI_AUTH_ERROR` | API key AI ditolak oleh penyedia layanan (mis. "API-key is blocked" / HTTP 401). Perbarui API key yang valid di file .env server (mis. OPENAI_API_KEY), lalu coba Generate lagi. — details `{fix:'update_api_key', provider_message}` |
| `AI_QUOTA_EXCEEDED` | Kuota atau saldo penyedia layanan AI sudah habis. Isi ulang saldo/kuota pada akun penyedia, atau ganti API key di file .env server. — details `{fix:'top_up_or_change_key', provider_message}` |

`AiResponseException extends GenerateReplyException` (konstruktor `message, errorCode='AI_PROVIDER_ERROR', details, previous`).
`EmbeddingException`: `notConfigured` ("No OpenAI-compatible AI provider is configured, so embeddings cannot be generated."),
`providerFailure(detail)` ("Embedding provider request failed: …"), `malformedResponse` ("Embedding provider returned a response without a usable vector.").

> Catatan fakta: teks galat merujuk "AI Settings → Advanced → AI Models" sedangkan menu yang aktif adalah
> *Settings → AI Configuration* (`/settings/ai-config`). Teks diwariskan apa adanya; reimplementasi boleh
> mempertahankannya agar perilaku identik.

---

## 4.7 Halaman Settings → AI Configuration (`/settings/ai-config`, `permission:manage models`)

Dua panel: form tambah/ubah (kiri), daftar konfigurasi (kanan) dengan Activate/Edit/Delete. Tepat satu baris adalah `is_default`.

| Aksi | Rute | Perilaku |
|---|---|---|
| index | `GET /` | `editing = ?edit=ID` → `findOrNew`; `models` urut `is_default` desc, `name` asc; kirim `providers=AiProvider::cases()`, `responseFormats=ResponseFormat::cases()` |
| store | `POST /` | validasi (lihat bawah); `AiModel::create`; jika `is_default` dicentang **atau belum ada default sama sekali** → `markAsDefault()`. Flash: "Konfigurasi AI berhasil ditambahkan." |
| update | `PUT /{aiModel}` | update (tidak ada `api_key`; field itu diabaikan); `is_default` dicentang → `markAsDefault()`. Flash: "Konfigurasi AI berhasil diperbarui." |
| activate | `POST /{aiModel}/activate` | set `enabled=true` + `markAsDefault()`. Flash: `"{name}" kini menjadi provider AI yang aktif.` |
| destroy | `DELETE /{aiModel}` | bila baris itu default **dan** jumlah baris >1 → error "Aktifkan konfigurasi lain terlebih dahulu sebelum menghapus yang sedang aktif."; selain itu hapus. Flash: "Konfigurasi AI dihapus." |
| test | `POST /test-connection` | lihat bawah |

`markAsDefault()`: semua baris lain `is_default=false`, baris ini `true`.

**Validasi `validated()`**: `name` required string ≤255; `provider` required `Rule::enum(AiProvider)`;
`base_url` nullable url ≤255; `model` nullable string ≤255; `temperature` required numeric 0..2; `top_p` nullable numeric 0..1;
`max_tokens` required integer 1..1.000.000; `reasoning_effort` nullable string ≤50; `presence_penalty`/`frequency_penalty` nullable numeric −2..2;
`response_format` required `Rule::enum(ResponseFormat)`; `timeout` required integer 1..600. Lalu `enabled = boolean('enabled', true)` dan `status = 'published'`.

**Test connection**: validasi `provider` (enum, required), `base_url` (url), `model`, `temperature` 0..2, `max_tokens` 1..1.000.000,
`timeout` 1..600, `ai_model_id` (exists di `ai_models`). Key = `.env` milik provider yang dipilih (`AiProvider::apiKey()`); kosong → HTTP 422 `{success:false, message:"API Key belum diisi di file .env ({ENV_VARIABLE})."}`. `ai_model_id` hanya dipakai untuk mengambil `base_url`/`model` baris itu.
`AiSettingsData` dibentuk dengan default: baseUrl = input ?? baris ?? default provider; model idem; temperature 0.3; maxTokens 2048; timeout 60; `enabled=true`.
Respons `result.toArray()` dengan HTTP 200 bila sukses, **422** bila gagal.

### Model `AiModel` / `AiSetting`
`AiModel` fillable: `name, provider, base_url, model, temperature, top_p, max_tokens, reasoning_effort, presence_penalty,
frequency_penalty, response_format, timeout, is_default, enabled, status, version`. Cast: `provider→AiProvider`,
float/int/bool, `response_format→ResponseFormat`, `status→PublishStatus`. Tidak ada kolom/cast `api_key`. Relasi `aiLogs()` hasMany.
`AiSetting` fillable: `provider, base_url, model, temperature, max_tokens, timeout, enabled` (tanpa `api_key`).

Kolom tabel `ai_models`: `name`, `provider` (default `openai`), `base_url`, `model`, `temperature` (decimal 3,2 default 0.3),
`top_p` (3,2 null), `max_tokens` (uint default 1200), `reasoning_effort`, `presence_penalty` (3,2 null), `frequency_penalty` (3,2 null),
`response_format` (default `text`), `timeout` (uint default 60), `is_default` (bool false), `enabled` (bool true), `status` (default `published`), `version` (uint 1), timestamps.
`ai_settings`: `provider` (default openai), `base_url`, `model`, `temperature` (3,2 0.3), `max_tokens` (uint 1200), `timeout` (uint 60), `enabled` (bool **false**), timestamps.

> Catatan: default kolom `max_tokens` 1200, tetapi nilai efektif tidak pernah di bawah 2048 (4.3).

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
Penggunaan saklar ini dijelaskan di dokumen 05.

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

1. Dengan baris `ai_models` default `provider=anthropic`, `chat()` mengirim `POST {base}/v1/messages` berisi `system` hasil gabungan pesan system, tanpa pesan `system` di `messages`.
2. Dengan provider `gemini`, role `assistant` dipetakan ke `model`, dan kunci API dikirim sebagai header `x-goog-api-key` (bukan query).
3. `max_tokens` tersimpan 500 → request mengirim 2048; tersimpan 4000 → 4000.
4. Tidak ada baris sama sekali → `AiNotConfiguredException::disabled()`. Ada baris tetapi key `.env` provider-nya kosong → `missingApiKey(provider)` (menyebut nama variabel, mis. `ANTHROPIC_API_KEY`).
5. Respons JSON dibungkus ```` ```json ```` tetap ter-decode oleh `json()`; JSON rusak → `RuntimeException`.
6. Key hanya dibaca dari `.env`: tabel `ai_models`/`ai_settings` tidak punya kolom `api_key`; form tidak punya input key (field `api_key` yang dikirim diabaikan); halaman hanya menampilkan nama variabel dan status "Terisi/Belum diisi"; key tidak pernah muncul di HTML, log, atau respons.
7. Menghapus konfigurasi default saat masih ada konfigurasi lain ditolak dengan pesan di 4.7.
8. Tes koneksi memakai probe berbeda untuk OpenRouter (`/auth/key`), Anthropic (`/v1/models`), selain itu `/models`; HTTP 401 → `invalid_api_key`, 404 → `invalid_base_url`.
9. Embedding hanya tersedia untuk provider `openai`/`openrouter`; lainnya melempar `EmbeddingException::notConfigured`.
10. Mengganti key AI = mengubah `.env` (lalu muat ulang konfigurasi/restart worker); tidak ada UI untuk itu. `APP_KEY` tidak lagi memengaruhi key AI (tetap memengaruhi token Gmail dan `client_secret`).
