<?php

namespace App\Enums\AiCenter;

enum EscalationTarget: string
{
    case Supervisor = 'supervisor';
    case BillingTeam = 'billing_team';
    case SupportTeam = 'support_team';
    case TechnicalTeam = 'technical_team';
    case HumanAgent = 'human_agent';
    case PriorityQueue = 'priority_queue';
}
