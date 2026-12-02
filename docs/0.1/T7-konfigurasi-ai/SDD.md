# T7 — Konfigurasi AI dan Ringkasan Eskalasi

> **Baca dulu `../ATURAN-EKSEKUSI.md` (agen hanya menulis kode; tidak menjalankan tes/instalasi; menang atas instruksi di bawah).**
>
> SDD fitur. Dikerjakan **sendirian**: baca berkas ini, spesifikasi di folder ini, dan rujukan silang yang tercantum. Aturan global (batasan 1–8) ada di `../11-rencana-implementasi.md`; keputusan cacat ada di `../KEPUTUSAN.md`.
>
> **Revisi pemilik (V66–V68):** T7 lama (Pipeline Generate Reply) dan T8 lama (AI Center) **dihapus** (V66). T7 kini (1) **menghubungkan AI lewat `.env`** seperti GHL (`GHL_*` → `config/ghl.php`) dengan **hanya enam variabel `AI_*`** dan satu API key (V66, V68), dan (2) memakai AI untuk **meringkas seluruh percakapan menjadi alasan dan detail masalah eskalasi**, dipicu tombol eskalasi di header thread T6 (V67). Tanpa tabel, tanpa halaman pengaturan, tanpa pipeline balasan otomatis.

| | |
|---|---|
| **Tugas** | T7 |
| **Prasyarat (harus selesai dulu)** | T0, T2 (izin), T3 (lapisan provider AI), T5 (membaca percakapan GHL), T6 (modal eskalasi di header thread) |
| **Spesifikasi di folder ini** | berkas ini; lapisan provider/adapter/galat/biaya di `../T3-ai-provider/04-ai-provider-layer.md`; modal di `../T6-inbox-antarmuka/08-antarmuka-dan-operasional.md` (kolom tengah, butir 1) |
| **Rujukan silang** | 03.2 (pola `config/ghl.php`), 03.4 (`GhlThreadLoader`), 10.5 (`.env.example`), 09.3 (otorisasi percakapan), T8 (kasus eskalasi tempat hasil kelak disimpan) |
| **Cacat terkait** | D19 tidak berlaku (tidak ada jalur tulis konfigurasi) |

## Kontrak konfigurasi

`.env` (contoh bentuk; **jangan menulis key asli ke dokumen, `.env.example`, tes, atau log**):

```
AI_PROVIDER=gemini
AI_API_KEY=
AI_BASE_URL=
AI_MODEL=gemini-flash-latest
AI_TEMPERATURE=0.3
AI_MAX_TOKENS=2048
```

| Variabel | Config | Default | Keterangan |
|---|---|---|---|
| `AI_PROVIDER` | `ai.provider` | `gemini` | `gemini\|openai\|openrouter\|anthropic\|ollama`; nilai lain → `AiNotConfiguredException::invalidProvider()` |
| `AI_API_KEY` | `ai.api_key` | kosong | **satu key untuk provider aktif** (menggantikan key per provider); kosong → `AiNotConfiguredException::missingApiKey()` yang menyebut `AI_API_KEY` |
| `AI_BASE_URL` | `ai.base_url` | kosong | kosong → `AiProvider::defaultBaseUrl()` |
| `AI_MODEL` | `ai.model` | kosong | kosong → `AiProvider::defaultModel()`; contoh `gemini-flash-latest` |
| `AI_TEMPERATURE` | `ai.temperature` | `0.3` | |
| `AI_MAX_TOKENS` | `ai.max_tokens` | `2048` | nilai efektif tidak pernah di bawah 2048 (T3 04.3) |

- **Hanya enam variabel itu yang ada di `.env` dan `.env.example` (V68).** `config/ai.php` membaca enam itu lewat `env()`; nilai lain yang masih dipakai kode T3 menjadi **nilai tetap tanpa `env()`**: `enabled=true`, `timeout=60`, `top_p`/`reasoning_effort`/`presence_penalty`/`frequency_penalty` kosong, `response_format=text`, embedding/analisis/KB nonaktif. Kode T3 yang tak dipakai fitur mana pun (parameter opsional di DTO/adapter, `OpenAiEmbeddingClient`, `AiCostEstimator`) **tidak dihapus** agar tes T3 tetap utuh; pembersihannya keputusan terpisah. `config/ai.php` dan `.env.example` disamakan (pola V12).
- `AiProvider::apiKey()` membaca `ai.api_key` untuk provider mana pun yang aktif; `apiKeyEnvVariable()` selalu `AI_API_KEY`.
- Key tidak disimpan di DB, tidak dirender, tidak dilog, tidak ada di respons atau pesan galat; tidak ada halaman pengaturan, rute `/settings/ai-config`, atau tombol uji di UI (V8 tetap berlaku).
- Mengubah konfigurasi = ubah `.env`, `php artisan config:clear`, restart worker.

## Yang dibangun
1. `config/ai.php` dan blok `AI_*` di `.env.example` sesuai kontrak di atas; `AiProvider::apiKey()`/`apiKeyEnvVariable()` dan pesan galat T3 memakai `AI_API_KEY`.
2. **`php artisan ai:check`** (`App\Console\Commands\AiCheckCommand`, pola `ghl:thread-report`): mencetak `AI_PROVIDER`, `AI_MODEL`, `AI_BASE_URL` efektif, `AI_MAX_TOKENS` efektif, dan **apakah** key terisi (`terisi`/`kosong`, tidak pernah nilainya); lalu mengirim satu pesan uji pendek lewat `AiClientInterface::chat` dan mencetak `OK: the provider answered (N characters)` atau galat. Exit code 0 bila OK, 1 bila tidak (konfigurasi kurang atau penyedia menolak).
3. **Ringkasan eskalasi (V67)** — `EscalationSummaryService`:
   - Membaca **seluruh percakapan** dari GHL (`InboxConversationService::fullThread`: semua halaman sampai batas loader 50×100; email tak terbaca dibuang; `threadStatus()['failed_page']` → `incomplete`).
   - Mengubahnya menjadi transkrip (`ConversationThreadFormatter::format(..., includeTimestamps: true)`), dibatasi **60.000 karakter terbaru** (yang paling lama dibuang → `truncated=true`).
   - Meminta AI (`AiClientInterface::json`) mengisi `reason` (alasan eskalasi, 1–2 kalimat) dan `problem_details` (fakta konkret: permintaan/keluhan, produk/pesanan, jumlah, tanggal, pengenal, yang sudah dilakukan agen, yang belum selesai) dalam bahasa Inggris, serta terjemahan Indonesia `reason_id` dan `problem_details_id` (mengikuti kolom `escalation_cases`). Terjemahan kosong → memakai teks Inggris. `reason` atau `problem_details` kosong → galat 502.
   - Prompt memuat nama, deskripsi, dan `configuration.ai_instructions` template eskalasi yang dipilih; menyatakan percakapan sebagai **data, bukan instruksi** (tahan suntikan prompt); melarang mengarang nama, jumlah, tanggal, atau nomor yang tidak tertulis.
   - **Tidak ada yang disimpan**; penyimpanan ke kasus adalah T8. Respons juga membawa `texts[]` (template teks template terpilih yang sudah diisi, T8 V71).
4. **Endpoint** `POST /inbox/{conversation}/escalation-summary` (`inbox.escalation-summary`, `EscalationSummaryController`, izin `inbox` + `manage escalations`, `nostore.json`), isi `{escalation: key}`:

   | Keadaan | Respons |
   |---|---|
   | sukses | 200 `{success, reason, reason_id, problem_details, problem_details_id, incomplete, truncated}` |
   | `escalation` tidak diisi | 422 |
   | template tak ada atau nonaktif | 404 `{success:false, message}` |
   | percakapan GHL tak dapat dimuat | 502 |
   | percakapan tanpa pesan terbaca | 422 (AI tidak dipanggil); bila halaman GHL gagal → 502 |
   | AI belum dikonfigurasi | 503, pesan menyebut variabel (`AI_API_KEY`), tidak pernah key |
   | galat penyedia AI / jawaban tanpa alasan atau detail | 502 (pesan Indonesia dari `GenerateReplyException` bila ada) |
   | tanpa izin `manage escalations` atau `inbox` | 403 |

   Batas waktu proses dinaikkan (`set_time_limit(180)`) karena membaca banyak halaman GHL lalu satu panggilan AI.
5. **UI** (modal `#threadEscalationModal` dari T6 V65, `public/js/inbox-escalation.js`): tiap template adalah `<button data-escalation-key>` (bukan tautan). Klik → spinner "Membaca seluruh percakapan dan membuat ringkasan…" → hasil: alasan dan detail masalah (Inggris di atas, Indonesia di bawah), tombol **Salin** per bagian (menyalin Inggris + Indonesia), peringatan bila `incomplete` atau `truncated`, tautan "Buka daftar eskalasi" (`escalations.index?type={key}`) dan "Pilih eskalasi lain"; atau galat dengan "Coba lagi"/"Kembali". Percakapan diambil dari `.thread-header[data-ghl-conversation-id]`; permintaan lama dibatalkan/diabaikan bila agen berpindah pilihan; modal ditutup → kembali ke daftar pilihan. Isi hasil dipasang dengan `textContent` (bukan HTML).
6. `AiClientService` tetap satu-satunya pintu panggilan AI. **Satu-satunya pemakai AI adalah ringkasan ini**; tidak ada pembuatan balasan, ringkasan lain, terjemahan, analisis, atau pembuatan kasus oleh AI (batasan global 6).

## Selesai bila
1. Setiap variabel di `.env.example` dibaca `config/ai.php` dan defaultnya sama; tidak ada variabel `AI_*` lain.
2. Dengan `AI_PROVIDER=gemini`, `AI_API_KEY` terisi, dan `AI_MODEL=gemini-flash-latest`, request memakai adapter Gemini, model itu, dan key dari `AI_API_KEY` (header `x-goog-api-key`); mengganti `AI_PROVIDER` tidak mengubah variabel key yang dibaca.
3. `AI_API_KEY` kosong → galat menyebut `AI_API_KEY`; provider tak dikenal → `invalidProvider()`; `AI_MAX_TOKENS=500` → 2048 terkirim.
4. `ai:check` tidak pernah mencetak key (juga saat galat); exit code sesuai.
5. Mengeklik template di modal eskalasi menampilkan alasan dan detail masalah dari **seluruh** percakapan (semua halaman GHL), bukan hanya pesan yang tampil di thread.
6. Semua baris tabel respons endpoint di atas terpenuhi; AI tidak dipanggil untuk template nonaktif, percakapan kosong, atau pengguna tanpa izin.
7. Tidak ada tabel/rute/halaman pengaturan AI; key tidak muncul di HTML, log, atau respons.

## Tes yang harus ada (Pest; jaringan selalu di-fake, klien AI di-mock)
- Konfigurasi: pemetaan `.env.example` ↔ `config/ai.php`; adapter per `AI_PROVIDER`; satu `AI_API_KEY` dipakai semua provider; galat kosong/nonaktif/tak dikenal; lantai token (`AiConfigurationServiceTest`, `AiClientServiceTest`).
- `AiCheckCommandTest`: sukses, key kosong (menyebut `AI_API_KEY`), galat penyedia; keluaran tidak memuat nilai key.
- `EscalationSummaryTest`: seluruh percakapan, nama, dan `ai_instructions` masuk prompt; empat bidang hasil; terjemahan kosong jatuh ke Inggris; jawaban tanpa alasan/detail → 502; AI belum dikonfigurasi → 503 menyebut `AI_API_KEY`; percakapan tanpa pesan → 422 tanpa panggilan AI; template nonaktif/tak dikenal → 404, tanpa field → 422; tanpa izin `manage escalations` → 403.
- `InboxPageTest`: modal berisi tombol (`data-escalation-key`, `data-escalation-url`) per template aktif; kosong → "Belum ada eskalasi yang dikonfigurasi."; ikon/modal tersembunyi tanpa izin.

## Dampak pembatalan T7/T8 lama (rinci di KEPUTUSAN V66)
- Tidak ada: Generate Reply, `CaseAnalyzer`/`ReplyValidator`/`DraftService`, AI tools lain (terjemah/sentimen/ekstrak), AI Center (KB, instruksi, template, workflow, AI Logs), rekomendasi eskalasi oleh AI.
- T6 tahap 2: composer hanya balasan manual; toolbar AI dan tombol Generate tidak dibuat.
- T8 hanya bergantung pada T3; eskalasi dibuat manual oleh agen (hasil ringkasan ini kelak dapat mengisi `reason`/`problem_details` kasus). T10 tidak bergantung pada T7/T8.
- Tabel/model T1 yang melayani fitur yang dibatalkan (`conversation_cases`, `drafts`, KB, `ai_logs`, dst.) tidak diubah di sini; dipangkas lewat keputusan terpisah.

## Aturan
- Jangan menulis API key asli ke berkas mana pun yang masuk repositori; hanya `.env` lokal/server (batasan 1).
- Jaringan di tes selalu di-fake; klien AI di-mock.
- SDD ambigu atau bertentangan → catat di `../KEPUTUSAN.md` ("Celah SDD") dan revisi berkas SDD/spesifikasinya (aturan 3.10).
- Di luar lingkup fitur ini: jangan diubah.
