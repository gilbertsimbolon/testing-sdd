<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'source', 'generation_mode', 'memory_version', 'last_message_key', 'memory_rebuilt', 'conversation_id', 'intent_id', 'workflow_id', 'reply_template_id', 'ai_model_id', 'triggered_by', 'matched_rule_ids', 'matched_action_types', 'matched_knowledge_base_ids', 'applied_instruction_ids', 'validation_violations', 'prompt', 'response', 'prompt_tokens', 'completion_tokens', 'total_tokens', 'latency_ms', 'cost', 'confidence_score', 'status', 'error',
])]
class AiLog extends Model
{
    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'memory_rebuilt' => 'boolean',
            'matched_rule_ids' => 'array',
            'matched_action_types' => 'array',
            'matched_knowledge_base_ids' => 'array',
            'applied_instruction_ids' => 'array',
            'validation_violations' => 'array',
            'cost' => 'decimal:4',
            'confidence_score' => 'decimal:2',
        ];
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    public function intent(): BelongsTo
    {
        return $this->belongsTo(Intent::class);
    }

    public function workflow(): BelongsTo
    {
        return $this->belongsTo(Workflow::class);
    }

    public function replyTemplate(): BelongsTo
    {
        return $this->belongsTo(ReplyTemplate::class);
    }

    public function aiModel(): BelongsTo
    {
        return $this->belongsTo(AiModel::class);
    }

    public function triggeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'triggered_by');
    }
}
