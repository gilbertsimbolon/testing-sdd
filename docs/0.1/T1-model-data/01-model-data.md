# 01 — Model Data (skema, enum, relasi)

> SDD 0.1 · Diaudit dari `database/migrations/*` (76 file), `app/Models/*`, `app/Enums/*`. Skema di bawah adalah **hasil akhir** setelah seluruh migrasi dijalankan berurutan.
> Basis data produksi: MySQL (Aiven, lihat 10); tes: sqlite in-memory (`phpunit.xml`). Kode aplikasi tidak boleh memakai SQL khusus MySQL pada jalur yang diuji.
> Catatan: dua migrasi (`widen_channel_and_type_columns_for_ghl_channels`, `move_intent_to_workflows_and_drop_sop`) berisi pernyataan `DB::statement`/`ALTER … MODIFY ENUM` pada bagian `down()` saja.

Konvensi: `PK` = `id` bigint auto-increment; `ts` = `created_at`/`updated_at`; `FK→x (cascade|null)` = foreign key dengan `cascadeOnDelete`/`nullOnDelete`.

---

## 1.1 Pengguna, sesi, izin

**`users`**: `id`, `name`, `email` (unique), `email_verified_at` (null), `password`, `remember_token`, `is_admin` (bool default false; legacy, tidak lagi otoritatif), ts.
Model `User`: `HasRoles` (Spatie), `Notifiable`; `fillable = name,email,password`; `hidden = password, remember_token`; cast `password→hashed`, `is_admin→boolean`; `isDeveloper()` = `hasRole('developer')`; `isAdmin()` = alias.
**`password_reset_tokens`**: `email` (PK), `token`, `created_at`. **`sessions`**: `id` (PK), `user_id` (index null), `ip_address(45)`, `user_agent`, `payload` (longText), `last_activity` (index).
**Tabel Spatie** (`2026_07_30_000000_create_permission_tables`): `permissions`, `roles`, `model_has_permissions`, `model_has_roles`, `role_has_permissions` (skema bawaan `spatie/laravel-permission ^6`, `config/permission.php`).
**Infrastruktur Laravel**: `cache` (key PK, value mediumText, expiration), `cache_locks`, `jobs`, `job_batches`, `failed_jobs`.

## 1.2 Gmail

**`gmail_accounts`**: `user_id` FK→users (cascade), `email`, `access_token` (text null, **encrypted cast**), `refresh_token` (text null, **encrypted**), `token_expires_at`, `scope`, `history_id`, `last_synced_at`, `status` (default `connected`), `last_error` (text null), ts; unique `(user_id, email)`.
**`gmail_settings`** (baris tunggal): `client_id`, `client_secret` (text null, **encrypted**), `redirect_uri`, `enabled` (bool default **false**), ts.

## 1.3 Percakapan, pesan, draf, analisis

**`conversations`** (hasil akhir): `gmail_account_id` FK→gmail_accounts (cascade, **nullable**), `gmail_thread_id` (nullable), `ghl_conversation_id` (string nullable **unique**), `ghl_location_id` (nullable), `contact_id`, `contact_name`, `contact_email`, `contact_phone`, `channel` (**string nullable**; asalnya enum email/whatsapp, dilebarkan untuk kanal GHL), `subject`, `status` (enum `pending_review|replied|closed`, default `pending_review`), `is_read` (bool false), `is_starred` (bool false), `metadata` (json null), `last_message_at`, `synced_at`, ts.
Indeks: `status`, `last_message_at`, `contact_email`, `contact_phone`, `synced_at`, `is_read`, `is_starred`; unik `(gmail_account_id, gmail_thread_id)` dan `ghl_conversation_id`.
Relasi: `gmailAccount`, `messages`, `latestMessage` (`latestOfMany sent_at`), `analysis` (hasOne), `case` (hasOne `ConversationCase`), `drafts`, `escalations` (`EscalationCase`), `aiLogs`, `workflowExecution` (hasOne; tabel tidak terisi — 06). `activeEscalation()` = kasus `active()` terbaru menurut `escalated_at`. `channelValue()` = nilai string kanal.
Route binding khusus (`resolveRouteBinding`): lihat 05.2.

**`messages`** (hanya untuk Gmail; pesan GHL **tidak disimpan**, `Message` GHL hanya objek memori): `conversation_id` FK (cascade), `gmail_message_id` (nullable), `ghl_message_id` (nullable **unique**), `message_id_header` (null), `sender_type` (enum `customer|agent|system`), `message_type` (enum `email|whatsapp`), `body` (longText), `attachments` (json), `label_ids` (json), `sent_at`, ts; indeks `conversation_id`, `sent_at`. **Terverifikasi dari dump `db_ai_email_assistant.sql`:** kolom `gmail_message_id` nullable **dan** tetap memiliki indeks unik `messages_gmail_message_id_unique` (selain `messages_ghl_message_id_unique`); `conversations.channel` dan `drafts.type` bertipe `varchar(255)` nullable; `conversations.status` dan `drafts.status` tetap `enum`. Dedup Gmail tetap dilakukan aplikasi dengan `exists()` (`MessageRepository`).
Properti memori saja (di `fillable` tetapi **bukan kolom**): `sender_name, sender_email, subject, to, cc, bcc, thread_id, email_message_id`. Enum `MessageType` bernilai `email`, `whatsapp` (lihat 1.9).

**`drafts`**: `conversation_id` FK (cascade), `type` (string nullable; asalnya enum), `provider` (default `openai`), `ai_log_id` FK→ai_logs (null), `content` (longText; di-cast array JSON: `{subject, body, tone, confidence, quoted?}`), `original_content` (longText null; baseline AI), `version` (uint 1), `status` (enum `active|regenerated|approved|sent|discarded`, default `active`), ts; indeks `conversation_id`, `type`, `status`.
Model: `wasEditedByAgent()`, `editSimilarityPercent()` (lihat 05.13).

**`analyses`** (1:1 percakapan, diselaraskan oleh `CaseStateService`): `conversation_id` FK (cascade, **unique**), `language`, `summary` (text), `customer_intent`, `intent_id` FK→intents (null), `sentiment` (enum `positive|neutral|negative`, default `neutral`), `customer_status` (enum `new_customer|existing_customer|unknown`), `priority` (enum `low|medium|high`, default `medium`), `last_customer_request`, `recommended_action`, `refund_requested` (bool), `escalation_required` (bool), `confidence_score` (decimal 5,2 null), `raw_json`, ts.

**`conversation_cases`** (memori kasus AI; 1:1 percakapan): `conversation_id` FK (cascade, **unique**), `intent`, `secondary_intents` (json), `customer_goal`, `problem`, `reason` (text), `product`, `sentiment`, `sentiment_trajectory` (json), `frustration_level`, `stage`, `completed_steps`, `pending_steps`, `previous_actions` (json log `{at, actor, action, result, …}`), `attempt_count` (uint 0), `next_action`, `recommended_actions` (json), `missing_info`, `important_facts` (json), `confidence` (decimal 4,3), `escalation_status` (default `none`), `escalation_team`, `escalation_key`, `refund_requested` (bool), `refund_reason` (text), `refund_products` (json), `first_refund_request_at` (date), `last_ai_log_id` FK→ai_logs (null), `last_draft_id` FK→drafts (null), `last_reasoning` (json), `last_message_at`, `last_message_key`, `relevant_kb_ids` (json), `relevant_template_ids` (json), `summary` (text), `memory_rebuilt_at`, `version` (uint 1), ts; indeks `stage`, `escalation_status`, `refund_requested`.
> Fakta: tidak ada kolom `topic`, `refund_product`, ataupun `product_name`; kode `ReplySubjectFormatter` / `LegacyCaseStateAdapter` membacanya sebagai atribut dinamis (`null`).
Model `ConversationCase` berisi `pushAction`, `sentimentTrend`, `sentimentScore`, `needsAttention`, `isEscalationRecommended`, `recommendedEscalation` (lihat 05).

## 1.4 Log AI

**`ai_logs`**: `source` (default `production`; `production|playground|inbox_tool`), `generation_mode` (`full|delta|no_action`), `memory_version`, `last_message_key`, `memory_rebuilt` (bool), `conversation_id` FK (null), `intent_id` FK (null), `workflow_id` FK (null), `reply_template_id` FK (null), `provider` (string null), `model` (string null; provider dan model yang dipakai, menggantikan `ai_model_id`, V8), `triggered_by` FK→users (null), `matched_rule_ids`, `matched_action_types`, `matched_knowledge_base_ids`, `applied_instruction_ids`, `validation_violations` (json), `prompt` (longText), `response` (longText), `prompt_tokens`, `completion_tokens`, `total_tokens`, `latency_ms` (uint), `cost` (decimal 10,4), `confidence_score` (decimal 5,2), `status` (default `success`), `error` (text), ts; indeks `created_at`, `source`.
Kolom `sop_id` dibuang oleh `2026_08_16_000000_move_intent_to_workflows_and_drop_sop`.

## 1.5 Konfigurasi AI

**Konfigurasi AI (provider, model, key)** tidak disimpan di DB: hanya `.env` → `config/ai.php` (04.1a; tabel `ai_models`/`ai_settings` tidak ada, V8). **`ai_center_settings`** (singleton): `confidence_review_threshold` (decimal 5,2 default 0.70), `default_fallback_tone` (default `professional`), `default_escalation_target` (default `human_agent`), `company_name`, `default_agent_name`, ts. **Fakta:** hanya `company_name` (dan `default_agent_name` pada `TemplateVariableResolver`) yang dibaca kode produksi; `confidence_review_threshold`, `default_fallback_tone`, `default_escalation_target` tidak dibaca di pipeline case-centric.

## 1.6 AI Center (konten)

| Tabel | Kolom (hasil akhir) |
|---|---|
| `categories` | `name` (unique) |
| `intents` | `name` (unique), `category_id` FK→categories (null), `priority` (default `medium`), `status` (default `draft`), `version` (1), `description` |
| `intent_keywords` | `intent_id` FK (cascade), `keyword`; unik `(intent_id, keyword)` |
| `intent_examples` | `intent_id` FK (cascade), `example_text` |
| `forbidden_actions` | `label` (unique), `description` |
| `reply_templates` | `name`, `category`, **`intent`**, **`stage`**, **`priority`** (int 0), `subject`, `body` (longText), `status` (default `draft`), `version` |
| `template_variables` | `key` (unique), `group`, `label`, `description` |
| `knowledge_bases` | `title`, `type` (string), `category`, `topic`, `intent`, `product`, `priority` (uint 0), `content` (longText), `keywords` (json), `status` (default `draft`), `version`, `sort_order`, `embedding` (json), `embedding_model`, `embedding_hash(64)`, `embedded_at`; indeks `category`, `product`, `intent` |
| `ai_instructions` | `name`, `description`, `instruction` (longText), `type` (default `general`), `priority` (int 0), `is_active` (bool true); indeks `type`, `is_active`, `priority` |
| `escalations` | lihat 07.1 |
| `workflows` | `name`, `description`, `intent_id` FK→intents (null), `status` (default `draft`), `version` (1), `published_at`, `canvas_zoom` (decimal 3,2 default 1.00), `canvas_pan_x`, `canvas_pan_y` |
| `workflow_nodes` | `workflow_id` FK (cascade), `type`, `label`, `config` (json), `order` (uint 0), `position_x`, `position_y`; indeks `workflow_id` |
| `workflow_edges` | `workflow_id` FK (cascade), `from_node_id` & `to_node_id` FK→workflow_nodes (cascade), `branch` (default `default`) |
| `workflow_executions` | `conversation_id` FK (cascade, unique), `workflow_id` FK (null), `intent_id` FK (null), `current_node_id` FK (null), `current_step_index`, `status` (default `waiting_for_agent`), `last_ai_log_id`, `last_ai_result` (json), `context_summary`, `started_at`, `completed_at` |
| `workflow_execution_steps` | `workflow_execution_id` FK (cascade), `node_id` FK (null), `node_type`, `label`, `status` (default `completed`), `step_order`, `started_at`, `completed_at`, `input_summary`, `output_summary`, `token_usage`, `error`, `completed_by_type`, `completed_by_id` FK→users (null), `completed_by_name`; indeks `(workflow_execution_id, step_order)` |

Tabel `sops` dan turunannya (`sop_triggers`, `sop_rules`, `sop_conditions`, `sop_actions`, `sop_knowledge_base`, `sop_forbidden_action`) dibuat lalu **dibuang** oleh `2026_08_16_000000_move_intent_to_workflows_and_drop_sop` (data `sops` dipindah ke `workflows.intent_id`). Pada `up()` hasil akhirnya **tidak ada** tabel `sop*`.

## 1.7 Eskalasi
`escalation_cases`, `escalation_case_events`, `escalation_settings`: lihat 07.5 dan 07.1.

## 1.8 Hubungan data → fitur (ringkas)

```
Gmail:  gmail_accounts ─< conversations(gmail_thread_id) ─< messages
GHL:    conversations(ghl_conversation_id)  [anchor; pesan/kontak/payment dibaca live]
Semua:  conversations ─1 analyses ; ─1 conversation_cases ; ─< drafts ; ─< ai_logs ; ─< escalation_cases ─< escalation_case_events
Konfigurasi: ai_instructions ; knowledge_bases ; reply_templates ; template_variables ; escalations(type) ; escalation_settings
```

## 1.9 Enum (nilai tepat)

| Enum | Nilai |
|---|---|
| `ConversationStatus` | `pending_review`, `replied`, `closed` |
| `DraftStatus` | `active`, `regenerated`, `approved`, `sent`, `discarded` |
| `SenderType` | `customer`, `agent`, `system` |
| `Sentiment` | `positive`, `neutral`, `negative` |
| `Priority` | `low`, `medium`, `high` |
| `CustomerStatus` | `new_customer`, `existing_customer`, `unknown` |
| `AiProvider`, `AiConnectionStatus` | lihat 04 |
| `CaseStage`, `CaseNextAction`, `CaseEscalationStatus`, `FrustrationLevel`, `RecommendedActionStatus`, `RecommendedActionType` | lihat 05.13 / 05.11 |
| `Escalation\{EscalationStatus,EscalationTeam,EscalationPriority,RefundStage,EscalationEventType}` | lihat 07.5 |
| `AiCenter\KnowledgeBaseType` | `faq, policy, refund_policy, company_policy, billing_policy, account_policy, sop, terms, product_documentation, technical, troubleshooting, internal_guide, product, business_rule, general, escalation, template, procedure, communication, pricing, documentation` |
| `AiCenter\AiInstructionType` | `general, reply, template_usage, tone, escalation, refund, safety` |
| `AiCenter\PublishStatus` | `draft`, `published` |
| `AiCenter\ResponseFormat` | `text`, `json` |
| `AiCenter\PriorityLevel` | `critical, high, medium, low` (bobot 4..1) |
| `AiCenter\Tone` | `friendly, professional, formal, empathetic, neutral, casual, persuasive, custom` |
| `AiCenter\WorkflowStatus` | `draft, active, inactive` |
| `AiCenter\WorkflowNodeType` | `start, input, intent_detection, knowledge, condition, action, template, ai_instruction, human_handoff, end` |
| `AiCenter\EdgeBranch` | `default, yes, no` |
| `AiCenter\ConditionField` | `intent, priority, sentiment, customer_status, refund_requested, escalation_required, channel, confidence_score, plan, country, is_vip, subscription_status, order_completed, invoice_exists, days_since_purchase` |
| `AiCenter\ConditionOperator` | `equals, not_equals, greater_than, less_than, greater_or_equal, less_or_equal, contains, exists, is_true, is_false` |
| `AiCenter\AiAction` | `generate_reply, reply_using_template, reply_using_knowledge_base, escalate, assign_human, add_internal_note, tag_conversation, close_conversation, ignore, mark_spam, no_reply` |
| `AiCenter\EscalationTarget` | `supervisor, billing_team, support_team, technical_team, human_agent, priority_queue` |
| `AiCenter\EscalationOutputFormat` | `structured_text, bullet_points, email_draft, internal_note, custom` |
| `AiCenter\MessageScope` | `entire_thread, customer_only, latest_n, relevant_only, selected_messages, since_date` |
| `AiCenter\AiCenterLogSource` / `AiCenterLogStatus` | `production, playground, inbox_tool` / `success, failed` |
| `AiCenter\WorkflowExecutionStatus` / `…StepStatus` | `running, waiting_for_agent, completed, failed` / `completed, current, pending, failed` |
| `AiCenter\ActorType` | `agent`, `ai` |
| `ChannelType`, `MessageType` | `email`, `whatsapp` (keduanya) |

Seluruh nilai di atas diambil langsung dari file enum.
