<?php

namespace App\Enums\Escalation;

enum EscalationPriority: string
{
    case Low = 'low';
    case Normal = 'normal';
    case High = 'high';
    case Urgent = 'urgent';
}
