<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'confidence_review_threshold', 'default_fallback_tone', 'default_escalation_target', 'company_name', 'default_agent_name',
])]
class AiCenterSetting extends Model
{
    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'confidence_review_threshold' => 'decimal:2',
        ];
    }
}
