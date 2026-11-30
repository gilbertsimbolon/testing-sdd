<?php

namespace App\Enums\Escalation;

enum EscalationStatus: string
{
    case Open = 'open';
    case InProgress = 'in_progress';
    case WaitingForTeam = 'waiting_for_team';
    case WaitingForCustomer = 'waiting_for_customer';
    case Resolved = 'resolved';
    case Closed = 'closed';
}
