<?php

namespace App\Models;

use App\Enums\AiProvider;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'provider', 'base_url', 'model', 'temperature', 'max_tokens', 'timeout', 'enabled',
])]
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
            'temperature' => 'float',
            'max_tokens' => 'integer',
            'timeout' => 'integer',
            'enabled' => 'boolean',
        ];
    }
}
