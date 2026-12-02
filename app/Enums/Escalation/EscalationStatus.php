<?php

namespace App\Enums\Escalation;

enum EscalationStatus: string
{
    case Open = 'open';
    case InProgress = 'in_progress';
    case WaitingForTeam = 'waiting_for_team';
    case WaitingForCustomer = 'waiting_for_customer';
    case Resolved = 'resolved';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Open',
            self::InProgress => 'In Progress',
            self::WaitingForTeam => 'Waiting for Team',
            self::WaitingForCustomer => 'Waiting for Customer',
            self::Resolved => 'Resolved',
            self::Closed => 'Closed',
        };
    }

    public function isFinal(): bool
    {
        return $this === self::Resolved || $this === self::Closed;
    }

    public function isActive(): bool
    {
        return ! $this->isFinal();
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Open => 'bg-label-danger',
            self::InProgress => 'bg-label-primary',
            self::WaitingForTeam, self::WaitingForCustomer => 'bg-label-warning',
            self::Resolved => 'bg-label-success',
            self::Closed => 'bg-label-secondary',
        };
    }

    /**
     * @return array<int, string> the values of the statuses that are not final
     */
    public static function activeValues(): array
    {
        return array_map(fn (self $status): string => $status->value, array_filter(self::cases(), fn (self $status): bool => $status->isActive()));
    }
}
