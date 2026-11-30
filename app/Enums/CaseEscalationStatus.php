<?php

namespace App\Enums;

enum CaseEscalationStatus: string
{
    case None = 'none';
    case Recommended = 'recommended';
    case Escalated = 'escalated';
}
