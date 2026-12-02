<?php

namespace App\Enums\Escalation;

use InvalidArgumentException;

enum EscalationTeam: string
{
    case Billing = 'billing';
    case Technical = 'technical';
    case Account = 'account';
    case Support = 'support';
    case Management = 'management';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Billing => 'Billing',
            self::Technical => 'Technical',
            self::Account => 'Account',
            self::Support => 'Support',
            self::Management => 'Management',
            self::Other => 'Other / Internal',
        };
    }

    /**
     * @throws InvalidArgumentException for an empty or unknown team
     */
    public static function strict(?string $value): self
    {
        return self::tryFrom((string) $value) ?? throw new InvalidArgumentException("Tim eskalasi tidak dikenal: {$value}");
    }
}
