<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'name', 'category', 'intent', 'stage', 'priority', 'subject', 'body', 'status', 'version',
])]
class ReplyTemplate extends Model
{
    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'priority' => 'integer',
            'version' => 'integer',
        ];
    }
}
