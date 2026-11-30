<?php

namespace App\Models;

use App\Enums\MessageType;
use App\Enums\SenderType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'conversation_id', 'gmail_message_id', 'ghl_message_id', 'message_id_header', 'sender_type', 'message_type', 'body', 'attachments', 'label_ids', 'sent_at',
])]
class Message extends Model
{
    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'sender_type' => SenderType::class,
            'message_type' => MessageType::class,
            'attachments' => 'array',
            'label_ids' => 'array',
            'sent_at' => 'datetime',
        ];
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }
}
