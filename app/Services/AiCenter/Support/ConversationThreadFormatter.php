<?php

namespace App\Services\AiCenter\Support;

use App\Enums\SenderType;
use App\Models\Message;
use App\Services\Inbox\EmailBodyRenderer;
use Illuminate\Support\Collection;

/**
 * Plain-text transcript of a thread, used as the conversation text for AI
 * prompts: "{[M j, Y] }{Customer|Agent}: {clean body}", blank line between
 * messages, empty messages dropped.
 */
class ConversationThreadFormatter
{
    public function __construct(private EmailBodyRenderer $renderer) {}

    /**
     * @param  Collection<int, Message>|array<int, Message>  $messages
     */
    public function format(Collection|array $messages, bool $includeTimestamps = false): string
    {
        $lines = [];

        foreach ($messages as $message) {
            $body = $this->normalizeBody((string) $message->body);

            if ($body === '') {
                continue;
            }

            $date = $includeTimestamps && $message->sent_at !== null ? '['.$message->sent_at->format('M j, Y').'] ' : '';
            $label = $message->sender_type === SenderType::Customer ? 'Customer' : 'Agent';

            $lines[] = "{$date}{$label}: {$body}";
        }

        return implode("\n\n", $lines);
    }

    /**
     * HTML: split off quoted HTML history, make it plain text, split off quoted
     * text and keep the main part (the whole text when the main part is empty).
     * Plain text: split off quoted text and keep the main part (raw when empty).
     */
    public function normalizeBody(string $body): string
    {
        if ($this->renderer->looksLikeHtml($body)) {
            [$mainHtml] = $this->renderer->splitQuotedHistory($body);
            $text = $this->renderer->toPlainText($mainHtml);
            $fullText = $this->renderer->toPlainText($body);
            [$main] = $this->renderer->splitQuotedPlainText($text);

            if ($main !== '') {
                return $main;
            }

            return $text !== '' ? $text : $fullText;
        }

        [$main] = $this->renderer->splitQuotedPlainText($body);

        return $main !== '' ? $main : trim($body);
    }
}
