<?php

namespace App\Enums;

enum RecommendedActionStatus: string
{
    case Recommended = 'recommended';
    case Pending = 'pending';
    case Executing = 'executing';
    case Executed = 'executed';
    case Failed = 'failed';
    case SkippedAlreadyDone = 'skipped_already_done';
    case Cancelled = 'cancelled';
}
