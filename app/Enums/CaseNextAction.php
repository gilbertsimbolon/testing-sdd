<?php

namespace App\Enums;

enum CaseNextAction: string
{
    case Reply = 'reply';
    case Ask = 'ask';
    case Escalate = 'escalate';
    case UseTool = 'use_tool';
    case NoAction = 'no_action';
}
