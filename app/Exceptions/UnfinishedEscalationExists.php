<?php

namespace App\Exceptions;

use App\Models\EscalationCase;
use RuntimeException;

class UnfinishedEscalationExists extends RuntimeException
{
    public function __construct(public readonly EscalationCase $existing)
    {
        parent::__construct("Masih ada kasus eskalasi yang belum selesai untuk percakapan dan tim ini (#{$existing->id}).");
    }
}
