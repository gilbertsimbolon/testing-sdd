<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'name',
])]
class Category extends Model
{
    public function intents(): HasMany
    {
        return $this->hasMany(Intent::class);
    }
}
