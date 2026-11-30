<?php

namespace App\Enums\AiCenter;

enum WorkflowStatus: string
{
    case Draft = 'draft';
    case Active = 'active';
    case Inactive = 'inactive';
}
