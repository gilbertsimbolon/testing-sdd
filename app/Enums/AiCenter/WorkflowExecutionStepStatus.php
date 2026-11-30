<?php

namespace App\Enums\AiCenter;

enum WorkflowExecutionStepStatus: string
{
    case Completed = 'completed';
    case Current = 'current';
    case Pending = 'pending';
    case Failed = 'failed';
}
