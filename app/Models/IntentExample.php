<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'intent_id', 'example_text',
])]
class IntentExample extends Model
{
    public function intent(): BelongsTo
    {
        return $this->belongsTo(Intent::class);
    }
}
