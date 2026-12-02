<?php

namespace App\Enums\Escalation;

enum EscalationPriority: string
{
    case Low = 'low';
    case Normal = 'normal';
    case High = 'high';
    case Urgent = 'urgent';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Low => 'bg-label-secondary',
            self::Normal => 'bg-label-info',
            self::High => 'bg-label-warning',
            self::Urgent => 'bg-label-danger',
        };
    }
}
