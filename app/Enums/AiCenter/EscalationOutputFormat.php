<?php

namespace App\Enums\AiCenter;

enum EscalationOutputFormat: string
{
    case StructuredText = 'structured_text';
    case BulletPoints = 'bullet_points';
    case EmailDraft = 'email_draft';
    case InternalNote = 'internal_note';
    case Custom = 'custom';
}
