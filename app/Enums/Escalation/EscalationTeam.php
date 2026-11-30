<?php

namespace App\Enums\Escalation;

enum EscalationTeam: string
{
    case Billing = 'billing';
    case Technical = 'technical';
    case Account = 'account';
    case Support = 'support';
    case Management = 'management';
    case Other = 'other';
}
