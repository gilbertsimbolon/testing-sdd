<?php

namespace App\Models;

use App\Enums\ConversationStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'gmail_account_id', 'gmail_thread_id', 'ghl_conversation_id', 'ghl_location_id',
    'contact_id', 'contact_name', 'contact_email', 'contact_phone', 'channel',
    'subject', 'status', 'is_read', 'is_starred', 'metadata', 'last_message_at', 'synced_at',
])]
class Conversation extends Model
{
    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'status' => ConversationStatus::class,
            'is_read' => 'boolean',
            'is_starred' => 'boolean',
            'metadata' => 'array',
            'last_message_at' => 'datetime',
            'synced_at' => 'datetime',
        ];
    }

    /**
     * Numeric values resolve by local id first, then by ghl_conversation_id;
     * non-numeric values resolve by ghl_conversation_id only.
     *
     * @param  mixed  $value
     * @param  string|null  $field
     */
    public function resolveRouteBinding($value, $field = null): ?Model
    {
        if ($field !== null) {
            return $this->where($field, $value)->first();
        }

        $value = (string) $value;

        if (ctype_digit($value)) {
            $byId = $this->newQuery()->whereKey((int) $value)->first();

            if ($byId !== null) {
                return $byId;
            }
        }

        return $this->newQuery()->where('ghl_conversation_id', $value)->first();
    }

    public function channelValue(): ?string
    {
        return $this->channel;
    }

    public function gmailAccount(): BelongsTo
    {
        return $this->belongsTo(GmailAccount::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    public function latestMessage(): HasOne
    {
        return $this->hasOne(Message::class)->latestOfMany('sent_at');
    }

    public function analysis(): HasOne
    {
        return $this->hasOne(Analysis::class);
    }

    public function case(): HasOne
    {
        return $this->hasOne(ConversationCase::class);
    }

    public function drafts(): HasMany
    {
        return $this->hasMany(Draft::class);
    }

    public function escalations(): HasMany
    {
        return $this->hasMany(EscalationCase::class);
    }

    public function aiLogs(): HasMany
    {
        return $this->hasMany(AiLog::class);
    }

    public function workflowExecution(): HasOne
    {
        return $this->hasOne(WorkflowExecution::class);
    }
}
