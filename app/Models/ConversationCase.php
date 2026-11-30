<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'conversation_id', 'intent', 'secondary_intents', 'customer_goal', 'problem', 'reason', 'product', 'sentiment', 'sentiment_trajectory', 'frustration_level', 'stage', 'completed_steps', 'pending_steps', 'previous_actions', 'attempt_count', 'next_action', 'recommended_actions', 'missing_info', 'important_facts', 'confidence', 'escalation_status', 'escalation_team', 'escalation_key', 'refund_requested', 'refund_reason', 'refund_products', 'first_refund_request_at', 'last_ai_log_id', 'last_draft_id', 'last_reasoning', 'last_message_at', 'last_message_key', 'relevant_kb_ids', 'relevant_template_ids', 'summary', 'memory_rebuilt_at', 'version',
])]
class ConversationCase extends Model
{
    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'secondary_intents' => 'array',
            'sentiment_trajectory' => 'array',
            'completed_steps' => 'array',
            'pending_steps' => 'array',
            'previous_actions' => 'array',
            'recommended_actions' => 'array',
            'missing_info' => 'array',
            'important_facts' => 'array',
            'confidence' => 'decimal:3',
            'refund_requested' => 'boolean',
            'refund_products' => 'array',
            'first_refund_request_at' => 'date',
            'last_reasoning' => 'array',
            'last_message_at' => 'datetime',
            'relevant_kb_ids' => 'array',
            'relevant_template_ids' => 'array',
            'memory_rebuilt_at' => 'datetime',
        ];
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    public function lastAiLog(): BelongsTo
    {
        return $this->belongsTo(AiLog::class);
    }

    public function lastDraft(): BelongsTo
    {
        return $this->belongsTo(Draft::class);
    }
}
