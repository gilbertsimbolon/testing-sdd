# 08 (bagian 8.8) — Dashboard dan Reports

> Dipisah dari `../T6-inbox-antarmuka/08-antarmuka-dan-operasional.md` (nomor bagian tetap 8.8). Layout, sidebar, dan navbar ada di `../T4-kerangka-antarmuka/02-kerangka-antarmuka.md`; komponen tabel dan penanganan galat (8.9, 8.11) ada di berkas T6 itu.

## 8.8 Dashboard (`/dashboard`) dan Reports (`/reports`)

> **Revisi V11:** Dashboard hanya untuk Admin (`developer`); agent dialihkan ke Conversations dan tidak melihat menu Dashboard (T4 02.11). Reports tetap sesuai izin `view reports`.

`DashboardController::index`: `stats = DashboardStatsService::compute()`, `recentConversations` = 8 percakapan terbaru (`latest last_message_at`, dengan `analysis`; semua pengguna ber-izin melihat set yang sama karena percakapan GHL tidak dimiliki per pengguna).
`DashboardStatsService::compute()` (semua agregat SQL; "hari ini" = hari kalender lokal, "bulan ini" = bulan kalender berjalan):

| Kunci | Definisi |
|---|---|
| `ai_provider`, `active_model` | `AiConfigurationService` → `getProvider()->label()`, `getModel()` (dari `.env`) |
| `ai_requests_today`, `ai_errors_today`, `ai_healthy` | jumlah `ai_logs` hari ini; yang `status=failed`; `healthy = errors==0` |
| `incoming_today`, `outgoing_today` | **tanpa sumber data** sejak Gmail dihapus (V9): pesan GHL tidak disimpan dan `messages` tidak punya penulis. Sementara bernilai `0` dan kartunya disembunyikan; keputusan terbuka (G28) |
| `pending_reply` | `conversations.status=pending_review` |
| `drafts_generated_today` | `drafts` ber-`ai_log_id` dibuat hari ini |
| `avg_response_minutes`, `response_sample_count` | `ResponseTimeCalculator::stats(bulan)` |
| `tokens_month`, `cost_month` | jumlah `total_tokens`, `cost` bulan ini |
| `human_approval_rate` | `% draft ber-ai_log_id berstatus approved/sent` dari semua draft ber-ai_log_id (1 desimal) atau `null` |
| `total_knowledge_bases`, `total_templates`, `total_workflows`, `total_escalations` | hitung baris tabel |
| `email_chart` | per hari bulan ini: `labels (j M)`, `incoming`, `outgoing` (tanpa sumber, selalu `0`; G28), `pending`, `replied` (conversations menurut `last_message_at`) |
| `ai_usage` | `prompt_tokens, completion_tokens, total_tokens, requests, estimated_cost` bulan ini |
| `model_usage` | per pasangan `ai_logs.provider` + `ai_logs.model` dengan ≥1 request bulan ini: `provider, model, requests, tokens, cost` urut `requests` menurun |
| `period_label` | `translatedFormat('F Y')` |

`ResponseTimeCalculator` (membaca `messages`; tanpa penulis sejak V9, hasil kosong sementara — G28): per percakapan yang punya pesan agen (dan, bila rentang diberikan, punya pesan customer dalam rentang): selisih menit antara **pesan customer pertama** dan **pesan agen pertama setelahnya**; `stats` = `average` (1 desimal), `median`, `fastest`, `slowest`, `count`; kosong → semua 0.
`ReportsController::overview` (satu-satunya halaman laporan; hanya baca): bulan ini: `ai` (`requests, errors, prompt/completion/total tokens, avg_tokens, estimated_cost`), `response`, `drafts` (`generated`, `approved` = approved|sent, `rejected` = discarded; hanya draft ber-`ai_log_id`), plus `stats`. Ekspor PDF/Excel/CSV dihapus; paket `barryvdh/laravel-dompdf` dan `maatwebsite/excel` masih ada di `composer.json` tanpa pemakai di kode aplikasi (**[diverifikasi]** tidak ada `use` terkait di `app/`).
> Fakta: kartu "incoming/outgoing" dan grafik harian tidak mencerminkan lalu lintas GHL.

## 8.12 (butir 7) Kriteria penerimaan — Dashboard & Reports

7. Dashboard dan Reports menampilkan angka dari agregat SQL yang sama (kartu bulanan identik di kedua halaman).
