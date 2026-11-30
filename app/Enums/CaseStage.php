<?php

namespace App\Enums;

enum CaseStage: string
{
    case InformationGathering = 'information_gathering';
    case Processing = 'processing';
    case AwaitingCustomer = 'awaiting_customer';
    case Responded = 'responded';
    case Escalated = 'escalated';
    case Resolved = 'resolved';
}
