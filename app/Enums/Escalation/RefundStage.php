<?php

namespace App\Enums\Escalation;

enum RefundStage: string
{
    case Requested = 'requested';
    case Eligible = 'eligible';
    case UnderReview = 'under_review';
    case Approved = 'approved';
    case Initiated = 'initiated';
    case Completed = 'completed';
}
