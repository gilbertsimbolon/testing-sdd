# 06 — AI Center (konten, instruksi, template, workflow builder, log)

> SDD 0.1 · Diaudit dari: `app/Http/Controllers/AiCenter/*`, `app/Models/AiCenter/*`, `app/Services/AiCenter/*`, `app/Support/SecretRedactor.php`,
> `app/Enums/AiCenter/*`, `database/seeders/*`, `routes/web.php`, `resources/views/ai-center/*`.
> Seluruh rute AI Center berada di grup `auth` + `permission:manage ai center` (kecuali Workflow: `permission:manage workflow`).

AI Center adalah tempat **konten** yang dibaca pipeline Generate Reply (05): Knowledge Base, AI Instructions, Reply Templates, aturan Escalation, Forbidden Actions, Template Variables. AI Center **bukan** tempat memilih provider AI (itu Settings → AI Configuration, 04.7).

---

## 6.1 Knowledge Base (`/ai-center/knowledge-bases`, resource lengkap)

- **Index**: urut `sort_order`, lalu `title`. **Form**: lihat validasi.
- **Validasi** (`store`/`update`): `title` req ≤255; `type` req `Rule::enum(KnowledgeBaseType)`; `category`, `topic`, `intent`, `product` nullable ≤255; `priority` nullable int 0–1000 (default 0); `content` req string; `status` req `Rule::enum(PublishStatus)` (`draft|published`); `sort_order` nullable int ≥0 (default 0).
- **Embedding**: setelah `store` dan `update` → `KnowledgeEmbeddingService::embedIfStale(article)` (best-effort; kegagalan tidak menggagalkan simpan). `embeddingText()` = `title`, `Category: …`, `Topic: …`, `Intent: …`, `Product: …`, `Keywords: a, b`, `content` (baris yang terisi, digabung `"\n"`); `embeddingHash()` = `sha1(embeddingText())`; `needsEmbedding(model)` = vektor kosong, atau `embedding_model` berbeda, atau hash berbeda.
- **Catatan fakta:** form validasi **tidak** menerima field `keywords`; kolom `keywords` (json) hanya terisi lewat seeder/entri lain, namun dipakai `KnowledgeRetriever` (05.9).
- Pesan flash: `Knowledge Base berhasil dibuat.` / `…diperbarui.` / `…dihapus.`
- Hanya artikel `status=published` yang dibaca pipeline dan `knowledge_hint`.
- Tipe `KnowledgeBaseType::isBusinessRule()` (policy/SOP/escalation/…) diperlakukan sebagai "kebijakan" oleh retriever dan prompt (bagian "Policies, SOP & Escalation Rules"); tipe `template` menjadi "Reply Templates Available (from Knowledge Base)".

## 6.2 Reply Templates (`/ai-center/reply-templates`)

- Validasi: `name` req ≤255; `category`, `subject` nullable ≤255; `body` req; `status` req enum `PublishStatus`. **`body` divalidasi**: setiap token `[nama]` (regex `\[\s*([a-zA-Z0-9_]+)\s*\]`) harus ada di `template_variables.key`, jika tidak `ValidationException` pada `body`: `Variable tidak dikenal: [x], [y]`.
- Form menerima grup variabel urut tetap: `Customer`, `Agent / Reviewer`, `Order & Transaction Details`, `Refund / Issue Context`, lalu grup lain (kosong → `Lainnya`).
- Kolom `intent`, `stage`, `priority` ada di tabel tetapi tidak ada di validasi form.
- Pemakaian runtime di pipeline Generate Reply: daftar template `published` (maks 15, urut `category`, `name`) ditampilkan di prompt LLM #2 (`body` dipotong 800 karakter) sebagai panduan nada/struktur — **bukan** diisi variabel otomatis. `TemplateVariableResolver` (substitusi `[var]`) hanya dipakai pipeline workflow lama (05.16). Template juga dipakai picker "Send Customer Update" di halaman kasus eskalasi (07.5).
- Flash: `Reply Template berhasil dibuat.` / `…diperbarui.` / `…dihapus.`

## 6.3 AI Instructions (`/ai-center/ai-instructions`, resource kecuali `show`)

- Validasi: `name` req ≤255; `description` nullable ≤2000; `type` req enum `AiInstructionType`; `priority` req int 0–1000; `instruction` req; `is_active` boolean (dari checkbox, default false bila tidak dicentang).
- Form baru memakai nilai awal `priority=50`, `is_active=true`.
- `POST /ai-center/ai-instructions/{aiInstruction}/toggle` membalik `is_active` (flash `Status AI Instruction berhasil diperbarui.`).
- Aktif diurutkan `priority` menurun lalu `id` naik, dan disuntikkan **apa adanya** ke prompt (05.5 butir 6: `### {name} [{TYPE}]` + isi).
- Flash: `AI Instruction berhasil dibuat.` / `…diperbarui.` / `…dihapus.`
- Data bawaan: `AiInstructionSeeder` (`firstOrCreate` per `name`, tidak menimpa edit admin; juga memangkas instruksi lama yang spesifik bisnis): *Strict Grounding and Zero Hallucination*, *How to Handle a Case*, *Accuracy and Honesty*, *Never Claim an Unconfirmed Action*, *Using Knowledge Base Entries by Type*, *Reply Template Usage Rules*, *Customer Language and Tone*, *Do Not Repeat Completed Actions*. **Fakta (dibaca dari seeder):** instruksi "Customer Language and Tone" (type `tone`, priority 90) mewajibkan balasan **dalam bahasa Inggris** dan menyesuaikan nada dengan sentimen/trajektori percakapan; ini konsisten dengan kewajiban bahasa Inggris pada prompt kode (05.8). Teks lengkap setiap instruksi ada di `AiInstructionSeeder`.

## 6.4 Forbidden Actions (`/ai-center/forbidden-actions`: index, store, destroy)

- Validasi `store`: `label` req ≤255 unik di `forbidden_actions.label`; `description` nullable.
- Flash: `Forbidden action berhasil ditambahkan.` / `Forbidden action berhasil dihapus.`
- **Fakta:** `CaseContextBuilder` memuat `forbiddenActions` ke `CaseContext`, tetapi `CasePromptFactory` **tidak** menuliskannya ke prompt mana pun (diverifikasi dari seluruh `CasePromptFactory`). Jadi data ini tidak berpengaruh pada Generate Reply saat ini.

## 6.5 Template Variables (`/ai-center/template-variables`: index, store, update, destroy)

- Validasi: `key` req ≤100, regex `^[a-zA-Z0-9_]+$` (pesan: `Key hanya boleh berisi huruf, angka, dan underscore (tanpa tanda kurung siku).`), unik di `template_variables.key` (mengabaikan dirinya saat update); `group` nullable ≤100; `label` req ≤255; `description` nullable ≤500.
- Grup bawaan: `Customer`, `Agent / Reviewer`, `Order & Transaction Details`, `Refund / Issue Context` (lalu `Lainnya`).
- Flash: `Variabel berhasil ditambahkan.` / `…diperbarui.` / `…dihapus.`
- Katalog ini adalah satu-satunya sumber kunci `[variabel]` yang sah untuk Reply Template (6.2) dan Escalation Template (07.1).
- Katalog default: `DevelopmentDataSeeder` (11 variabel: `customer_name, customer_email, agent_name, conversation_id, order_number, receipt_number, purchase_date, product, reason_of_refund, summary, recommended_action`) dan `AiCenterSeeder` (set lebih besar, grup `Customer`, `Agent / Reviewer`, `Order & Transaction Details`, `Refund / Issue Context`, `Escalation Context`). **Fakta:** `DatabaseSeeder` hanya memanggil `DevelopmentDataSeeder`; `AiCenterSeeder` dan `AiCenterEscalationSeeder` **tidak** dipanggil oleh `DatabaseSeeder`.

## 6.6 Escalations (konfigurasi tipe) — lihat 07.1

`/ai-center/escalations` (resource + `POST …/{escalation}/toggle-enabled`). Perilaku, validasi, dan konsekuensinya (tidak menyimpan `team`) dijelaskan di 07.1.

## 6.7 Kategori & Intent (peninggalan)

- `POST /ai-center/categories` (`AiCenterCategoryController::store`): `name` req ≤255 unik di `categories.name`; flash `Kategori berhasil ditambahkan.`
- Model `Intent`, `IntentKeyword`, `IntentExample`, `Category` ada, tetapi **tidak ada rute CRUD Intent** (Intent Builder dihapus; komentar rute). `workflows.intent_id` dan `analyses.intent_id` masih berupa FK ke `intents`. `IntentDetectionEngine`/`AnalysisService` tidak dipakai di pipeline produksi (05.16).

## 6.8 Workflow Builder (`/ai-center/workflows`, `permission:manage workflow`)

**Status fungsi:** alat *authoring* + validasi saja. Hasil workflow **tidak dibaca** oleh Generate Reply (05) maupun komponen runtime lain (diverifikasi `grep`: `AiCenterPipeline`/`WorkflowEngine` tidak dipakai di luar dirinya; tabel `workflow_executions*` tidak pernah ditulis).

- **Resource** `workflows`: `index` (urut `name`, `withCount(nodes)`), `create/store` (validasi `name` req ≤255, `description` nullable, `intent_id` nullable `exists:intents`; workflow baru **selalu `draft`** dan otomatis mendapat satu node `Start` (`label='Start'`, `order=0`); redirect ke `edit` dengan flash `Workflow berhasil dibuat. Sekarang susun alur di canvas.`), `edit` (menyuplai ke canvas: `nodesData`, `edgesData`, daftar tipe node, `AiAction`, `EscalationTarget`, KB published (`id,title`), tipe KB yang punya artikel published, `ReplyTemplate` (`id,name,body`), `Intent` (`id,name`)), `update` (JSON `{success:true}` bila `wantsJson`), `destroy` (flash `Workflow berhasil dihapus.`).
- **Publish** `POST /ai-center/workflows/{workflow}/publish`: jalankan `WorkflowValidationService::validate`; ada galat → `ValidationException(['workflow' => errors])`; lulus → `status=active`, `version+1`, `published_at=now()`; flash `Workflow dipublish sebagai versi {n}.`
- **Toggle** `POST …/toggle-active`: `draft` → galat `Publish workflow ini terlebih dahulu sebelum diaktifkan.`; `inactive` → divalidasi dulu lalu `active`; `active` → `inactive`. Flash `Workflow sekarang {label}.`
- **Simpan graf massal** `PUT /ai-center/workflows/{workflow}/graph` (`AiCenterWorkflowGraphController::save`): validasi `nodes` (req array ≥1; tiap: `client_id` req, `id` nullable int, `type` enum `WorkflowNodeType`, `label` req ≤255, `config` nullable array, `position_x/y` nullable int), `edges[]` (`from_client_id`, `to_client_id`, `branch` enum `EdgeBranch`), `viewport` (`zoom` 0.1–3, `pan_x`, `pan_y`).
  Dalam `DB::transaction`: node bertipe `action` tanpa `config.action_type` **dan** tanpa edge sama sekali dibuang (sampah canvas); node lain di-upsert (cocok `id` bila milik workflow ini, `order = indeks`, `config` dibaca langsung dari request); node yang tidak ada di payload dihapus; **semua edge dihapus lalu dibuat ulang** (edge dengan ujung yang tak ter-resolve dilewati); viewport menyimpan `canvas_zoom/pan_x/pan_y`.
  Respons `{success:true, node_count, edge_count}`; galat → `Log::error('Workflow graph save failed', …)` dan HTTP 500 `{status:'error', message}` (pesan asli hanya bila `APP_DEBUG`; selain itu `Gagal menyimpan workflow — terjadi kesalahan pada server. Silakan coba lagi.`).
- **API langkah (legacy)** `POST …/nodes` dan `DELETE …/nodes/{node}` (`AiCenterWorkflowNodeController`): `store` membuat satu node + satu edge dari node asal (`branch`: non-Condition hanya boleh punya satu edge keluar; Condition wajib `yes`/`no` dan tiap cabang hanya satu); `destroy` hanya boleh menghapus node dengan `order` tertinggi dan bukan `Start`.
- **Validasi publish** (`WorkflowValidationService`): tepat satu Start; ≥1 End; untuk setiap node yang *terjangkau dari Start* (BFS, batas 100 langkah): Condition wajib punya cabang YES dan NO serta kondisi (`condition_text` atau `field`+`operator`); Template wajib `template_id` yang ada; Action wajib `action_type`; AI Instruction wajib `instruction`; Knowledge wajib `knowledge_base_id` yang ada dan `purpose`; Human Handoff wajib `escalation_target` ∈ `EscalationTarget`; setiap node selain End/Condition wajib punya edge keluar; setiap node tak terjangkau dari Start → galat orphan. Semua pesan galat berbahasa Indonesia (mis. `Workflow harus memiliki satu Start node.`, `Condition '{label}' tidak memiliki cabang YES.`, `Step '{label}' tidak terhubung dari Start (orphan).`).
- **Kode mati:** `AiCenterPipeline`, `Engines/WorkflowEngine`, `WorkflowMatchingEngine`, `IntentDetectionEngine`, `PromptBuilder`, `ReplyTemplateResolver`, `ConditionEvaluator`, `NaturalLanguageConditionEvaluator`, `AnalysisPromptFactory` ada di `app/Services/AiCenter` tetapi tidak terhubung ke jalur produksi mana pun (05.16). Kanvas JS: `public/js/workflow-editor.js` (1836 baris; konfigurasi dari `window.workflowEditorConfig`; endpoint `saveUrl`, `publishUrl`, `updateUrl`).

## 6.9 AI Logs (`/ai-center/ai-logs`)

- **Daftar** (`index`): kolom saja (tanpa `prompt`/`response` agar ringan): `id, created_at, source, generation_mode, memory_rebuilt, conversation_id, intent_id, workflow_id, ai_model_id, prompt_tokens, completion_tokens, total_tokens, latency_ms, cost, confidence_score, status`; relasi `conversation`, `intent`, `workflow`; `latest()`, paginate **25**. Filter server-side: `source`, `status`, `mode` (`generation_mode`), `model` (`ai_model_id`), `date` (`whereDate created_at`), `q` (LIKE pada `error`, `generation_mode`, `last_message_key`, subjek percakapan, nama model; angka murni juga cocok `id`/`conversation_id`). Opsi filter model dan mode diambil dari yang benar-benar ada di log.
- **Detail** (`show`): memuat relasi, lalu **`SecretRedactor::redact`** pada `prompt`, `response`, `error` sebelum dirender. Bila `response` JSON valid → tampilan pretty (`JSON_PRETTY_PRINT|UNESCAPED_SLASHES|UNESCAPED_UNICODE`). Menampilkan instruksi AI yang diterapkan (`applied_instruction_ids`, diurut `orderedForPrompt`).
- **`SecretRedactor`** (hanya bentuk kredensial berkeyakinan tinggi; data pelanggan tidak disentuh): mengganti bagian rahasia dengan `«redacted»` untuk pola: `Authorization: Bearer|Basic|Token xxxxx` (≥12 karakter), `Bearer xxxx` (≥16), awalan kunci provider (`sk|rk|pk|xoxb|xoxp|ghp|gho|ghs|AIza` + `-`/`_` + ≥16 karakter), `sk-(proj-|ant-|live-)?…`, `api_key|secret|client_secret|access_token|refresh_token|webhook_secret|password|passwd|pwd` `[:=]` nilai ≥8 karakter, dan `x-api-key|api-key`.
- Penyimpanan `prompt`/`response` tidak dipotong (LONGTEXT).

## 6.10 Data bawaan (seeder) dan ketentuan generate ulang

Seeder adalah **artefak data** yang harus ikut dibangkitkan apa adanya; isi lengkap (ribuan baris teks KB) ada di file seeder dan tidak diulang di SDD:

| Seeder | Dipanggil `DatabaseSeeder`? | Isi |
|---|---|---|
| `RolePermissionSeeder` | ya | 2 role + izin (09) |
| `UserSeeder` | ya | 2 akun dev (09.4) |
| `KnowledgeBaseSeeder` (2119 baris) | ya | ±45 artikel KB (judul-judul terkunci `updateOrCreate` per `title`): Refund Policy / SOP / Escalation Rule / 4 template balasan refund; Password Reset SOP; Account Access FAQ; Login Troubleshooting; Email Verification; Technical Support SOP; Creator360 Product Knowledge; Duplicate Charge FAQ; Payment Failed SOP; Billing Escalation Guidance; Cancellation Policy/Procedure; Pricing FAQ; General Customer Communication Guidance; Webinar (no recording policy + reply); Katalis.app Omnichannel (ToS, permissions, retention) + reply; panduan integrasi sosial Content360 (Meta, video, profesional, microblogging, troubleshooting) + template; panduan posting/jadwal/antrean/bulk/publishing failures/eskalasi teknis 24h + template; Product Boundaries & Unsupported Capabilities Policy. Seeder juga memangkas judul lama tertentu. |
| `Content360HelpCenterSeeder` (794 baris) | ya | 12 artikel Help Center Content360 |
| `EscalationReplyTemplateSeeder` | ya | template balasan untuk "Send Customer Update" (stage refund: Under Review, Approved/Initiated, Not Eligible) |
| `AiInstructionSeeder` | ya | 8 instruksi AI (6.3) |
| `DevelopmentDataSeeder` | ya | 11 variabel, 3 template starter (*General Acknowledgement*, *Refund Received*, *Login Help*), 1 baris `ai_models` `Development (set your key)` (provider `openai`; key diisi di `.env` via `OPENAI_API_KEY`) |
| `AiCenterSeeder` (585 baris) | **tidak** | Kategori, 4 Intent contoh (`Refund Review`, `Billing Support`, `Technical Support`, `Supervisor Review`), variabel template (grup `Customer`, `Agent / Reviewer`, `Order & Transaction Details`, `Refund / Issue Context`, `Escalation Context`), KB, Reply Template, Workflow contoh per intent (node Start, Identify Intent, Load Knowledge, Generate Draft, Human Review, Send Email, End), konfigurasi model AI, `AiCenterSetting`, dan contoh Escalation |
| `AiCenterEscalationSeeder` | **tidak** | 4 tipe eskalasi: `technical_account_escalation`, `billing_refund_escalation`, `general_support_escalation`, `publishing_scheduling_escalation` |

Seeder idempotent (`firstOrCreate`/`updateOrCreate`); tidak ada API key yang diseed (AI key hanya lewat `.env`, tidak lewat UI maupun DB).

---

## 6.11 Kriteria penerimaan (AI Center)

1. Reply Template dengan `[variabel_tak_dikenal]` ditolak dengan `Variable tidak dikenal: […]`; setelah variabel dibuat di Template Variables, simpan berhasil.
2. Menyimpan artikel KB memanggil embedding secara best-effort (gagal embedding tidak menggagalkan simpan); artikel `draft` tidak pernah muncul di prompt.
3. AI Instruction nonaktif tidak muncul di prompt; urutan = `priority` menurun lalu `id`.
4. Publish workflow tanpa End/Start tunggal/cabang YES-NO lengkap ditolak dengan daftar galat Indonesia; publish sukses menaikkan `version` dan mengisi `published_at`.
5. Menyimpan graf workflow dua kali berturut-turut menghasilkan jumlah node/edge yang sama (edge dibuat ulang, bukan digandakan).
6. AI Log detail tidak pernah menampilkan string berbentuk `Authorization: Bearer …` atau `sk-…` apa adanya.
7. Pengguna tanpa `manage ai center` mendapat 403 pada seluruh rute `ai-center/*` kecuali Workflow; tanpa `manage workflow` 403 pada Workflow.
