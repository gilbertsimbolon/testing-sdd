# 05 — Pipeline "Generate Reply" (case-centric, dua tahap LLM)

> SDD 0.1 · Diaudit dari: `app/Http/Controllers/DraftController.php`, `app/Services/{AiGenerationService,DraftService,AnalysisService}.php`,
> `app/Services/Case/*`, `app/Services/AiCenter/{InboxToolsService,TemplateVariableResolver}.php`,
> `app/Services/AiCenter/Support/{ConversationThreadFormatter,InboxToolPromptFactory}.php`,
> `app/Support/{ReplySubjectFormatter,AiReplyBodySanitizer}.php`, `app/Models/{Conversation,ConversationCase,Draft,Message,Analysis}.php`,
> `app/Enums/{CaseNextAction,CaseStage,CaseEscalationStatus,FrustrationLevel,RecommendedAction*}.php`.
> Teks prompt lengkap (verbatim) ada di `05a-lampiran-teks-prompt-dan-pola.md`.

---

## 5.1 Ringkasan arsitektur

Satu klik "Generate AI Reply" / "Regenerate" menjalankan **dua pemanggilan LLM berurutan** (dan hingga dua percobaan ulang):

```
POST /inbox/{conversation}/drafts/generate
  └─ AiGenerationService::generateReply  (lock per-percakapan)
       ├─ CaseContextBuilder::build        → CaseContext (thread, memori kasus, KB, template, aturan eskalasi, instruksi AI, data customer/payment)
       ├─ guard "tidak ada pesan customer (baru)" → tanpa token, lempar NO_CUSTOMER_MESSAGE
       ├─ CaseReplyGenerator::generate
       │     ├─ LLM #1  (CasePromptFactory::buildDecisionPrompt) → JSON {case_state{…, next_best_action, action}}
       │     ├─ CaseDecisionParser::parse (validasi ketat + ActionRegistry)
       │     ├─ ActionExecutor::execute (bila ada action) → ExecutionResult
       │     ├─ LLM #2  (FinalReplyGenerator → buildReplyPrompt) → JSON {subject, reply_body}
       │     ├─ AiReplyBodySanitizer::clean
       │     └─ ReplyValidator::validate (+1 koreksi ulang bila hardFail) → AiLog tercatat selalu
       └─ DecisionExecutor::execute → DraftService::save + CaseStateService::save (+ ActionExecutor::runRecommended)
```

Prinsip yang mengikat:
- **AI hanya merekomendasikan.** Tidak ada jalur AI yang membuat `EscalationCase` atau mengubah
  `conversation_cases.escalation_status` menjadi `escalated` (hanya tombol agen "Sudah di eskalasi" — lihat 07).
- **Tanpa pesan customer (baru) = tanpa aksi, tanpa token.**
- **Memori kasus + delta**: giliran lanjutan hanya mengirim memori tersimpan + pesan baru.
- **Satu `AiLog` ditulis pada setiap percobaan** (sukses/gagal) untuk audit.
- **Draft tidak pernah dikirim otomatis**; agen meninjau lalu menekan Send.

---

## 5.2 Endpoint & kontrak HTTP

`POST /inbox/{conversation}/drafts/generate` (route name `inbox.drafts.generate`), middleware `auth`, `nostore.json`,
`permission:inbox`, dan `permission:generate ai|regenerate ai` (salah satu cukup — sintaks Spatie `|`).

`{conversation}` di-resolve oleh `Conversation::resolveRouteBinding`: nilai numerik → cari `id` lokal, bila tak ada → `ghl_conversation_id`;
nilai non-numerik → `ghl_conversation_id`; tidak ketemu → 404. Pemeriksaan kepemilikan: `AuthorizesConversationAccess` (lihat 02.7).

**Input**: `as_new_version` (bool), `regenerate` (bool), `feedback[]` (chip), `feedback_text` (string, di-trim, kosong → null),
`reply_to_message_id` (string; menargetkan satu pesan). Chip yang diizinkan (selain itu dibuang):
`too_generic, wrong_information, missing_context, wrong_tone, did_not_follow_sop, too_long, too_short, unnecessary_question, other`.

**Respons sukses (HTTP 200)**:
```json
{
  "success": true,
  "reply_to_message_id": "…|null",
  "draft": {"id":1,"subject":"…","body":"…","version":1,"status":"active"},
  "knowledge_hint": "…|null",
  "validation_warnings": ["…"],
  "recommended_actions": [ … ],
  "ai_case_summary_html": "<render inbox.components.ai-case-summary>"
}
```

**Respons galat** (semua `success:false`):

| Penyebab | HTTP | `error_code` | Catatan |
|---|---|---|---|
| `AiNotConfiguredException` | 422 | `AI_NOT_CONFIGURED` | `message` dari exception (lihat 04.4) |
| `GenerateReplyException` | 422 | `$e->errorCode` | + `details` (lihat tabel kode di 04.6) |
| Exception lain | 500 | `SYSTEM_ERROR` | "Terjadi kesalahan sistem saat membuat draf. Silakan coba lagi; jika berlanjut, hubungi admin." (`report($e)`) |

**`knowledge_hint`** (non-blokir), urutan prioritas:
1. Tidak ada `knowledge_bases` ber-`status=published` sama sekali → "Knowledge Base masih kosong. AI membuat balasan ini dari percakapan & data pelanggan saja — tambahkan knowledge (policy / SOP / FAQ / product info) di AI Knowledge → Knowledge Base agar balasan lebih akurat, atau jawab manual bila ragu."
2. Tidak ada `case` → `null`.
3. `case.confidence < 0.45` → "AI kurang yakin dengan balasan ini (confidence {round(confidence*100)}%). Review Knowledge Base yang relevan atau jawab manual sebelum kirim."
4. `case.missing_info` tidak kosong → "AI menandai info yang masih kurang: {3 pertama dipisah '; '}. Cek balasan sebelum kirim."
5. Selain itu `null`.

**`validation_warnings`** = `case.lastAiLog.validation_violations[].message` (yang terisi).

---

## 5.3 Orkestrasi (`AiGenerationService`)

1. **Lock**: `Cache::lock("case-generate:conversation:{id}", 30)->block(5, …)` — satu generate per percakapan; menunggu hingga 5 detik.
2. `existingDraft` = draft `status=active`. `isRegenerate = regenerate || existingDraft !== null` (adanya draft aktif otomatis berarti **Smart Regenerate**).
3. `CaseContextBuilder::build(conversation, {regenerate: isRegenerate, reply_to_message_id})`.
4. `context.messageCount === 0` → `GenerateReplyException::missingConversation()`.
5. **Guard tanpa pesan baru**: `hasCaseMemory = case != null && case.last_message_at != null`.
   `nothingNew = hasCaseMemory ? !hasNewCustomerMessage : !hasCustomerMessage`.
   Bila `nothingNew && !isRegenerate && replyToMessage === null` → `recordNoAction()` (tulis `AiLog` `generation_mode='no_action'`,
   token 0, `error='no_action: no new customer message to reply to'`, status Success; dan `CaseStateService::save` dengan
   `{next_best_action:'no_action', reply_strategy:'No customer message to respond to — no action taken.'}`), lalu lempar
   `noCustomerMessage(sinceLastReply: hasCaseMemory)`.
6. `CaseReplyGenerator::generate(conversation, context, {regenerate, previous_draft_body, previous_reasoning = case.last_reasoning, feedback, feedback_text, reply_to_message})`.
7. `DecisionExecutor::execute(conversation, result, context, {as_new_version, is_regenerate})`.
8. Outcome `no_action` → `noCustomerMessage(sinceLastReply: true)`. Selain itu kembalikan `outcome.draft` (null → `aiProviderError(null, 'No draft was produced…')`).

---

## 5.4 Perakitan konteks (`CaseContextBuilder`, `ContextResolver`)

**Pesan**: `InboxToolsService::messagesFor(conversation)` — percakapan GHL → `GhlThreadLoader::messages(ghl_id)` (live, lihat 03.4);
lainnya (Gmail) → `conversation.messages()` urut `sent_at`. Diurutkan `sent_at` naik.
- `cut = case.last_message_at`; `delta` = pesan dengan `sent_at > cut` (tanpa cut → semua).
- `lastMessageAt/lastMessageKey` dari pesan terakhir; key = `ghl_message_id ?: id ?: sent_at ISO8601 ?: ''`.
- `hasAnyCustomerMessage` / `hasNewCustomerMessage` = ada `sender_type=Customer` di semua / delta.

**Pesan target** (`reply_to_message_id`): dicari di semua pesan dengan kecocokan `id`, `ghl_message_id`, atau `gmail_message_id` (string).

**Mode `delta` vs `full`**:
- `needsRebuild(case, deltaText)` bernilai `true` bila: tidak ada case/`last_message_at`; **atau** `confidence < 0.45` (`REBUILD_CONFIDENCE_FLOOR`);
  **atau** `deltaText` cocok regex koreksi `\b(actually|instead|no longer|changed my mind|change of mind|not (a )?refund|don'?t want (a )?refund|that'?s (wrong|not right)|correction|different (issue|problem|matter)|forget what i said|scratch that)\b` (i);
  **atau** `case.version >= 8` dan `confidence` ≠ null dan `< 0.7`.
- `needsRebuild = needsRebuild(...) || replyToMessage !== null`.
- `canDelta = case && case.last_message_at && !regenerate && !needsRebuild && replyToMessage === null && deltaCount > 0`.
- `mode = canDelta ? 'delta' : 'full'`. `memoryRebuilt = case && case.last_message_at && mode==='full' && !regenerate && needsRebuild`.
- `thread` untuk model = `format(delta)` (mode delta) atau `format(semua)` (mode full), keduanya `includeTimestamps: true`.

**Format thread** (`ConversationThreadFormatter::format`): tiap pesan → `"{[M j, Y] }{Customer|Agent}: {body bersih}"`, dipisah `"\n\n"`; pesan kosong dibuang.
Body bersih (`normalizeBody`): bila mengandung HTML → pisahkan riwayat kutipan HTML (`EmailBodyRenderer::splitQuotedHistory`), ubah ke teks polos
(`toPlainText`), pisahkan kutipan teks (`splitQuotedPlainText`), ambil bagian utama (bila kosong pakai teks polos penuh);
bukan HTML → `splitQuotedPlainText`, ambil utama (bila kosong pakai mentah). Label pengirim: `Customer` bila `sender_type=Customer`, selain itu `Agent`.

**Data customer** (`safeExtractInformation`): hanya untuk percakapan GHL (punya `ghl_conversation_id`); selain itu `[]`.
Memanggil `InboxToolsService::extractInformation` (lihat 5.10); gagal → `warning` dan `[]`.
`customer = {name: extract.customer_name ?? contact_name, email, phone, company_name, tags, custom_fields}`;
`purchaseSummary = {product, purchase_date, purchase_price, receipt_number}`; `payments = extract.payments`.

**Pergeseran topik** (`topicShifted`, hanya relevan di mode delta): tanpa case → `true`; "known" = gabungan lowercase `intent, problem, product, customer_goal, secondary_intents`;
`known === ''` → `true`; token delta = kata `[a-z0-9]` panjang ≥4 unik; kosong → `false`; `overlap` = token yang `str_contains(known, token)`;
`true` bila `overlap === 0 && jumlah token >= 4`.

**Analisis RAG opsional** (`CaseAnalyzer`, dikendalikan `ai.analysis.enabled`, **default false**): satu pemanggilan LLM `json()` yang menghasilkan
`{intent, secondary_intents, entities, problems, retrieval_queries}` dari thread (dipotong 12.000 karakter) + ringkasan kasus sebelumnya.
Gagal/nonaktif → `null` (kembali ke sinyal heuristik). Teks prompt ada di lampiran 05a bagian D.

**Sinyal pengetahuan** (`knowledgeSignal`) = baris yang digabung `"\n"` dari: `analysis.retrievalSignal()` (jika ada), `thread` sinyal, dan gabungan `intent problem reason product customer_goal secondary_intents` dari case.
`signalThread` = thread model, dengan awalan `"[Target Reply Message]:\n{body target}\n\n"` bila ada pesan target.
Kata kunci tambahan = `[case.intent, case.product, ...secondary_intents, ...missing_info, ...analysis.keywords()]` (unik).

**Knowledge** (`ContextResolver::resolveKnowledge`): mode `delta` && !topicShifted && ada `case.relevant_kb_ids` → pakai ulang KB tersimpan
(`reason='Carried over from the case memory (still relevant)'`, `score=1.0`); jika hasilnya kosong atau kondisi tidak terpenuhi →
`KnowledgeRetriever::retrieve(signal, keywords, case.product, null, case.intent)` (lihat 5.9).

**Template balasan** (`resolveTemplates`): mode delta && !topicShifted && ada `case.relevant_template_ids` → `ReplyTemplate` itu yang `published()`; bila kosong →
`ReplyTemplate::published()->orderBy(category)->orderBy(name)->limit(15)`.

**Sisa konteks** (selalu): `escalationRules = Escalation::enabled()->ordered()`, `forbiddenActions = ForbiddenAction::orderBy(label)`,
`aiInstructions = AiInstruction::active()->orderedForPrompt()`, `settings = AiCenterSetting::current()`, `channel = conversation.channelValue() ?? 'email'`.

---

## 5.5 LLM #1 — Keputusan (`CasePromptFactory::buildDecisionPrompt`)

Pesan: `[system, user]`. `system` = bagian-bagian (yang tidak kosong) digabung `"\n\n" + "--------" + "\n\n"`, urutan:
1. `decisionRoleSection` (nama perusahaan = `settings.company_name ?: 'the company'`)
2. `targetMessageSection` (hanya bila ada pesan target)
3. `coreBehaviorSection`
4. `strictAntiHallucinationSection`
5. `safetyAndAccuracySection`
6. `aiInstructionsSection` — daftar `### {name} [{TYPE}]` + isi instruksi; bila `context.aiInstructions` kosong, query ulang `AiInstruction::active()->orderedForPrompt()`; tetap kosong → bagian dihilangkan
7. `customerProfileSection` (Name/Email/Phone; kosong semua → dihilangkan)
8. `orderDataSection` (bila ada `payments` atau `purchaseSummary`)
9. `caseStateMemorySection` (tanpa case: "first time AI has looked at this case (no previous case state saved).")
10. `relevantKnowledgeSection` (dipisah: Policies/SOP/Escalation Rules, Reply Templates dari KB, Knowledge Base umum; kosong → "No Knowledge Base article matched this case. Answer based on facts or ask clarifying questions; do NOT invent policy.")
11. `actionCapabilitiesSection` (daftar aksi dari `ActionRegistry::promptDescription()` + panduan memilih `next_best_action`)
12. `replyToneAndFormattingSection`
13. `regenerateSection` (hanya saat regenerate)
14. `decisionOutputFormatSection` (+ catatan WhatsApp ~120 kata bila kanal `whatsapp`)

`user` = header + thread. Header (mode delta): "NEW messages since your last analysis of this case (each line prefixed with its real date). The Case State So Far above is your memory — do not re-read a full history you were not given."; mode full: "Customer Conversation (messages listed chronologically):". Thread dipotong `Str::limit(thread, 8000, '')`.
> **Fakta/risiko:** `Str::limit` mempertahankan **8000 karakter pertama**, sehingga pada thread >8000 karakter (mode full) pesan **terbaru** yang terpotong. Dipertahankan apa adanya.

Keluaran yang diminta: JSON `{"case_state": {customer_goal, underlying_problem, known_facts[], missing_information[], next_best_action: ASK|ANSWER|ASSIST|INFORM|ACTION|ESCALATE|NO_ACTION, action}}`
dengan `action: {type, parameters}` bila ACTION/ESCALATE, dan blok opsional `refund`. **Tanpa `reply_body`.**

### Aksi terdaftar (`ActionRegistry`)
`validate(action)` menolak tipe tidak dikenal dan parameter yang gagal skema, lalu hanya meneruskan parameter yang dideklarasikan.

| Tipe | Deskripsi | Parameter (semuanya `nullable|string`) |
|---|---|---|
| `refund_review` | Submit a refund request for billing/management review | `transaction_id, order_id, reason, amount` |
| `cancel_subscription` | Submit a subscription cancellation request | `subscription_id, reason` |
| `reset_password` | Trigger a password reset email for the customer account | `email` |
| `lookup_order` | Lookup customer purchase, receipt, or transaction records | `order_id, query` |
| `send_invoice` | Resend receipt or invoice to customer email | `invoice_id, order_id` |
| `escalate_case` | Escalate the case to human specialist or team review | `category, reason` |
| `escalate` | Escalate the case to human specialist or team review | `target, category, reason, details` |
| `recommend_escalation` | Recommend escalating case to specialist team | `target, category, reason` |

---

## 5.6 Parser keputusan (`CaseDecisionParser::parse`)

Mengembalikan struktur terstandar atau melempar `AiResponseException` (kode `AI_PROVIDER_ERROR`, pesan sesuai):
- bukan array → "AI response was not valid JSON."; tanpa `case_state` → "AI response missing required case_state."
- field wajib di `case_state`: `customer_goal, underlying_problem, known_facts, missing_information, next_best_action` (kunci harus ada) → bila tidak: "AI response case_state is missing required field: '{field}'."
- `next_best_action` di-uppercase; alias: `REPLY→ANSWER`, `NONE|DO_NOTHING→NO_ACTION`, `CLARIFY→ASK`, `PROCEED→ACTION`; di luar `ASK, ANSWER, ASSIST, INFORM, ACTION, ESCALATE, NO_ACTION` → "AI response case_state has invalid next_best_action: '{x}'."
- `action` (bila array dengan `type` terisi) divalidasi `ActionRegistry`; gagal → "AI response requested invalid action: {pesan}".
- Hasil: `customer_goal, underlying_problem, known_facts[], missing_information[]` (hanya skalar tidak kosong), `next_best_action`, `action`, `refund` (array|null), `intent, product, confidence(float), escalation_team, secondary_intents[], sentiment, frustration_level` (opsional, bila ada di `case_state`).

---

## 5.7 Generator (`CaseReplyGenerator::generate`)

`MAX_ATTEMPTS = 2`. Variabel: `messages = buildDecisionPrompt(...)`. Untuk `attempt` 1..2:

1. Panggil `aiClient->chat(attempt==1 ? messages : messages + [assistant: Str::limit(rawBad,1500), user: <nudge koreksi JSON>])`; gabungkan `usage` (jumlahkan `prompt_tokens`, `completion_tokens`, `total_tokens` semua panggilan).
   - `AiNotConfiguredException` → dilempar langsung (tidak dicatat sebagai AiLog).
   - Exception lain → `status=Failed`, `error=pesan`, simpan `exception`, **berhenti loop**.
2. `decodeJson(raw)`: hilangkan code fence (``` / ```json di mana saja), `json_decode`; gagal → ambil objek `{…}` pertama dengan pencocokan kurung (menghormati string/escape).
3. `decoded === null` → `recoverPlainTextReply`: (a) ambil `"reply_body": "…"` dari objek rusak; atau (b) bila bukan JSON (tidak diawali `{`/`[` dan tidak mengandung `"reasoning"`, `"reply_body"`, `"next_best_action"`) dan teks tanpa tag ≥40 karakter → pakai teks sebagai balasan.
   Bila pulih → anggap sukses (`recoveredPlainText`). Bila tidak: `attempt<2 && !looksTruncated` → ulangi dengan nudge; selain itu `Failed` "Model response was not valid JSON".
   `looksTruncated` = (setelah buang fence) diawali `{` dan jumlah `{` > jumlah `}`.
4. `splitResult(decoded)`: wajib `case_state` (array) atau `AiResponseException('AI response missing required case_state.')`; `reasoning = CaseDecisionParser::parse(decoded)`; `replyBody = decoded.reply_body ?? reply ?? body ?? draft ?? ''`; `subject` = `decoded.subject` bila string terisi.
   `AiResponseException` → bila `attempt<2` ulangi, selain itu `Failed` dengan pesan exception.
5. **Eksekusi aksi**: bila `reasoning.action` terisi → `ActionExecutor::execute(action, case ?? firstOrNew, conversation, auth()->user())` → `executionResult`; `actions = [action]` (lihat 5.11).
6. `isNoAction` = `next_best_action` ∈ {`no_action`,`none`,`do_nothing`} (setelah `' '/'-'→'_'`, lowercase). Bila `isNoAction` → `replyBody=''`.
   Bila bukan dan `replyBody` kosong → **LLM #2** `FinalReplyGenerator::generate(context, reasoning, executionResult, options)` (lihat 5.8); gagal ditelan (peringatan); `reply_body`/`subject` diambil bila ada.
7. `replyBody = AiReplyBodySanitizer::clean(replyBody)`. Bila `trim(replyBody) !== '' || isNoAction` → sukses, `break`. Bila `attempt>=2` dan body kosong & bukan no-action → `Failed` "Model did not produce a reply body." Selain itu `retried=true` dan ulangi.
8. Sesudah loop: `Success` + body kosong + bukan no-action → `Failed` dengan pesan: truncated → "AI response was truncated (kemungkinan besar Max Tokens terlalu kecil untuk balasan case-centric)."; `decoded===null` → "AI response was not valid JSON and no readable reply could be recovered."; selain itu "AI response contained no reply_body." `retried && Success` → `error='First response was not valid JSON; the retry with a correction nudge succeeded.'`. `retried && Failed` → akhiran " (after 1 retry)".

**Validasi deterministik** (hanya bila Success, bukan no-action, body tidak kosong): `ReplyValidator::validate(replyBody, reasoning, context, executionResult)`.
`hardFail` (ada pelanggaran `severity='error'`) → **satu** koreksi: `messages + [assistant: Str::limit(rawContent,1500), user: validator.correctionMessage]` → `chat()` ulang; parse (`decodeJson` + `splitResult`); bila body baru tidak kosong dan hasil validasi baru "setidaknya sama bersih"
(`!hardFail` atau `jumlah pelanggaran lebih sedikit`) → adopsi `reasoning/replyBody/actions/rawContent/validation`. Kegagalan koreksi hanya `warning`.
`validationViolations = validation.violations`; bila masih `hardFail` dan `error===null` → `error='Validation: {ringkasan} — review before sending.'` (status tetap Success; agen yang memutuskan).

**AiLog** (selalu dibuat setelah loop): `source=production`, `generation_mode=context.mode`, `memory_version=case.version`, `last_message_key`, `memory_rebuilt`,
`conversation_id`, `intent_id = conversation.analysis?.intent_id`, `workflow_id=null`, `reply_template_id=null`, `provider = config('ai.provider')`, `model = AiConfigurationService::getModel()`, `triggered_by=auth()->id()`,
`matched_rule_ids=[]`, `matched_action_types=[]`, `matched_knowledge_base_ids`, `applied_instruction_ids`, `prompt = flatten(messages)` (`"{ROLE}:\n{content}"` digabung `"\n\n---\n\n"`),
`response` (mentah), `prompt_tokens/completion_tokens/total_tokens`, `latency_ms`, `cost = AiCostEstimator`, `confidence_score` (0..1; >1 dibagi 100; dibulatkan 3 desimal), `validation_violations` (null bila kosong), `status`, `error`.

Setelah log: `exception` → `GenerateReplyException::fromProviderFailure(exception)`; `Failed` tanpa exception → `looksTruncated(raw)` ? `aiResponseTruncated()` : `aiProviderError(null, error ?? 'unusable AI response')`.
Sukses → `CaseReplyResult(replyBody, reasoning, aiLog, usage, latencyMs, mode, relevantKbIds, relevantTemplateIds, appliedInstructionIds, memoryRebuilt, actions, validationViolations, executionResult, subject)`.

---

## 5.8 LLM #2 — Balasan (`FinalReplyGenerator`, `buildReplyPrompt`)

Bagian system (berurutan, dibuang bila kosong): `replyRoleSection` ("Role: Customer Support Communicator"), `targetMessageSection`, **`executionTruthSection`**, `strictAntiHallucinationSection`, `safetyAndAccuracySection`,
`aiInstructionsSection`, `understoodCaseSection` (Customer Goal / Underlying Problem / Known Facts / Missing Information dari `case_state`), `customerProfileSection`, `orderDataSection`,
`relevantKnowledgeSection`, `relevantTemplatesSection` (template balasan dengan `Str::limit(body, 800)`), `replyToneAndFormattingSection`, `regenerateSection`, `replyOutputFormatSection`.
`user` = header + thread (aturan sama seperti 5.5).

**`executionTruthSection`** memaksa kejujuran aksi: `executionResult===null` → "No Backend Action Executed" (dilarang mengklaim tiket/refund/eskalasi); `status==='skipped'` → tidak dieksekusi (eskalasi hanya oleh agen via "Sudah di eskalasi");
`success` → boleh mengonfirmasi (dengan `Reference` bila ada); gagal → dilarang mengklaim, harus menyatakan sedang ditinjau.

Keluaran: `{"subject": "...", "reply_body": "..."}`. `extractReplyPayload`: buang code fence; JSON valid → `reply_body ?? reply ?? body`, `subject`; regex `"reply_body": "…"` dalam teks; selain itu seluruh teks dianggap balasan. Hasil dibersihkan `AiReplyBodySanitizer`. Exception pemanggilan → `{reply_body:'', subject:null}`.

**`AiReplyBodySanitizer::clean`**: buang baris awal `Subject:` (berulang), satu baris awal `Re: …`, semua baris yang diawali `>` (kutipan) dan baris `On … wrote:`; trim; kolaps ≥3 baris kosong menjadi 2.

**Bahasa:** prompt mewajibkan balasan dan subjek **dalam bahasa Inggris** ("Never use Indonesian or any other language").

---

## 5.9 Retrieval knowledge (`KnowledgeRetriever`)

Sumber: `KnowledgeBase::where(status=published)->orderBy(sort_order)`. Kosong → koleksi kosong. `MAX_RESULTS = 10`.
Skor kata kunci per artikel: `+3.0` untuk tiap `keywords[]` yang muncul sebagai frasa (lowercase `str_contains`) di haystack (`caseText + kata kunci tambahan`); ditambah `min(0.5 × jumlah token judul (≥3 huruf) yang ada di haystack, 5.0)`.
`is_policy` = tipe KB `isBusinessRule()` (policy, refund_policy, company_policy, billing_policy, account_policy, sop, terms, business_rule, escalation, procedure).

**Mode kata kunci (default)**: kebijakan ber-skor>0 + non-kebijakan ber-skor ≥ `1.0` → urut skor menurun, ambil 10; lalu tambahkan kebijakan ber-skor 0 sebagai cadangan (unik, total ≤10). `score = round(skor, 2)`.

**Mode hybrid** (`ai.kb.semantic_retrieval=true` **dan** `EmbeddingClientInterface::isAvailable()`): sinyal (Intent/Product/Topic + kata kunci + teks kasus, dipotong 4000 karakter) di-embed sekali; kemiripan kosinus terhadap semua artikel ber-`embedding` (tidak ada → kembali ke mode kata kunci; gagal embed → `warning` + mode kata kunci).
`combined = semantic_weight(0.65)×cos + keyword_weight(0.35)×(skorKata/max(maxSkorKata,1)) + product_match_boost(0.10 bila product/topic/intent artikel sama persis (case-insensitive) dengan kasus)`.
Pemilihan: kebijakan dengan `combined ≥ min_combined_score(0.15)` atau skorKata>0; non-kebijakan `combined ≥ 0.15`; urut `combined` menurun, ambil 10; tambah kebijakan "idle" sebagai cadangan.

**Embedding** (`KnowledgeEmbeddingService`): aktif bila `ai.embeddings.enabled` **dan** client tersedia. `embedIfStale(article)` (best-effort, gagal hanya log) hanya bila `needsEmbedding(model)`; `embedStale(force)` memproses artikel published per chunk `batch_size` (96); menyimpan `embedding`, `embedding_model`, `embedding_hash`, `embedded_at`.
Perintah: `php artisan kb:embed [--force]` (keluaran tabel `Embedded | Skipped (up to date) | Failed`; exit code FAILURE bila ada gagal).

---

## 5.10 Data customer & payment untuk konteks (`InboxToolsService::extractInformation`)

**Tanpa AI** — murni pembacaan GHL. Di-cache 5 menit pada kunci `inbox-extract-info:{conversation.id}` (`force_refresh` melewati cache).
1. Kontak = `getContact(conversation.contact_id)` (gagal/tanpa id → `null`).
2. `extractPurchaseInfo(contact.customFields)`: cocokkan kunci custom field (lowercase, hanya `a-z0-9`) terhadap alias:
   - `product`: `product, productname, productpurchased, itempurchased, item, productbought`
   - `purchase_date`: `purchasedate, dateofpurchase, orderdate, datepurchased, transactiondate`
   - `purchase_price`: `purchaseprice, price, amount, orderamount, ordertotal, transactionamount, total, paymentamount`
   - **`receipt_number`: `receiptnumber, receiptno, receipt, invoicenumber, invoiceno, ordernumber`** (alias "Order ID"/"Transaction ID" sengaja **tidak** dipakai)
   Nilai pertama yang cocok per target; array digabung `", "`. `purchase_date` diformat `formatPurchaseDate`, `receipt_number` di-`trim` (`formatReceiptNumber`). Sisa field tak terpakai → `custom_fields`.
3. `payments = GhlPaymentService::getAllPaymentDetails(contact_id)` (lihat 03.7).
4. `fillLegacyPurchaseFields`: bila ada payment, pilih yang `status` ∈ {`paid, completed, succeeded, success`} dengan `created_at` terbaru; bila tidak ada → `payments[0]`. Isi **hanya field yang masih kosong**: `product ← payment.product`, `purchase_date ← payment.purchase_date`,
   `purchase_price ← payment.formatted_amount`, dan **`receipt_number ← payment.receipt_display ?? payment.receipt_number`; bila terisi dan tidak diawali `rec` (case-insensitive) maka dijadikan `'REC' . ltrim(nilai, '#')`.**
   > Fakta: awalan `REC` dipaksakan hanya pada jalur ini (nilai custom field `receipt_number` tidak diubah). Nilai `receipt_display` dari GHL yang tidak berawalan "REC" akan menjadi `REC{nilai}`.
5. Hasil: `{customer_name, email, phone, contact_id, conversation_id, channel, company_name, product, purchase_date, purchase_price, receipt_number, payments[], payment_count, tags[], custom_fields[]}`;
   `customer_name = contact.fullName() ?: conversation.contact_name`, `email/phone` serupa.

`TemplateVariableResolver::resolve` menyediakan `receipt_number` dari `receipt_display` payment pertama yang terisi (terbaru) — tetapi hanya dipanggil dari pipeline workflow lama (lihat 5.14).

---

## 5.11 Eksekusi aksi (`ActionExecutor`)

**Aturan keras**: AI hanya merekomendasikan. Tidak ada jalur AI/kirim yang membuat `EscalationCase` atau mengubah `escalation_status` menjadi `escalated`.

`execute(action, case, conversation, actor)` (`conversation`, `actor` tidak dipakai):
| `type` | Hasil |
|---|---|
| `escalate_case`, `escalate`, `recommend_escalation` | `ExecutionResult::skipped` — alasan "Eskalasi hanya dapat dilakukan agent lewat tombol \"Sudah di eskalasi\"." |
| `refund_review` | set `case.refund_requested=true`, `case.refund_reason = params.reason ?? 'Refund requested'` (disimpan), lalu `skipped` dengan alasan yang sama |
| `cancel_subscription` | `skipped` (alasan sama) |
| `reset_password` | `successful('reset_password', 'PWD-'.uniqid(), 'Password reset instructions triggered')` |
| `lookup_order` | `successful('lookup_order', 'ORD-'.uniqid(), 'Order records retrieved')` |
| `send_invoice` | `successful('send_invoice', 'INV-'.uniqid(), 'Invoice resent to customer email')` |
| lainnya | `failed(type, "Unsupported action type: {type}")` |

> **Fakta penting (diverifikasi dari kode):** `reset_password`, `lookup_order`, dan `send_invoice` **tidak melakukan operasi apa pun** (tidak ada pemanggilan email/GHL/DB); mereka mengembalikan hasil "sukses" dengan referensi acak.
> Karena `executionResult->success` bernilai true dan bukan `skipped`, prompt LLM #2 diberi "Backend Action Confirmed SUCCESSFUL" dan `ReplyValidator` menganggap klaim "completion" terkonfirmasi (lihat 5.12).
> Reimplementasi yang setia harus mempertahankan perilaku ini; mengubahnya menjadi aksi nyata adalah perubahan fungsional, bukan kesetiaan.

`ExecutionResult`: `{success, actionType, reference?, message?, error?, data[], status?}`; konstruktor statis `successful`, `failed`, `skipped` (message `"Skipped: {reason}"`, `status='skipped'`, `data.skipped=true`), `skippedAlreadyDone` (`status='skipped_already_done'`).

`runRecommended(case, conversation, actions, actor, priorActions)` — hanya menormalkan status, **tidak mengeksekusi apa pun**; selalu `case.save()`:
- tiap aksi mendapat default siklus-hidup (`status=recommended, executed=false, recommended_at=now, executed_at/result/error=null`), lalu **membawa maju** status lama untuk tipe yang sama bila sebelumnya terkonfirmasi (`executed`/`skipped_already_done`) atau `pending` (status `failed` tidak dibawa);
- tipe eskalasi (`recommend_escalation, mark_for_review, create_internal_case`) yang belum terkonfirmasi, terbuka, dan `case.escalation_status === recommended` → `status=pending`.
`recordHumanEscalation(case, escalationCase, actor)` (dipanggil dari alur tombol agen, lihat 07): `escalation_status=escalated`, `escalation_team = escalationCase.team.label()`, `pushAction('escalated', teamLabel, 'agent:{id}', {escalation_case_id})`, dan tandai aksi tipe eskalasi yang cocok `executed` (`result='success'`, `escalation_case_id`).

**Status aksi** (`RecommendedActionStatus`): `recommended, pending, executing, executed, failed, skipped_already_done, cancelled`; `isConfirmed` = `executed|skipped_already_done`; `isOpen` = `recommended|pending|executing`.

---

## 5.12 Validator balasan (`ReplyValidator`)

`validate(replyBody, reasoning, context, executionResult)` menghasilkan pelanggaran `{code, severity(error|warning), message}`:
- `no_action_with_body` (error): action `no_action` tetapi body tidak kosong. Pesan: `next_best_action is "no_action" but the reply is not empty.`
- `empty_reply` (error): bukan no-action, body kosong, dan `context.hasCustomerMessage`. Pesan: `A reply is due (there is a customer message and the action is not "no_action") but reply_body is empty.`
- Body kosong → berhenti (kembalikan sejauh ini).
- **`unconfirmed_{family}_claim`** (error), untuk keluarga `escalation`, `approval`, `completion`, `ticket`: bila body cocok salah satu pola klaim "sudah terjadi" (lihat lampiran 05a bagian B) **dan** `stateConfirms(family)` false.
  Pesan: `The reply states a {family} action has happened, but the case state does not confirm it. Describe the next step instead — do not claim the action is done.`
- `unverified_figure` (warning): token jumlah uang (`USD|EUR|GBP|$|€|£` + angka) atau referensi (`REC|TXN|INV|ORD` + angka) di body yang tidak muncul di konteks tepercaya
  (thread, payments, customer, purchaseSummary, `case.reason`, `case.problem`, `case.important_facts`; perbandingan lowercase tanpa spasi). Pesan: `The reply contains "{token}" which does not appear in the conversation, customer, or order data — verify it before sending.`

**`stateConfirms(family, case, executionResult)`** bernilai true bila salah satu:
1. `executionResult.success` dan `status !== 'skipped'`: untuk `escalation|ticket` bila `actionType ∈ {escalate_case, escalate, refund_review, cancel_subscription}`; untuk `completion` bila `∈ {refund_review, cancel_subscription, reset_password, send_invoice}`.
2. `case === null` → false (setelah poin 1).
3. Ada `EscalationCase` untuk percakapan itu dengan `status ∈ {resolved, closed}`, atau `refund_stage ∈ {approved, initiated, completed}` (semua keluarga), atau (`family=escalation` dan `status ∈ {open, in_progress, waiting}`).
4. `family ∈ {escalation, ticket}` dan `case.escalation_status === escalated`, atau ada `recommended_actions` bertipe eskalasi berstatus `executed|skipped_already_done`.
5. `case.previous_actions` memuat entri **bukan-AI** (`actor` kosong/`ai` diabaikan) yang teks `action + ' ' + result`-nya mengandung kata kunci keluarga:
   `escalation: escalat, forwarded, handed, assigned, confirm` · `approval: approv, grant, authoris, authoriz, confirm` · `completion: process, issued, completed, refunded, credited, reversed, cancel, confirm` · `ticket: ticket, case created, opened, confirm`.
> Catatan fakta: poin 3 memakai status `waiting`, sedangkan enum `EscalationStatus` yang terverifikasi di 07 memakai `waiting_for_team`/`waiting_for_customer` — nilai `waiting` tidak akan pernah cocok. Dipertahankan apa adanya.

`correctionMessage(result)`: lihat lampiran 05a bagian B.

---

## 5.13 Persistensi keputusan (`DecisionExecutor`, `CaseStateService`, `DraftService`)

### `DecisionExecutor::execute`
`kind = CaseNextAction::coerce(reasoning.next_best_action ?? next_action) ?? Reply`. Alias (`CaseNextAction::coerce`, setelah `' '/'-'→'_'` dan lowercase):
`reply|ask|escalate|use_tool|no_action` apa adanya; `respond, answer, send_reply, continue, continue_flow, continue_refund_flow, proceed, offer_solution, offer_assistance, provide_solution, inform_customer, inform, update_customer, acknowledge, assist, troubleshoot → reply`;
`ask_customer, request_info, request_information, clarify, question → ask`; `escalation, handoff, hand_off, assign_human, recommend_escalation, mark_for_review → escalate`; `tool, action, run_tool, execute → use_tool`; `none, noaction, do_nothing, wait, nothing → no_action`.
(Dengan demikian output LLM `ANSWER/ASSIST/INFORM` → `reply`, `ACTION` → `use_tool`.)

- `result.isNoAction()` → `CaseStateService::save` saja (memori maju, **tanpa draft**), kembalikan outcome `NoAction`.
- Lainnya: `priorActions = case.recommended_actions` (ditangkap **sebelum** ditimpa) → `DraftService::save(conversation, replyBody, asNewVersion, aiLog.id, null, subject)` → `CaseStateService::save(reasoning, memoryOpts + {draft, execution_result})`;
  bila `executionResult === null` → `ActionExecutor::runRecommended(case, conversation, case.recommended_actions, auth()->user(), priorActions)` lalu `case.refresh()`.
- `escalationRecommended` = `escalation_status ∈ {recommended, escalated}`. `toolHint` hanya untuk `use_tool`: `reasoning.tool_needed|tools_needed|tool_request|tool.needed` (array digabung `'; '`) atau 3 `pending_steps` pertama.
- `memoryOpts` = `{ai_log, is_regenerate, last_message_at, last_message_key, relevant_kb_ids, relevant_template_ids, memory_rebuilt, actions}`.

### `DraftService::save(conversation, content, asNewVersion, aiLogId, replyTemplate, customSubject)`
- **Subjek**: `replyTemplate.subject` (bila terisi) → atau `ReplySubjectFormatter::build(customSubject, conversation)` bila `customSubject` terisi → atau `build(conversation.latestKnownSubject() ?? conversation.subject, conversation)`.
- `content = {subject, body, tone:null, confidence:null}`; `type = strtolower(channelValue)`; `provider = AiConfigurationService::getProvider()->value`.
- Bila `aiLogId !== null` → `original_content = content` dan `ai_log_id` (baseline untuk deteksi edit agen: `Draft::wasEditedByAgent`, `editSimilarityPercent` via `similar_text`).
- Draft aktif ada dan `!asNewVersion` → **update** draft itu (`status` tetap `active`). Bila `asNewVersion` → draft lama `status=regenerated`, buat baru `version = lama+1`. Tanpa draft aktif → buat `version=1`, `status=active`.
- **Catatan fakta:** `DraftController` meneruskan `as_new_version` dari request; karena `isRegenerate` otomatis benar saat ada draft aktif namun `asNewVersion` hanya dari flag request, Regenerate tanpa `as_new_version` **menimpa** draft aktif yang sama.

### `CaseStateService::save(conversation, reasoning, opts)` — satu-satunya penulis `conversation_cases`
Dalam `DB::transaction`, `firstOrNew` kasus milik percakapan, `fill`:
`intent` (reasoning.intent|primary_intent|lama), `secondary_intents`, `customer_goal`, `problem` (problem|underlying_problem|problem_summary|problems[0]|lama), `reason`, `product`, `sentiment`,
`sentiment_trajectory` (tambah `{at, sentiment}`; simpan **12** terakhir), `frustration_level` (`FrustrationLevel::coerce`), `stage` (`CaseStage::coerce(current_stage|stage) ?? stage lama ?? information_gathering`),
`completed_steps` (gabungan unik, tidak pernah "un-complete"), `pending_steps` (diganti tiap giliran, dikurangi yang selesai giliran ini), `missing_info` (diganti), `important_facts` (gabungan `known_facts|important_facts`),
`next_action` (`CaseNextAction::coerce`), `recommended_actions` (atau yang lama bila kosong), `confidence` (0..1, >1 dibagi 100, 3 desimal), `escalation_status/team/key` (lihat di bawah), `refund_requested/reason/products/first_refund_request_at` (tanggal pertama, set sekali),
`last_ai_log_id`, `last_draft_id`, `last_reasoning` (= reasoning), `summary` (summary|reply_strategy|lama), `last_message_at/key`, `relevant_kb_ids`, `relevant_template_ids` (unik, int), `memory_rebuilt_at`,
`attempt_count + 1`, `version` (1 bila baru, selain itu +1).
Lalu `pushAction(isRegenerate ? 'regenerate_reply' : 'generate_reply', reply_strategy|summary)`, `save()`, dan **`syncLegacyAnalysis`** (menjaga tabel `analyses` sinkron: `language, summary, customer_intent, intent_id (lama), sentiment (kasar: positive/neutral/negative), customer_status, priority (high bila perlu eskalasi atau frustasi tinggi, selain itu medium), last_customer_request, recommended_action, refund_requested, escalation_required, confidence_score, raw_json`).

**Bila `executionResult` ada dan `reasoning.action` terisi**, `recommendedActions` diganti satu entri: `{type, target (parameters.category|target), details (json parameters), executable:true, status, executed, recommended_at, executed_at, result (reference|message), error, escalation_case_id}`
dengan `status = executionResult.status ?? (escalation-type && case sudah recommended ? 'recommended' : (success ? 'executed' : 'failed'))`.
Tanpa `executionResult`, `recommendedActions` berasal dari `opts.recommended_actions` atau `normalizeActions(opts.actions | reasoning.actions)` (selalu `status=recommended`, `executed=false`).

**Eskalasi sebagai guardrail** (`resolveEscalation`): status `escalated` pada kasus **tidak pernah dibatalkan AI**. Selain itu `wantsEscalation` = `escalation_status` eksplisit `recommended`, atau `next_best_action === 'ESCALATE'`, atau (tanpa eksplisit) `needsEscalation`
(`next_best_action==ESCALATE` atau `needs_escalation|escalation_required|escalation.required|escalation.recommended` ∈ {true,yes,y,1,recommended,required}). Tidak mau → `{none,null,null}`.
Mau → `status=recommended`; tim AI dicocokkan ke aturan `Escalation::enabled()->ordered()` (nama/key/key dengan `_`→spasi, kecocokan sama atau saling-mengandung); tidak cocok → **aturan prioritas tertinggi**; tidak ada aturan sama sekali → `team = teks AI`, `key=null`.
`team = rule.name ?? aiTeam`, `key = rule.key`.

Enum kasus: `CaseStage` (`information_gathering, processing, awaiting_customer, responded, escalated, resolved`), `FrustrationLevel` (`low, medium, high`), `CaseEscalationStatus` (`none, recommended, escalated`) beserta tabel alias `coerce` yang ada di kode.

---

## 5.14 Panggilan kirim & guard klaim (`DraftController::send/approve`)

Dua pintu kirim, keduanya memakai `guardReplyAgainstState`:
- `POST /inbox/{conversation}/drafts/send` (`permission:send email`): validasi `body` (required string), `subject` (sometimes nullable string ≤998). Subjek: composer → draft.subject → `ReplySubjectFormatter::build(...)`. Draft aktif **diperbarui** (`subject`, `body`, `quoted=null`) atau dibuat draft manual (`provider='manual'`, `version=1`, `status=active`, `tone/confidence=null`).
  `dispatchSend`: percakapan GHL → `GhlSendService::sendDraft` (mengembalikan id pesan), selain itu `GmailSendService::sendDraft`. Gagal → HTTP 422 `{success:false, error_code:'SEND_FAILED', message:'Balasan gagal dikirim: {pesan}'}` (+ `report`).
  Sukses → `markConversationRead` (jika belum), respons `{success:true, status:'sent', was_unread:bool}` + `sent_message_html` (render `inbox.components.message-bubble`) **hanya** bila percakapan GHL dan GHL mengembalikan id pesan.
- `POST /inbox/drafts/{draft}/approve` (`permission:approve draft`): guard yang sama, lalu kirim; respons `{status:'sent'}` atau redirect `back()` dengan flash "Balasan berhasil dikirim." Gagal → 422 JSON `Gagal mengirim balasan: …` atau `withErrors(['draft'=>…])`.
- `PUT /inbox/drafts/{draft}` (`permission:edit draft`, `UpdateDraftRequest`): merge `body` (+`subject` bila ada, di-trim); JSON → `{saved_at}`; lainnya flash "Draft berhasil disimpan.".
- `POST /inbox/drafts/{draft}/reject` (`permission:approve draft`): `status=discarded`, flash "Draft ditolak.".

**`guardReplyAgainstState`** (sebelum kirim): bila ada `case` → `ActionExecutor::runRecommended(case, conversation, case.recommended_actions, user)` lalu `refresh`.
Bila request memuat `confirm_claims` atau `confirm_action` benar → catat `case.pushAction('action_confirmed[: {families}]', 'Confirmed by agent at send time', 'agent:{id}')`, `save`, dan **lolos**.
Selain itu `ReplyValidator::unconfirmedClaims(body, case)`; bila ada klaim → blokir dengan JSON 422
`{success:false, error_code:'REPLY_CLAIMS_UNCONFIRMED_ACTION', message:'Balasan ini menyatakan sebuah tindakan sudah dilakukan padahal status kasus belum mengonfirmasinya: {keluarga}. Perbaiki kalimatnya (mis. "akan kami tindak lanjuti") atau lakukan tindakannya lebih dulu, lalu kirim ulang.', claims, can_confirm:true}`
(non-JSON: `withErrors(['draft'=>message])`).

---

## 5.15 AI Tools manual (`/inbox/{conversation}/ai-tools/*`)

Semua klik manual (tidak ada yang otomatis). Controller `InboxAiToolsController::run`: `authorizeConversation`; `AiNotConfiguredException` → 422 `{message}`; exception lain → `Log::error` + 500 `{message:'Gagal memproses permintaan AI. Silakan coba lagi.'}`; sukses → `{result}`. Param `force_refresh` melewati cache.

| Tool | Rute (permission) | Perilaku |
|---|---|---|
| Summarize | `POST …/summarize` (`summarize thread`) | LLM `json()` dengan prompt `summarize`; cache 60 menit kunci `inbox-tool:summarize:{id}:{md5(thread)}`; `AiLog source=inbox_tool` |
| Translate | `POST …/translate` (`translate email`) | bahasa ∈ `en, id, ja, zh, es, fr, de` (label English/Indonesian/Japanese/Chinese/Spanish/French/German; di luar itu dipakai apa adanya — validasi `TranslateThreadRequest` hanya mengizinkan 7 kode); kunci cache `translate:{kode}` |
| Extract Info | `POST …/extract-info` (tanpa permission tambahan di atas `inbox`) | **bukan AI** — 5.10 |
| Sentiment | `POST …/sentiment` (tanpa permission tambahan) | LLM `json()` prompt `sentiment`; cache 60 menit |

Thread untuk tool = `ConversationThreadFormatter::format(messagesFor(conversation))` (tanpa timestamp). `AiLog` untuk tool: `source=inbox_tool, conversation_id, intent_id=null, triggered_by, prompt=thread, response=json(result), status=Success`; kegagalan log hanya `warning`.
Teks prompt: lampiran 05a bagian E (`summarize`, `translate`, `sentiment`; `escalate` dipakai di 07).

---

## 5.16 Komponen yang ada tetapi TIDAK dipakai jalur produksi (diverifikasi `grep`)

| Komponen | Status |
|---|---|
| `ReplyTemplateRetriever` | tidak direferensikan di luar kelasnya |
| `LegacyCaseStateAdapter` | tidak direferensikan di luar kelasnya |
| `DynamicActionRegistry` (`app/Support`) | tidak direferensikan di luar kelasnya |
| `AnalysisService` (analisis intent berbasis tabel Intent) | diinjeksi ke `InboxToolsService` dan `AiCenterPipeline` tetapi tidak dipanggil dari jalur produksi inbox |
| `AiCenterPipeline`, `WorkflowEngine`, `WorkflowMatchingEngine`, `IntentDetectionEngine`, `PromptBuilder`, `ReplyTemplateResolver`, `TemplateVariableResolver` | hanya terhubung ke Workflow Builder/AI Center (lihat 06), bukan ke "Generate Reply" case-centric |

Reimplementasi boleh menyertakan komponen ini (pengaruhnya nol pada Generate Reply) tetapi tidak wajib untuk kesetiaan perilaku Generate Reply.

---

## 5.17 Kriteria penerimaan (pipeline)

1. Percakapan tanpa pesan customer → generate menolak dengan `NO_CUSTOMER_MESSAGE`, **tidak ada panggilan LLM**, `AiLog.generation_mode='no_action'` tercatat dan memori kasus dimajukan.
2. Generate pertama → `mode='full'`; giliran berikutnya dengan pesan customer baru dan `confidence ≥ 0.45` → `mode='delta'` hanya mengirim pesan baru; teks koreksi ("actually", "changed my mind") memaksa `full` dan `memory_rebuilt=true`.
3. Dua klik Generate bersamaan pada percakapan yang sama diserialisasi oleh lock (tunggu ≤5 detik).
4. Respons LLM berbungkus code fence atau diawali prosa tetap ter-parse; respons terpotong (`{` > `}`) → `AI_RESPONSE_TRUNCATED`; JSON tak valid dicoba ulang sekali dengan nudge.
5. Balasan yang menulis "Your case has been escalated to the billing team" tanpa status terkonfirmasi memicu koreksi ulang satu kali; bila masih salah, draft tetap dikembalikan dengan `validation_warnings` dan **kirim diblokir** (`REPLY_CLAIMS_UNCONFIRMED_ACTION`) kecuali agen mengirim `confirm_claims=true`.
6. `next_best_action=ESCALATE` hanya menghasilkan `escalation_status='recommended'` (tim disnap ke aturan Escalation aktif); tidak ada `EscalationCase` terbentuk.
7. Regenerate dengan feedback chip menyuntikkan kalimat feedback ke prompt dan mengirim balasan sebelumnya + `last_reasoning`.
8. `AiLog` ada untuk setiap percobaan (sukses atau gagal) dengan token dijumlahkan dari semua panggilan.
9. Draft aktif ada + Generate tanpa `as_new_version` → draft yang sama diperbarui (tidak ada versi baru); dengan `as_new_version=true` → draft lama `regenerated`, versi baru `version+1`.
10. Setiap kasus yang tersimpan menjaga baris `analyses` sinkron pada transaksi yang sama.
