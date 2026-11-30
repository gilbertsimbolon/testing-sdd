<?php

namespace App\Models;

use App\Enums\AiCenter\PublishStatus;
use App\Enums\AiCenter\ResponseFormat;
use App\Enums\AiProvider;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'name', 'provider', 'api_key', 'base_url', 'model', 'temperature', 'top_p', 'max_tokens', 'reasoning_effort', 'presence_penalty', 'frequency_penalty', 'response_format', 'timeout', 'is_default', 'enabled', 'status', 'version',
])]
#[Hidden(['api_key'])]
class AiModel extends Model
{
    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'provider' => AiProvider::class,
            'api_key' => 'encrypted',
            'temperature' => 'float',
            'top_p' => 'float',
            'max_tokens' => 'integer',
            'presence_penalty' => 'float',
            'frequency_penalty' => 'float',
            'response_format' => ResponseFormat::class,
            'timeout' => 'integer',
            'is_default' => 'boolean',
            'enabled' => 'boolean',
            'status' => PublishStatus::class,
        ];
    }

    public function aiLogs(): HasMany
    {
        return $this->hasMany(AiLog::class);
    }
}
