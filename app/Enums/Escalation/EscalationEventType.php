<?php

namespace App\Enums\Escalation;

enum EscalationEventType: string
{
    case Created = 'created';
    case StatusChanged = 'status_changed';
    case TeamChanged = 'team_changed';
    case PriorityChanged = 'priority_changed';
    case AssigneeChanged = 'assignee_changed';
    case NoteAdded = 'note_added';
    case UpdateAdded = 'update_added';
    case CustomerUpdate = 'customer_update';
    case Resolved = 'resolved';
    case Closed = 'closed';
    case Reopened = 'reopened';
}
