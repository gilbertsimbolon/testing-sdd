<?php

use Illuminate\Support\Facades\Schema;

/**
 * @param  array<int, string>  $columns
 * @return array<int, string>
 */
function withTimestamps(array $columns): array
{
    return [...['id'], ...$columns, ...['created_at', 'updated_at']];
}

/**
 * @return array<string, array<int, string>>
 */
function expectedSchema(): array
{
    return [
        'users' => withTimestamps(['name', 'email', 'email_verified_at', 'password', 'is_admin', 'remember_token']),
        'password_reset_tokens' => ['email', 'token', 'created_at'],
        'sessions' => ['id', 'user_id', 'ip_address', 'user_agent', 'payload', 'last_activity'],
        'permissions' => withTimestamps(['name', 'guard_name']),
        'roles' => withTimestamps(['name', 'guard_name']),
        'model_has_permissions' => ['permission_id', 'model_type', 'model_id'],
        'model_has_roles' => ['role_id', 'model_type', 'model_id'],
        'role_has_permissions' => ['permission_id', 'role_id'],
        'cache' => ['key', 'value', 'expiration'],
        'cache_locks' => ['key', 'owner', 'expiration'],
        'gmail_accounts' => withTimestamps(['user_id', 'email', 'access_token', 'refresh_token', 'token_expires_at', 'scope', 'history_id', 'last_synced_at', 'status', 'last_error']),
        'gmail_settings' => withTimestamps(['client_id', 'client_secret', 'redirect_uri', 'enabled']),
        'conversations' => withTimestamps(['gmail_account_id', 'gmail_thread_id', 'ghl_conversation_id', 'ghl_location_id', 'contact_id', 'contact_name', 'contact_email', 'contact_phone', 'channel', 'subject', 'status', 'is_read', 'is_starred', 'metadata', 'last_message_at', 'synced_at']),
        'messages' => withTimestamps(['conversation_id', 'gmail_message_id', 'ghl_message_id', 'message_id_header', 'sender_type', 'message_type', 'body', 'attachments', 'label_ids', 'sent_at']),
        'drafts' => withTimestamps(['conversation_id', 'type', 'provider', 'ai_log_id', 'content', 'original_content', 'version', 'status']),
        'analyses' => withTimestamps(['conversation_id', 'language', 'summary', 'customer_intent', 'intent_id', 'sentiment', 'customer_status', 'priority', 'last_customer_request', 'recommended_action', 'refund_requested', 'escalation_required', 'confidence_score', 'raw_json']),
        'conversation_cases' => withTimestamps(['conversation_id', 'intent', 'secondary_intents', 'customer_goal', 'problem', 'reason', 'product', 'sentiment', 'sentiment_trajectory', 'frustration_level', 'stage', 'completed_steps', 'pending_steps', 'previous_actions', 'attempt_count', 'next_action', 'recommended_actions', 'missing_info', 'important_facts', 'confidence', 'escalation_status', 'escalation_team', 'escalation_key', 'refund_requested', 'refund_reason', 'refund_products', 'first_refund_request_at', 'last_ai_log_id', 'last_draft_id', 'last_reasoning', 'last_message_at', 'last_message_key', 'relevant_kb_ids', 'relevant_template_ids', 'summary', 'memory_rebuilt_at', 'version']),
        'ai_logs' => withTimestamps(['source', 'generation_mode', 'memory_version', 'last_message_key', 'memory_rebuilt', 'conversation_id', 'intent_id', 'workflow_id', 'reply_template_id', 'ai_model_id', 'triggered_by', 'matched_rule_ids', 'matched_action_types', 'matched_knowledge_base_ids', 'applied_instruction_ids', 'validation_violations', 'prompt', 'response', 'prompt_tokens', 'completion_tokens', 'total_tokens', 'latency_ms', 'cost', 'confidence_score', 'status', 'error']),
        'ai_models' => withTimestamps(['name', 'provider', 'api_key', 'base_url', 'model', 'temperature', 'top_p', 'max_tokens', 'reasoning_effort', 'presence_penalty', 'frequency_penalty', 'response_format', 'timeout', 'is_default', 'enabled', 'status', 'version']),
        'ai_settings' => withTimestamps(['provider', 'api_key', 'base_url', 'model', 'temperature', 'max_tokens', 'timeout', 'enabled']),
        'ai_center_settings' => withTimestamps(['confidence_review_threshold', 'default_fallback_tone', 'default_escalation_target', 'company_name', 'default_agent_name']),
        'categories' => withTimestamps(['name']),
        'intents' => withTimestamps(['name', 'category_id', 'priority', 'status', 'version', 'description']),
        'intent_keywords' => withTimestamps(['intent_id', 'keyword']),
        'intent_examples' => withTimestamps(['intent_id', 'example_text']),
        'forbidden_actions' => withTimestamps(['label', 'description']),
        'reply_templates' => withTimestamps(['name', 'category', 'intent', 'stage', 'priority', 'subject', 'body', 'status', 'version']),
        'template_variables' => withTimestamps(['key', 'group', 'label', 'description']),
        'knowledge_bases' => withTimestamps(['title', 'type', 'category', 'topic', 'intent', 'product', 'priority', 'content', 'keywords', 'status', 'version', 'sort_order', 'embedding', 'embedding_model', 'embedding_hash', 'embedded_at']),
        'ai_instructions' => withTimestamps(['name', 'description', 'instruction', 'type', 'priority', 'is_active']),
        'escalations' => withTimestamps(['name', 'key', 'description', 'icon', 'enabled', 'sort_order', 'configuration']),
        'workflows' => withTimestamps(['name', 'description', 'intent_id', 'status', 'version', 'published_at', 'canvas_zoom', 'canvas_pan_x', 'canvas_pan_y']),
        'workflow_nodes' => withTimestamps(['workflow_id', 'type', 'label', 'config', 'order', 'position_x', 'position_y']),
        'workflow_edges' => withTimestamps(['workflow_id', 'from_node_id', 'to_node_id', 'branch']),
        'workflow_executions' => withTimestamps(['conversation_id', 'workflow_id', 'intent_id', 'current_node_id', 'current_step_index', 'status', 'last_ai_log_id', 'last_ai_result', 'context_summary', 'started_at', 'completed_at']),
        'workflow_execution_steps' => withTimestamps(['workflow_execution_id', 'node_id', 'node_type', 'label', 'status', 'step_order', 'started_at', 'completed_at', 'input_summary', 'output_summary', 'token_usage', 'error', 'completed_by_type', 'completed_by_id', 'completed_by_name']),
        'escalation_cases' => withTimestamps(['conversation_id', 'escalation_id', 'message_key', 'customer_name', 'customer_email', 'product', 'receipt_number', 'purchase_date', 'first_refund_date', 'team', 'reason', 'reason_id', 'category', 'priority', 'status', 'summary', 'summary_id', 'problem_details', 'problem_details_id', 'internal_notes', 'whatsapp_text', 'sheet_text', 'resolution', 'refund_stage', 'assigned_to', 'created_by', 'escalated_at', 'last_notified_at', 'resolved_at', 'closed_at']),
        'escalation_case_events' => withTimestamps(['escalation_case_id', 'user_id', 'type', 'body', 'meta']),
        'escalation_settings' => withTimestamps(['resolved_email_subject', 'resolved_email_body', 'reminder_email_subject', 'reminder_email_body', 'whatsapp_template', 'sheet_template', 'in_progress_email_subject', 'in_progress_email_body', 'approved_email_subject', 'approved_email_body', 'rejected_email_subject', 'rejected_email_body']),
    ];
}

test('every table in the schema has exactly the specified columns', function (string $table, array $columns) {
    expect(Schema::hasTable($table))->toBeTrue();
    expect(Schema::getColumnListing($table))->toEqualCanonicalizing($columns);
})->with(fn () => collect(expectedSchema())->map(fn (array $columns, string $table) => [$table, $columns])->all());

test('infrastructure tables exist', function (string $table) {
    expect(Schema::hasTable($table))->toBeTrue();
})->with(['job_batches', 'jobs', 'failed_jobs']);

test('dropped sop tables do not exist', function (string $table) {
    expect(Schema::hasTable($table))->toBeFalse();
})->with(['sops', 'sop_triggers', 'sop_rules', 'sop_conditions', 'sop_actions', 'sop_knowledge_base', 'sop_forbidden_action']);

test('required unique indexes exist', function (string $table, array $columns) {
    $unique = collect(Schema::getIndexes($table))
        ->filter(fn (array $index) => $index['unique'])
        ->map(fn (array $index) => $index['columns'])
        ->all();

    expect($unique)->toContain($columns);
})->with([
    'conversations.ghl_conversation_id' => ['conversations', ['ghl_conversation_id']],
    'conversations gmail thread' => ['conversations', ['gmail_account_id', 'gmail_thread_id']],
    'messages.gmail_message_id' => ['messages', ['gmail_message_id']],
    'messages.ghl_message_id' => ['messages', ['ghl_message_id']],
    'analyses.conversation_id' => ['analyses', ['conversation_id']],
    'conversation_cases.conversation_id' => ['conversation_cases', ['conversation_id']],
    'workflow_executions.conversation_id' => ['workflow_executions', ['conversation_id']],
    'gmail_accounts user email' => ['gmail_accounts', ['user_id', 'email']],
    'users.email' => ['users', ['email']],
    'categories.name' => ['categories', ['name']],
    'intents.name' => ['intents', ['name']],
    'intent_keywords pair' => ['intent_keywords', ['intent_id', 'keyword']],
    'forbidden_actions.label' => ['forbidden_actions', ['label']],
    'template_variables.key' => ['template_variables', ['key']],
    'escalations.key' => ['escalations', ['key']],
]);

test('nullable gmail and ghl identifiers allow messages and conversations from either source', function () {
    $columns = collect(Schema::getColumns('messages'))->keyBy('name');

    expect($columns['gmail_message_id']['nullable'])->toBeTrue()
        ->and($columns['ghl_message_id']['nullable'])->toBeTrue();

    $conversationColumns = collect(Schema::getColumns('conversations'))->keyBy('name');

    expect($conversationColumns['gmail_account_id']['nullable'])->toBeTrue()
        ->and($conversationColumns['gmail_thread_id']['nullable'])->toBeTrue()
        ->and($conversationColumns['channel']['nullable'])->toBeTrue();
});
