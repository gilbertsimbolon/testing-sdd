<?php

namespace App\Models;

use App\Enums\AiProvider;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'provider', 'api_key', 'base_url', 'model', 'temperature', 'max_tokens', 'timeout', 'enabled',
])]
#[Hidden(['api_key'])]
class AiSetting extends Model
{
    /**
     * Legacy fallback row, read when no default ai_models row exists.
     */
    public static function current(): ?self
    {
        return static::query()->first();
    }

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'provider' => AiProvider::class,
            'api_key' => 'encrypted',
            'temperature' => 'float',
            'max_tokens' => 'integer',
            'timeout' => 'integer',
            'enabled' => 'boolean',
        ];
    }
}
