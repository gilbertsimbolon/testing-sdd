<?php

use App\Enums\AiCenter\ActorType;
use App\Enums\AiCenter\AiAction;
use App\Enums\AiCenter\AiCenterLogSource;
use App\Enums\AiCenter\AiCenterLogStatus;
use App\Enums\AiCenter\AiInstructionType;
use App\Enums\AiCenter\ConditionField;
use App\Enums\AiCenter\ConditionOperator;
use App\Enums\AiCenter\EdgeBranch;
use App\Enums\AiCenter\EscalationOutputFormat;
use App\Enums\AiCenter\EscalationTarget;
use App\Enums\AiCenter\KnowledgeBaseType;
use App\Enums\AiCenter\MessageScope;
use App\Enums\AiCenter\PriorityLevel;
use App\Enums\AiCenter\PublishStatus;
use App\Enums\AiCenter\ResponseFormat;
use App\Enums\AiCenter\Tone;
use App\Enums\AiCenter\WorkflowExecutionStatus;
use App\Enums\AiCenter\WorkflowExecutionStepStatus;
use App\Enums\AiCenter\WorkflowNodeType;
use App\Enums\AiCenter\WorkflowStatus;
use App\Enums\AiConnectionStatus;
use App\Enums\AiProvider;
use App\Enums\CaseEscalationStatus;
use App\Enums\CaseNextAction;
use App\Enums\CaseStage;
use App\Enums\ChannelType;
use App\Enums\ConversationStatus;
use App\Enums\CustomerStatus;
use App\Enums\DraftStatus;
use App\Enums\Escalation\EscalationEventType;
use App\Enums\Escalation\EscalationPriority;
use App\Enums\Escalation\EscalationStatus;
use App\Enums\Escalation\EscalationTeam;
use App\Enums\Escalation\RefundStage;
use App\Enums\FrustrationLevel;
use App\Enums\MessageType;
use App\Enums\Priority;
use App\Enums\RecommendedActionStatus;
use App\Enums\SenderType;
use App\Enums\Sentiment;

test('enum values match the specification exactly', function (string $enum, array $values) {
    expect(array_map(fn ($case) => $case->value, $enum::cases()))->toBe($values);
})->with([
    [ConversationStatus::class, ['pending_review', 'replied', 'closed']],
    [DraftStatus::class, ['active', 'regenerated', 'approved', 'sent', 'discarded']],
    [SenderType::class, ['customer', 'agent', 'system']],
    [Sentiment::class, ['positive', 'neutral', 'negative']],
    [Priority::class, ['low', 'medium', 'high']],
    [CustomerStatus::class, ['new_customer', 'existing_customer', 'unknown']],
    [ChannelType::class, ['email', 'whatsapp']],
    [MessageType::class, ['email', 'whatsapp']],
    [AiProvider::class, ['openai', 'openrouter', 'anthropic', 'gemini', 'ollama']],
    [AiConnectionStatus::class, ['connected', 'authentication_failed', 'invalid_api_key', 'invalid_base_url', 'timeout', 'provider_unreachable', 'error']],
    [CaseStage::class, ['information_gathering', 'processing', 'awaiting_customer', 'responded', 'escalated', 'resolved']],
    [CaseNextAction::class, ['reply', 'ask', 'escalate', 'use_tool', 'no_action']],
    [CaseEscalationStatus::class, ['none', 'recommended', 'escalated']],
    [FrustrationLevel::class, ['low', 'medium', 'high']],
    [RecommendedActionStatus::class, ['recommended', 'pending', 'executing', 'executed', 'failed', 'skipped_already_done', 'cancelled']],
    [EscalationStatus::class, ['open', 'in_progress', 'waiting_for_team', 'waiting_for_customer', 'resolved', 'closed']],
    [EscalationTeam::class, ['billing', 'technical', 'account', 'support', 'management', 'other']],
    [EscalationPriority::class, ['low', 'normal', 'high', 'urgent']],
    [RefundStage::class, ['requested', 'eligible', 'under_review', 'approved', 'initiated', 'completed']],
    [EscalationEventType::class, ['created', 'status_changed', 'team_changed', 'priority_changed', 'assignee_changed', 'note_added', 'update_added', 'customer_update', 'resolved', 'closed', 'reopened']],
    [KnowledgeBaseType::class, ['faq', 'policy', 'refund_policy', 'company_policy', 'billing_policy', 'account_policy', 'sop', 'terms', 'product_documentation', 'technical', 'troubleshooting', 'internal_guide', 'product', 'business_rule', 'general', 'escalation', 'template', 'procedure', 'communication', 'pricing', 'documentation']],
    [AiInstructionType::class, ['general', 'reply', 'template_usage', 'tone', 'escalation', 'refund', 'safety']],
    [PublishStatus::class, ['draft', 'published']],
    [ResponseFormat::class, ['text', 'json']],
    [PriorityLevel::class, ['critical', 'high', 'medium', 'low']],
    [Tone::class, ['friendly', 'professional', 'formal', 'empathetic', 'neutral', 'casual', 'persuasive', 'custom']],
    [WorkflowStatus::class, ['draft', 'active', 'inactive']],
    [WorkflowNodeType::class, ['start', 'input', 'intent_detection', 'knowledge', 'condition', 'action', 'template', 'ai_instruction', 'human_handoff', 'end']],
    [EdgeBranch::class, ['default', 'yes', 'no']],
    [ConditionField::class, ['intent', 'priority', 'sentiment', 'customer_status', 'refund_requested', 'escalation_required', 'channel', 'confidence_score', 'plan', 'country', 'is_vip', 'subscription_status', 'order_completed', 'invoice_exists', 'days_since_purchase']],
    [ConditionOperator::class, ['equals', 'not_equals', 'greater_than', 'less_than', 'greater_or_equal', 'less_or_equal', 'contains', 'exists', 'is_true', 'is_false']],
    [AiAction::class, ['generate_reply', 'reply_using_template', 'reply_using_knowledge_base', 'escalate', 'assign_human', 'add_internal_note', 'tag_conversation', 'close_conversation', 'ignore', 'mark_spam', 'no_reply']],
    [EscalationTarget::class, ['supervisor', 'billing_team', 'support_team', 'technical_team', 'human_agent', 'priority_queue']],
    [EscalationOutputFormat::class, ['structured_text', 'bullet_points', 'email_draft', 'internal_note', 'custom']],
    [MessageScope::class, ['entire_thread', 'customer_only', 'latest_n', 'relevant_only', 'selected_messages', 'since_date']],
    [AiCenterLogSource::class, ['production', 'playground', 'inbox_tool']],
    [AiCenterLogStatus::class, ['success', 'failed']],
    [WorkflowExecutionStatus::class, ['running', 'waiting_for_agent', 'completed', 'failed']],
    [WorkflowExecutionStepStatus::class, ['completed', 'current', 'pending', 'failed']],
    [ActorType::class, ['agent', 'ai']],
]);
