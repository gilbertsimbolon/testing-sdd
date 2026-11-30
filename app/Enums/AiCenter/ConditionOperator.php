<?php

namespace App\Enums\AiCenter;

enum ConditionOperator: string
{
    case Equals = 'equals';
    case NotEquals = 'not_equals';
    case GreaterThan = 'greater_than';
    case LessThan = 'less_than';
    case GreaterOrEqual = 'greater_or_equal';
    case LessOrEqual = 'less_or_equal';
    case Contains = 'contains';
    case Exists = 'exists';
    case IsTrue = 'is_true';
    case IsFalse = 'is_false';
}
