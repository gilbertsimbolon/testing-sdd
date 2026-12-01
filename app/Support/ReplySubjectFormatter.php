<?php

namespace App\Support;

use App\Models\Conversation;

/**
 * Builds the subject of an email reply. Minimal version written in T5 because
 * GhlSendService needs it; the Generate Reply task (T7) may extend it
 * (KEPUTUSAN.md G38).
 */
class ReplySubjectFormatter
{
    private const FALLBACK = 'Re: Your request';

    public static function build(?string $subject, ?Conversation $conversation = null): string
    {
        $subject = trim((string) $subject);

        if ($subject === '' && $conversation !== null) {
            $subject = trim((string) $conversation->subject);
        }

        if ($subject === '') {
            return self::FALLBACK;
        }

        return preg_match('/^re\s*:/i', $subject) === 1 ? $subject : 'Re: '.$subject;
    }
}
