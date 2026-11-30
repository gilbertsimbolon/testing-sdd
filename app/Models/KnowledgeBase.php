<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'title', 'type', 'category', 'topic', 'intent', 'product', 'priority', 'content', 'keywords', 'status', 'version', 'sort_order', 'embedding', 'embedding_model', 'embedding_hash', 'embedded_at',
])]
class KnowledgeBase extends Model
{
    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'priority' => 'integer',
            'keywords' => 'array',
            'version' => 'integer',
            'sort_order' => 'integer',
            'embedding' => 'array',
            'embedded_at' => 'datetime',
        ];
    }
}
