<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'escalation_case_id', 'user_id', 'type', 'body', 'meta',
])]
class EscalationCaseEvent extends Model
{
    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'meta' => 'array',
        ];
    }

    public function escalationCase(): BelongsTo
    {
        return $this->belongsTo(EscalationCase::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
