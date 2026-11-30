<?php

namespace App\Enums\AiCenter;

enum WorkflowExecutionStatus: string
{
    case Running = 'running';
    case WaitingForAgent = 'waiting_for_agent';
    case Completed = 'completed';
    case Failed = 'failed';
}
