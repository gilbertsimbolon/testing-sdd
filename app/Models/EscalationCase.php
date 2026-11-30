<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'conversation_id', 'escalation_id', 'message_key', 'customer_name', 'customer_email', 'product', 'receipt_number', 'purchase_date', 'first_refund_date', 'team', 'reason', 'reason_id', 'category', 'priority', 'status', 'summary', 'summary_id', 'problem_details', 'problem_details_id', 'internal_notes', 'whatsapp_text', 'sheet_text', 'resolution', 'refund_stage', 'assigned_to', 'created_by', 'escalated_at', 'last_notified_at', 'resolved_at', 'closed_at',
])]
class EscalationCase extends Model
{
    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'escalated_at' => 'datetime',
            'last_notified_at' => 'datetime',
            'resolved_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    public function escalation(): BelongsTo
    {
        return $this->belongsTo(Escalation::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function events(): HasMany
    {
        return $this->hasMany(EscalationCaseEvent::class);
    }
}
