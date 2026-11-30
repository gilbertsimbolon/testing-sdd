<?php

namespace App\Enums\AiCenter;

enum WorkflowNodeType: string
{
    case Start = 'start';
    case Input = 'input';
    case IntentDetection = 'intent_detection';
    case Knowledge = 'knowledge';
    case Condition = 'condition';
    case Action = 'action';
    case Template = 'template';
    case AiInstruction = 'ai_instruction';
    case HumanHandoff = 'human_handoff';
    case End = 'end';
}
