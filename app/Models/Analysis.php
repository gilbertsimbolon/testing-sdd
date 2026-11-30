<?php

namespace App\Models;

use App\Enums\CustomerStatus;
use App\Enums\Priority;
use App\Enums\Sentiment;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'conversation_id', 'language', 'summary', 'customer_intent', 'intent_id', 'sentiment', 'customer_status', 'priority', 'last_customer_request', 'recommended_action', 'refund_requested', 'escalation_required', 'confidence_score', 'raw_json',
])]
class Analysis extends Model
{
    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'sentiment' => Sentiment::class,
            'customer_status' => CustomerStatus::class,
            'priority' => Priority::class,
            'refund_requested' => 'boolean',
            'escalation_required' => 'boolean',
            'confidence_score' => 'decimal:2',
            'raw_json' => 'array',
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
}
