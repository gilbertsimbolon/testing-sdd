<?php

namespace App\Models;

use App\Enums\DraftStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'conversation_id', 'type', 'provider', 'ai_log_id', 'content', 'original_content', 'version', 'status',
])]
class Draft extends Model
{
    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'content' => 'array',
            'original_content' => 'array',
            'status' => DraftStatus::class,
        ];
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    public function aiLog(): BelongsTo
    {
        return $this->belongsTo(AiLog::class);
    }
}
