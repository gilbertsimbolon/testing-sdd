<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * An escalation summary could not be made; the message is safe to show the agent.
 */
class EscalationSummaryException extends RuntimeException
{
    public function __construct(string $message, public readonly int $status = 502)
    {
        parent::__construct($message);
    }
}
