<?php

namespace App\Enums\AiCenter;

enum PriorityLevel: string
{
    case Critical = 'critical';
    case High = 'high';
    case Medium = 'medium';
    case Low = 'low';
}
