<?php

namespace App\Enums\Escalation;

/**
 * Where the value of an escalation placeholder comes from.
 */
enum PlaceholderSource: string
{
    /** Written by the AI summary of the conversation, following the AI instruction of the placeholder. */
    case Ai = 'ai';

    /** Taken from the system (the agent who escalates, the customer, the date, ...), never from the AI. */
    case System = 'system';

    /** Built from a format text that may use other placeholders (a signature, a closing line). */
    case Text = 'text';

    public function label(): string
    {
        return match ($this) {
            self::Ai => 'AI',
            self::System => 'Sistem (bukan AI)',
            self::Text => 'Teks / format',
        };
    }
}
