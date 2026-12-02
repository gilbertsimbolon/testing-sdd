# 07 — Eskalasi (tipe, pembuatan teks, kasus, konfirmasi)

> SDD 0.1 · Diaudit dari: `app/Http/Controllers/{EscalationCaseController,AiCenter/AiCenterEscalationController}.php`,
> `app/Services/Escalation/*`, `app/Models/{EscalationCase,EscalationCaseEvent,EscalationSetting,AiCenter/Escalation}.php`,
> `app/Enums/Escalation/*`, `app/Enums/AiCenter/{EscalationOutputFormat,EscalationTarget,MessageScope}.php`, `app/Support/EscalationOutputRenderer.php`,
> `app/Exceptions/Escalation/UnfinishedEscalationExists.php`, migrasi `escalations`, `escalation_cases*`, `escalation_settings`, `routes/web.php`.

> **Revisi V69:** sebagian besar isi berkas ini ditunda atau dibatalkan; yang berlaku untuk tahap 1 ada di `SDD.md`. Bagian 7.2 (`escalate-dynamic`), `recordHumanEscalation` di 7.3, dan jalur AI Center di 7.1 **dibatalkan** (V66); email otomatis, teks WhatsApp/spreadsheet, `detail-json`, SLA, tahap refund, dan penugasan **ditunda**.

Tiga konsep **berbeda** yang berbagi kata "escalate" dan **tidak boleh digabung**:

| Konsep | Tempat | Fungsi |
|---|---|---|
| **Tipe Eskalasi** (`App\Models\AiCenter\Escalation`, tabel `escalations`) | konfigurasi | nama, tim, prioritas, instruksi AI, template teks, template email |
| **Kasus Eskalasi** (`App\Models\EscalationCase`, tabel `escalation_cases`) | manajemen kasus | status, linimasa, pembaruan ke customer |
| **Status eskalasi pada AI Case State** (`conversation_cases.escalation_status` ∈ `none/recommended/escalated`) | memori AI | dibaca prompt & `ReplyValidator` |

**Aturan inti yang berlaku pada kode saat ini:**
1. AI hanya **merekomendasikan** (05.11). Satu-satunya pembuat `EscalationCase` adalah `EscalationConfirmationService::confirm` (tombol agen "Sudah di eskalasi"); lihat 7.3.
2. Memilih tipe eskalasi hanya **menghasilkan teks**, tidak menyimpan apa pun (7.2).
3. Satu kasus belum selesai per (percakapan, tim) (7.4).

---

## 7.1 Tipe Eskalasi (`escalations`)

Tabel `escalations` (migrasi `2026_08_18_000000_create_escalations_table`; kolom `intent_id` ditambahkan lalu dibuang oleh `2026_08_28_020000_drop_intent_id_from_escalations_table`):
`id`, `name` (string), `key` (string, **unique**), `description` (text null), `icon` (string default `bx-up-arrow-circle`), `enabled` (bool default true), `sort_order` (uint default 0), `configuration` (json null), timestamps; indeks `(enabled, sort_order)`.
Migrasi `2026_08_18_000001_rework_refund_review_escalation_logic` memperbarui `configuration.ai_instructions` dan `configuration.output_template` baris dengan `key='refund_review'` bila ada (teks instruksi/templat refund review ada di migrasi tersebut; seeder `AiCenterEscalationSeeder` / `EscalationReplyTemplateSeeder` dibahas di dokumen 06).

Model `Escalation`: `fillable = name,key,description,icon,enabled,sort_order,configuration`; cast `enabled` bool, `sort_order` int, `configuration` array. Scope `enabled()`, `ordered()` (`sort_order` lalu `name`).
Aksesor konfigurasi (semua berbasis `configuration`):

| Aksesor | Kunci | Default |
|---|---|---|
| `messageScope()` | `message_scope` | `entire_thread` |
| `latestN()` | `latest_n` | 10 (min 1) |
| `sinceDays()` | `since_days` | 7 (min 1) |
| `aiInstructions()` | `ai_instructions` | `''` |
| `outputFormat()` | `output_format` | `custom` |
| `outputTemplate()` | `output_template` | `null` bila kosong |
| `targetTeam()` | `team` | `'support'` |
| `configuredTeam()` | `team` | `null` bila kosong (**tanpa** fallback `support`) |
| `defaultPriority()` | `priority` | `'normal'` |
| `templatesList()` | `templates[]` `{name, template}` | lihat di bawah |
| `whatsappTemplate()` / `sheetTemplate()` | `whatsapp_template` / `sheet_template` | `''` |
| `inProgressEmailSubject/Body()` | `in_progress_email_*` ?? `reminder_email_*` | `''` |
| `approvedEmailSubject/Body()` | `approved_email_*` ?? `resolved_email_*` | `''` |
| `rejectedEmailSubject/Body()` | `rejected_email_*` | `''` |
| `getIcon()` | `icon` kolom, atau menurut tim: billing `bx-credit-card`, technical `bx-wrench`, lainnya `bx-up-arrow-circle` | |
| `getColorTheme()` | billing `primary`, technical `info`, lainnya `warning` | |

`templatesList()`: bila `configuration.templates` berisi entri (array dengan `name` atau `template` terisi) → daftar `{name (default 'Format Teks Eskalasi'), template}`;
selain itu bangun dari `whatsapp_template` (nama `Format Teks Eskalasi`) dan `sheet_template` (nama `Format Spreadsheet / TSV`); bila keduanya kosong → satu entri `Format Teks Eskalasi` dengan `EscalationSetting::defaultWhatsappTemplate()`.

**Dua jalur UI yang mengedit entitas yang sama (fakta, perilaku berbeda):**

1. **Halaman Eskalasi → tombol "Template Eskalasi" (V24; bukan submenu sidebar) ("Kelola Kasus & Template")** (`GET /escalations/types`, rute `escalations.types.index`, izin `manage escalations` + `manage ai center`; kerangka halamannya dibangun di T4 02.7 dan diganti T8; revisi V11):
   - `POST /escalations/types` (`storeType`): validasi `name` (req ≤255), `description`, **`team` (req, `Rule::enum(EscalationTeam)`)**, `priority` (string bebas), `icon`, `ai_instructions`,
     `template_names[]`/`template_bodies[]`, `whatsapp_template`, `sheet_template`, email `in_progress_*`, `approved_*`, `rejected_*`, `reminder_*`, `resolved_*`.
     `key = Str::slug(name,'_')` dengan akhiran `_1`, `_2` … bila bentrok. Konfigurasi yang dibuat: `team, priority(default 'normal'), message_scope='entire_thread', output_format='custom', ai_instructions (default 'Summarize the customer issue, product, and key facts for {name}.'), output_template (teks template pertama, atau default berformat emoji), templates[], whatsapp_template, sheet_template, email *` (nilai `reminder_*` dan `resolved_*` dicerminkan dari `in_progress_*` dan `approved_*`). `icon` default `bx-layer`, `enabled=true`, `sort_order = max+1`. Flash: `Tipe kasus eskalasi "{name}" berhasil ditambahkan.`
   - `PUT /escalations/types/{type}` (`updateType`): **menggabungkan** ke `configuration` yang ada (hanya kunci yang disentuh), update `name, description, icon`. Flash: `Konfigurasi kasus eskalasi "{name}" berhasil diperbarui.`
   - `DELETE /escalations/types/{type}`: hapus. Flash: `Tipe kasus eskalasi "{name}" berhasil dihapus.`
   - `POST /escalations/settings` (`updateSettings`): perbarui baris tunggal `escalation_settings` (templat default sistem); `reminder_*` mengikuti `in_progress_*` bila terisi dan `resolved_*` mengikuti `approved_*` bila terisi. Flash: `Konfigurasi template eskalasi berhasil diperbarui.`
2. **AI Center → Escalations** (`ai-center/escalations` resource, izin `manage ai center`): `AiCenterEscalationController` dengan CRUD + `toggle-enabled`.
   - Validasi: `name` req, `key` (alpha_dash, unik di `escalations.key` kecuali dirinya), `message_scope` (req, enum), `latest_n` (1–200), `since_days` (1–365), `ai_instructions` (req), `output_template` (req).
   - `output_template` divalidasi: semua `[variabel]` harus ada di `template_variables.key`; bila tidak → error `Unknown variable: [x], [y]. Buat variable ini terlebih dahulu di AI Center → Template Variables.`
   - **`configuration` yang disimpan hanya** `{message_scope, latest_n(default 10), since_days(default 7), ai_instructions, output_format:'custom', output_template}` — **tanpa `team`, `priority`, `templates`, atau kunci email**; dan `update()` **menimpa seluruh `configuration`**.
   - Akibat (diverifikasi dari kode): tipe yang dibuat/diubah lewat jalur ini memiliki `configuredTeam() === null`, sehingga konfirmasi eskalasi ditolak dengan `UNKNOWN_TEAM_MESSAGE` (7.3), dan mengedit tipe lewat jalur ini **menghapus** tim/templat/email yang tersimpan sebelumnya.
   - Pesan flash: `Escalation berhasil dibuat.` / `Escalation berhasil diperbarui.` / `Escalation berhasil dihapus.` / `Status Escalation berhasil diperbarui.`
> Reimplementasi yang setia mempertahankan kedua jalur dengan semantik di atas.

Pengaturan default (`escalation_settings`, satu baris, dibuat otomatis oleh `EscalationSetting::current()` bila belum ada): kolom `resolved_email_subject/body`, `reminder_email_subject/body`, `whatsapp_template`, `sheet_template`, `in_progress_email_subject/body`, `approved_email_subject/body`, `rejected_email_subject/body`.
Nilai default (persis):
- `approved subject`: `[Approved] Your request regarding {reason} has been approved`
- `approved body`: `Hi {customer_name},\n\nGreat news! Your request regarding {reason} ({product_name}) has been approved and processed by our team.\n\nIf you have any further questions or need additional assistance, feel free to reply directly to this email.\n\nThank you for your patience and cooperation.\n\nBest regards,\n{agent_name}`
- `in-progress subject`: `[Update] We are currently processing your request: {reason}`
- `in-progress body`: `Hi {customer_name},\n\nWe wanted to let you know that your request regarding {reason} ({product_name}) has been received and is currently being processed by our {team} team.\n\nWe are actively working on this and will follow up with you as soon as there is an update.\n\nThank you for your patience and understanding.\n\nBest regards,\n{agent_name}`
- `rejected subject`: `[Update] Regarding your request for {reason}`
- `rejected body`: `Hi {customer_name},\n\nThank you for contacting us regarding {reason} ({product_name}).\n\nAfter reviewing your case details and according to our policies, we regret to inform you that we are unable to approve this request at this time.\n\nIf you have any questions or would like further clarification, please feel free to reply directly to this email.\n\nBest regards,\n{agent_name}`
- `resolved_*` = `approved_*`; `reminder_*` = `in_progress_*`.
- `whatsapp_template`: `🚨 *SUPPORT CASE ESCALATION* 🚨\n━━━━━━━━━━━━━━━━━━━━\n👤 *Customer:* {customer_name} ({customer_email})\n📦 *Product:* {product_name}\n🏷️ *Topic/Reason:* {reason}\n⚠️ *Priority:* {priority}\n👥 *Target Team:* {team}\n📝 *Problem Details:*\n{problem_details}\n\n📅 *Date:* {date}\n🔗 *Case Link:* {case_url}\n━━━━━━━━━━━━━━━━━━━━`
- `sheet_template`: `{date}\t{customer_name}\t{customer_email}\t{product_name}\t{reason}\t{problem_details}\t{priority}\t{team}\tOpen`

`EscalationSetting::render(template, data)` mengganti **dua sintaks sekaligus**: `{key}` dan `[key]` (nilai `null` → `'-'`), memakai `strtr`. Placeholder yang tidak ada di `data` dibiarkan apa adanya.

---

## 7.2 Pembuatan teks eskalasi (tanpa menyimpan kasus)

`POST /inbox/{conversation}/escalate-dynamic` (`permission:manage escalations`; juga `inbox`): validasi `escalation_id` (`exists:escalations,id`).
`EscalationAiService::summarizeForEscalation(conversation, escalation)`:

1. **Data API**: `InboxToolsService::extractInformation` (gagal → `[]` + peringatan). `orders = payments`. Teks order: `- {product} (${number_format(amount,2)}) [Status: {status}, Date: {date}]` per payment, atau `No explicit payment transactions found in API data.`
2. `contactName = apiInfo.customer_name ?? conversation.contact_name ?: 'Customer'`; `contactEmail` serupa; produk default = `apiInfo.product ?? orders[0].product ?? ''`.
3. `purchaseDate = apiInfo.purchase_date`, dilengkapi `orders[0].purchase_date ?? orders[0].date`; diformat `d M Y` (gagal → apa adanya).
   `receiptNumber = apiInfo.receipt_number`, dilengkapi `orders[0].receipt_display ?? receipt_number`; di-`trim`; **bila tidak diawali `rec` (i) dan tidak diawali `{` → `'REC' . ltrim(nilai,'#')`**.
4. Pesan: `messagesFor(conversation)`; gagal → 10 pesan lokal terbaru. **Tanggal permintaan refund pertama** = tanggal pesan pertama (urut thread) yang `strip_tags(lowercase(body))` mengandung salah satu `refund, money back, dispute, chargeback, cancel and refund, return my money` (format `d M Y`).
5. `threadText = ConversationThreadFormatter::format(messages->take(-12), includeTimestamps: true)` (12 pesan terakhir).
6. Nilai cadangan bila AI gagal: `product = defaultProduct ?: 'Content360'`, `reason = escalation.name`, `problem = 'Customer requires escalation to {Team} team regarding {name}.'`, `summary = escalation.description ?: escalation.name`, terjemahan `null`.
7. **Panggilan AI** (`AiClientService::json`, system+user) — gagal hanya `warning`. Prompt system (verbatim, `{$targetTeam}` dan `{$customInstructions}` = `escalation.aiInstructions()` diinterpolasikan):
```
You are an expert customer support operations assistant.
Your task is to analyze a customer conversation and their purchase/order history from the system API to generate a structured escalation summary for the {$targetTeam} team.

STRICT RULES:
1. Grounding: Rely ONLY on the provided conversation messages and order API data. Never invent facts.
2. Product: Identify which specific product the customer is asking about or requesting a refund for. Match with the Order API list if present.
3. Reason: Explain clearly, factually, and specifically WHY the customer is requesting this escalation or refund.
   - For refund requests: describe the customer's specific grievance, why they are unhappy or why the product failed their expectations, and what difficulties they encountered (e.g. "Customer states app is confusing, experienced login issues, feels it does not deliver what was marketed, and threatens credit card dispute"). Do NOT use vague or generic labels like "Refund Request - Product Not as Advertised". Do not prefix with "Refund Request - ".
   - Make it clear and informative so internal staff immediately understand the exact issue without ambiguity.
4. Problem Details: Summarize what the customer specifically experienced or requested in clear, factual, and concise terms.
5. Summary: 1 short sentence summarizing the case for internal staff.
6. Indonesian Translations (reason_id, problem_details_id, summary_id): Provide an accurate, professional Indonesian translation for each of the fields so local Indonesian support/billing staff can read and understand the issue seamlessly.
7. First Refund Request Date: The date of the FIRST message where the customer requested a refund (format 'DD Mon YYYY', e.g. '16 Aug 2026'). If not found, return null.

{$customInstructions}

Output strictly valid JSON with keys:
{
  "product": "Product name",
  "reason": "Detailed and clear reason for refund / escalation in English",
  "reason_id": "Terjemahan Bahasa Indonesia yang jelas dan formal untuk alasan eskalasi",
  "problem_details": "Factual details of the issue in English",
  "problem_details_id": "Terjemahan Bahasa Indonesia yang jelas dan faktual untuk rincian masalah",
  "summary": "1 sentence internal summary in English",
  "summary_id": "Ringkasan 1 kalimat dalam Bahasa Indonesia untuk staf internal",
  "first_refund_request_date": "Date of first refund request or null"
}
```
   Prompt user: `Customer Name: {n}\nCustomer Email: {e}\nEscalation Type: {name} ({team} team)\n\n=== ORDER DATA FROM API ===\n{orderListText}\n\n=== CONVERSATION HISTORY ===\n{threadText}`.
   Hasil mengisi nilai bila `filled`; `first_refund_request_date` dari AI hanya dipakai bila tanggal dari pesan tidak ditemukan.
8. **Render template**: placeholder = `case_name` (`EscalationCase::composeCaseName(escalation.name, contactName)` → `"{type} – {customer}"` atau `"{type}"`; default tipe `Eskalasi`), `customer_name, customer_email, product_name, product, reason, reason_of_refund, refund_reason, problem_details, details, summary, purchase_date ('Not provided'), receipt_number, receipt_display, date_of_first_refund_request, first_refund_request, first_refund_request_date (semua 'Not provided' bila kosong), team (`ucfirst`), priority (`ucfirst`), agent_name (`auth()->user()->name` atau `Support Agent`), date (`d M Y, H:i` zona `Asia/Jakarta` + ` WIB`), case_url (`route('inbox.index', ['conversation' => ghl_conversation_id ?: id])`)`.
   Tiap entri `escalation.templatesList()` dirender dengan `EscalationSetting::render`. `whatsapp_text` = teks pertama; `sheet_text` = teks kedua (atau pertama bila hanya satu).
9. Respons `escalateDynamic` (HTTP 200): `{success:true, escalation_id, customer_name, customer_email, product, reason, reason_id, problem_details, problem_details_id, summary, summary_id, receipt_number (di-REC-kan lagi bila perlu), purchase_date, first_refund_date, team (label), priority (label; default Normal), templates[{name,text}], template_text, whatsapp_text, sheet_text, message:'Teks eskalasi siap disalin.'}`.
   Galat → HTTP 500 `{success:false, message:'Gagal melakukan eskalasi kasus: {pesan}'}` (+ `report`).

---

## 7.3 Konfirmasi eskalasi — satu-satunya jalur pembuat kasus

Dua endpoint (`permission:manage escalations`):

**`POST /inbox/{conversation}/escalate-precheck`** — hanya-baca. Validasi `escalation_id` (`exists`). `EscalationConfirmationService::precheck` = `findUnfinished(conversation, EscalationTeam::strict(type.configuredTeam()))`.
- tim tidak dikenal/kosong (`InvalidArgumentException`) → HTTP 422 `{allowed:false, message:'Tim pada tipe eskalasi ini tidak dikenal. Perbaiki tim tipe tersebut di "Kelola Kasus & Template".'}`
- ada kasus belum selesai → HTTP 409 `{allowed:false, message:'Masih ada kasus eskalasi yang belum selesai untuk percakapan dan tim ini (#{id}).', case_id, escalation_url}`
- selain itu `{allowed:true}`.

**`POST /inbox/{conversation}/escalate-confirm`** — validasi: `escalation_id` (exists), `customer_name` (≤255), `customer_email` (≤255), `product` (≤255), **`reason` (required string)**, `reason_id`, `problem_details`, `problem_details_id`, **`summary` (required string)**, `summary_id`, `receipt_number` (≤255), `purchase_date` (≤255), `first_refund_date` (≤255), `whatsapp_text`, `sheet_text`. Kunci lain (mis. `team`) **tidak divalidasi sehingga tidak pernah sampai ke service**.
`EscalationConfirmationService::confirm(conversation, type, content, actor)`:
- `data = Arr::only(content, [customer_name, customer_email, product, reason, reason_id, problem_details, problem_details_id, summary, summary_id, receipt_number, purchase_date, first_refund_date, whatsapp_text, sheet_text])`;
  `escalation_id = type.id`; **`team = EscalationTeam::strict(type.configuredTeam())->value`** (dari tipe, bukan dari klien); **`priority = type.defaultPriority()`**; `internal_note = content.whatsapp_text ?? null`.
- `DB::transaction`: **pernyataan pertama** = `Conversation::whereKey(id)->lockForUpdate()->first()` (harus pertama agar pemeriksaan ulang tidak basi pada MySQL REPEATABLE READ); lalu `EscalationCaseService::create`; lalu `conversation.case()->firstOrCreate([])` dan `ActionExecutor::recordHumanEscalation(convCase, escalationCase, actor)` (05.11: `escalation_status='escalated'`, `escalation_team = team.label()`, aksi `escalated` tercatat dengan aktor `agent:{id}`, aksi rekomendasi eskalasi ditandai `executed`). Keduanya berhasil bersama atau di-rollback bersama.
- Respons sukses: `{success:true, case_id, escalation_url: route('escalations.show', case), ai_case_summary_html}`.
- `UnfinishedEscalationExists` → HTTP 409 `{success:false, message, case_id}`; `InvalidArgumentException` → HTTP 422 `{success:false, message: UNKNOWN_TEAM_MESSAGE}`.

`EscalationTeam` (enum): `billing, technical, account, support, management, other` (label `Billing, Technical, Account, Support, Management, Other / Internal`). `strict(value)` melempar `InvalidArgumentException("Tim eskalasi tidak dikenal: {value}")` untuk nilai tak dikenal/kosong; `coerce(value)` memetakan nilai tak dikenal ke `other` (dipakai tempat lain, bukan konfirmasi).

---

## 7.4 Aturan satu kasus belum selesai per (percakapan, tim) — `EscalationCaseService::create`

`DB::transaction`: lock `conversations` baris (`lockForUpdate`, pertama) → `team = EscalationTeam::strict(data.team)` → `findUnfinished(conversation, team)` (kasus `active()` untuk `team` dan percakapan itu, `latest('id')`) → bila ada **lempar `UnfinishedEscalationExists`**.
`active()` = `status NOT IN ('resolved','closed')`. Kasus **tidak pernah** di-update/dibuka-ulang/dihapus oleh pembuatan kasus baru (insert-only).
**Tidak ada indeks unik di database** untuk (conversation_id, team) aktif; jaminan hanya berasal dari kunci baris percakapan + pemeriksaan ulang dalam transaksi (pada sqlite untuk tes, `lockForUpdate` tidak berefek).

Pengisian kasus baru:
- `product` = data ?? `case.product` ?? gabungan `case.refund_products` (", "); `problem_details` = data ?? `case.problem` ?? `case.customer_goal`.
- `customer_name/email` = data ?? kontak percakapan; bila masih kosong dan ada `contact_id`/`ghl_conversation_id` → `extractInformation` (gagal diabaikan); nilai yang dihasilkan juga disinkronkan ke anchor bila kosong (`saveQuietly`).
- Kolom: `conversation_id, escalation_id, message_key, customer_name, customer_email, product, receipt_number` (**`normalizeReceiptNumber`**: kosong → `null`; `''` atau `'-'` → apa adanya; tidak diawali `rec` (i) dan tidak diawali `{` → `'REC' . ltrim(v,'#')`), `purchase_date`, `first_refund_date`, `team`, `reason` (`trim`, default `Escalation`), `reason_id`, `category`, `priority` (`tryFrom` ?? `normal`), `status='open'`, `summary` (`trim` atau `buildSummary`), `summary_id`, `problem_details`, `problem_details_id`, `whatsapp_text`, `sheet_text`, `refund_stage` (`tryFrom` atau null), `created_by`, `escalated_at=now()`; `internal_notes` bila `internal_note` terisi.
- Event `created`: `"Escalated to {Team label} — {reason}"`, meta `{team, priority}`; bila ada catatan internal juga event `note_added`.
- `buildSummary`: dari `ConversationCase` (`summary`, `reason ?: problem`, `Customer goal: …`, bila refund: "A refund has been requested (first explicit request on {F j}). This escalation asks the Billing team to review — it is NOT an approval.") dipotong 1500; atau digest 8 pesan terakhir: `"Escalation raised from this conversation.\n\n" + Str::limit(digest, 1200)`.

---

## 7.5 Model, status, dan manajemen kasus

### Enum
- `EscalationStatus`: `open, in_progress, waiting_for_team, waiting_for_customer, resolved, closed`. `isActive()` = bukan `resolved/closed`; `isFinal()` = `resolved/closed`.
- `EscalationPriority`: `low, normal, high, urgent` (bobot 0–3).
- `RefundStage`: `requested, eligible, under_review, approved, initiated, completed`.
- `EscalationEventType`: `created, status_changed, team_changed, priority_changed, assignee_changed, note_added, update_added, customer_update, resolved, closed, reopened` (`isInternal()` = bukan `customer_update`). **Fakta:** `team_changed` dan `reopened` ada di enum tetapi tidak ada kode yang membuatnya (tidak ada endpoint ubah-tim/buka-kembali).

### Tabel `escalation_cases` (hasil gabungan migrasi)
`id`, `conversation_id` (FK cascade), `escalation_id` (nullable FK `escalations` nullOnDelete), `message_key`, `customer_name`, `customer_email`, `product`, `receipt_number`, `purchase_date` (string), `first_refund_date` (string), `team` (string), `reason` (**text**), `reason_id` (text), `category`, `priority` (default `normal`), `status` (default `open`), `summary` (text), `summary_id` (text), `problem_details` (text), `problem_details_id` (text), `internal_notes` (text), `whatsapp_text` (text), `sheet_text` (text), `resolution` (text), `refund_stage`, `assigned_to` (FK users nullOnDelete), `created_by` (FK users nullOnDelete), `escalated_at`, `last_notified_at`, `resolved_at`, `closed_at`, timestamps. Indeks: `status`, `team`, `priority`, `(conversation_id, status)`.
`escalation_case_events`: `escalation_case_id` (FK cascade), `user_id` (nullable FK nullOnDelete), `type`, `body` (text), `meta` (json), timestamps; indeks `(escalation_case_id, created_at)`.

### Perilaku model
- Aksesor `customer_name`: nilai kolom → `conversation.contact_name` → `conversation.contact_email`; `customer_email`: kolom → `conversation.contact_email`.
- `case_name` (komputasi, tidak disimpan) = `composeCaseName(escalation.name, customer_name)`.
- SLA: `slaDeadline` = (`last_notified_at ?? escalated_at ?? created_at`) + **24 jam**; `slaCountdownFormatted` = `HH:MM:SS` (awalan `-` bila lewat; `Selesai` bila tidak aktif); badge: tidak aktif → `bg-label-secondary text-secondary`, lewat → `bg-label-danger text-danger`, ≤14400 detik → `bg-label-warning text-dark`, selain itu `bg-label-success text-success`.
- Notifikasi: `notificationStatusText`: `Belum dikabari` / `Sudah dikabari (baru saja)` (≤1 mnt) / `Sudah dikabari ({n} mnt lalu)` / `Sudah dikabari ({n} jam lalu)` (<24 jam) / `Perlu update (>{n} hr lalu)`; badge `bg-warning text-dark` / `bg-success` / `bg-danger`.
- `matchingEscalation()`: relasi `escalation`, atau cari tipe berdasar `reason` (nama/key persis, lalu `LIKE` nama/deskripsi) — dipakai memilih template email/teks; fallback ke `EscalationSetting::current()` lalu default statis.
- Penulisan timeline: `recordEvent(type, userId, body, meta)`.

### `EscalationCaseService` (satu-satunya jalur tulis kasus; tiap mutasi mencatat event)
| Metode | Efek |
|---|---|
| `changeStatus(case, status, actor, note)` | no-op bila sama; **melempar `DomainException('Kasus yang sudah selesai tidak dapat dibuka kembali.')` bila kasus final → non-final**; set `resolved_at`/`closed_at` bila baru; event `status_changed {from,to}`; bila menjadi resolved/closed dan ada `ConversationCase` → `pushAction('refund_processed' bila reason mengandung "refund" selain itu 'resolution_completed', 'Resolution confirmed: {reason}', 'agent:{id}')` |
| `changePriority` | no-op bila sama; event `priority_changed {from,to}` |
| `assign` | event `assignee_changed`. **Fakta (grep):** metode ini tidak dipanggil dari mana pun; kolom `assigned_to` hanya terbaca (relasi `assignee`) dan tidak ada UI/route yang menetapkannya |
| `addNote` | tambah ke `internal_notes` dengan awalan `[d M Y H:i · {nama}] `; event `note_added` |
| `addUpdate(update, refundStage?)` | set `refund_stage` bila ada; event `update_added` |
| `resolve(resolution)` | `status=resolved`, `resolved_at ??= now`; event `resolved` |
| `close` | `status=closed`, `closed_at`/`resolved_at ??= now`; event `closed` |
| `sendCustomerUpdate(subject, body)` | buat `Draft` (`provider='escalation'`, `status=active`, `version=1`), kirim via `GhlSendService`; `last_notified_at=now`; event `customer_update {subject}`. Subjek kosong → `ReplySubjectFormatter::build` |
| `sendApprovedNotification` | render `getApprovedSubject/Body` dengan placeholder (`case_name, subject, customer_name, customer_email, product_name, reason, problem_details, summary, agent_name (nama aktor/'Tim Support'), team, priority, date`), kirim, lalu `resolve(body)` |
| `sendInProgressNotification` | render `getInProgress*`, kirim; bila status `open` → `changeStatus(in_progress, 'Pemberitahuan dikirim ke customer: Sedang Diproses.')` |
| `sendRejectedNotification` | render `getRejected*`, kirim, lalu `close` |
| `sendResolutionNotification` / `sendProgressReminder` | alias ke `sendApproved…` / `sendInProgress…` |

`resolve()` dan `close()` **tidak** memeriksa finalitas (kasus `closed` dapat ditandai `resolved` dan sebaliknya — keduanya final).

### Rute & izin (semua `auth`)
Grup `escalations.*` memakai `permission:manage escalations`. Tambahan `permission:manage ai center` pada: `settings`, `types.store`, `types.update`, `types.destroy`.
| Rute | Aksi |
|---|---|
| `GET /escalations` | daftar (filter `team,status,priority,escalation_id,reason(LIKE),date,q`; urut: belum selesai dulu, lalu urutan status `open<waiting_for_team<in_progress<waiting_for_customer<resolved<closed`, lalu `escalated_at` desc; paginate 15; kartu hitung status & tim aktif) |
| `GET /escalations/{escalation}` | detail (+ pesan thread, template balasan published, opsi status/prioritas/refund stage) |
| `GET /escalations/{escalation}/detail-json` | JSON detail (lihat di bawah) |
| `PUT …/status`, `PUT …/priority`, `POST …/notes`, `POST …/updates`, `POST …/customer-update`, `POST …/resolve`, `POST …/close` | aksi manual (validasi: `status` enum + `note` ≤2000; `priority` enum; `note` req ≤5000; `update` req ≤5000 + `refund_stage` enum; `subject` ≤998 + `body` req; `resolution` ≤5000) |
| `POST …/action-in-progress`, `…/action-approved`, `…/action-rejected` (+ alias `send-reminder`, `quick-resolve`) | kirim email templat + efek status (di atas); `subject` (≤998, nullable) dan `body` (nullable) menimpa templat |
| `DELETE /escalations/{escalation}` | **menghapus kasus** (tanpa pemeriksaan tambahan di luar izin grup; kasus dan event ikut terhapus oleh FK cascade). **[Fakta]** tidak ada kebijakan "jangan hapus" di kode. |
Flash/pesan (Indonesia): `Status escalation diperbarui.`, `Prioritas escalation diubah.`, `Catatan internal ditambahkan.`, `Update ditambahkan ke timeline.`, `Update terkirim ke customer dan tercatat di timeline.`, `Escalation ditandai Resolved.`, `Escalation ditutup (Closed).`, `Pemberitahuan "Sedang Diproses" berhasil dikirim ke customer.`, `Kasus Disetujui & email konfirmasi berhasil dikirim ke customer.`, `Kasus Ditolak/Dibatalkan & email pemberitahuan berhasil dikirim ke customer.`, `Data eskalasi berhasil dihapus.`;
galat: `Gagal mengirim update ke customer: …`, `Gagal mengirim email update: …`, `Gagal menyetujui kasus: …`, `Gagal menolak/membatalkan kasus: …`. Untuk `action-*` dengan `Accept: JSON`: `{success:true,message}` atau HTTP 500 `{success:false,message}`.

### `detail-json` (efek samping tulis yang disengaja)
Memuat relasi; mencoba `extractInformation` untuk melengkapi `customerPhone`, `contactId`, `tags`, dan mengisi **kolom kasus yang kosong** (`purchase_date`, `receipt_number`); mem-parse `purchase_date`, `receipt_number`, `first_refund_date` dari `internal_notes` (pola `Purchase Date:`, `Receipt Number:`, `Date of First Refund Request:`; nilai berawalan `{` diabaikan); **memaksa awalan `REC`** pada `receipt_number` yang tersimpan;
mengisi `whatsapp_text` dari `internal_notes`, atau merender `escalation.whatsappTemplate()`; mengisi `sheet_text` dari `sheetTemplate()` (atau default); bila `reason_id`/`problem_details_id` kosong memanggil AI (`json()`, penerjemah ke Indonesia → `reason_id, problem_details_id, summary_id`); lalu `saveQuietly()` bila ada perubahan.
Isi respons: `id`, Tab 1 (customer, kontak, produk, receipt, tanggal, prioritas/status/tim + badge, SLA, `escalated_at` `d M Y, H:i WIB` zona `Asia/Jakarta`, status notifikasi, resolusi), Tab 2 (`reason(_id)`, `category`, `problem_details(_id)`, `summary(_id)`), Tab 3 (`whatsapp_text`, `sheet_text`), `internal_notes`, `conversation_url`, templat email (`in_progress_*`, `approved_*`, `rejected_*`) yang sudah dirender, dan `events[]` (`type, body, user ?? 'Sistem', created_at`).
Nilai kosong ditampilkan `-`.

---

## 7.6 Kriteria penerimaan (eskalasi)

1. `POST /inbox/{c}/escalate-dynamic` tidak membuat baris `escalation_cases` dan tidak mengubah `conversation_cases.escalation_status`.
2. `escalate-confirm` untuk tipe bertim `billing` membuat satu `escalation_cases` (`status=open`, `team=billing`, `priority` dari tipe) **dan** `conversation_cases.escalation_status='escalated'`, `escalation_team='Billing'`; bila salah satu gagal, tidak ada yang tersimpan.
3. `escalate-confirm` kedua untuk percakapan+tim yang sama saat kasus pertama `open/in_progress/waiting_*` → HTTP 409, tidak ada baris baru. Untuk tim lain → berhasil. Setelah kasus pertama `resolved/closed` → berhasil dan kasus lama tidak berubah.
4. Tipe tanpa `configuration.team` (mis. dibuat dari AI Center → Escalations) → precheck/confirm HTTP 422 dengan `UNKNOWN_TEAM_MESSAGE`; klien yang mengirim `team=other` tidak mengubah tim kasus.
5. Kasus `resolved` tidak dapat dipindah ke `open` (`DomainException` → flash error pada `PUT …/status`).
6. Tiap mutasi (status, prioritas, catatan, update, resolve, close, email ke customer) menambah satu event pada linimasa.
7. `action-approved` mengirim email via kanal percakapan GHL, mencatat `customer_update`, dan menjadikan kasus `resolved`; `action-rejected` menjadikan `closed`; `action-in-progress` mengubah `open → in_progress`.
8. `receipt_number` yang tersimpan/ditampilkan pada kasus selalu berawalan `REC` (kecuali `-`, kosong, atau berawalan `{`).
9. Pengguna tanpa `manage escalations` mendapat 403 pada semua rute di atas; pengguna tanpa `manage ai center` mendapat 403 pada `settings` dan `types.*`.
