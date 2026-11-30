<?php

namespace App\Enums\AiCenter;

enum AiInstructionType: string
{
    case General = 'general';
    case Reply = 'reply';
    case TemplateUsage = 'template_usage';
    case Tone = 'tone';
    case Escalation = 'escalation';
    case Refund = 'refund';
    case Safety = 'safety';
}
