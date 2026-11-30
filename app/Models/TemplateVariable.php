<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'key', 'group', 'label', 'description',
])]
class TemplateVariable extends Model
{
    //
}
