<?php

namespace App\Services\Ghl;

use App\DataTransferObjects\ParsedGhlMessageData;
use App\Enums\MessageType;
use App\Enums\SenderType;
use App\Models\Message;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Loads a whole GHL conversation thread by following GHL's own pagination.
 * The Message models are built in memory only and never saved.
 */
class GhlThreadLoader
{
    private const PAGE_SIZE = 100;

    private const MAX_PAGES = 50;

    private bool $failedPage = false;

    private bool $reachedPageLimit = false;

    private ?string $nextCursor = null;

    public function __construct(
        private GoHighLevelApiService $api,
        private GhlParserService $parser,
    ) {}

    /**
     * @param  CarbonInterface|int|null  $sinceTimestamp  messages strictly older than this are skipped
     * @param  ?int  $maxPages  read at most this many pages (newest first); null reads up to MAX_PAGES
     * @param  int  $pageSize  entries per page; a small page opens a thread fast, older ones follow on scroll
     * @param  ?string  $before  cursor (`next_cursor` of lastStatus()) of the page of older messages to read
     * @return Collection<int, Message> oldest first
     */
    public function messages(string $ghlConversationId, CarbonInterface|int|null $sinceTimestamp = null, ?int $maxPages = null, bool $keepUnloadedEmails = false, int $pageSize = self::PAGE_SIZE, ?string $before = null): Collection
    {
        $this->failedPage = false;
        $this->reachedPageLimit = false;
        $this->nextCursor = null;
        $this->parser->unloadedEmails = 0;
        $this->parser->keepUnloadedEmails = $keepUnloadedEmails;

        try {
            return $this->loadMessages($ghlConversationId, $sinceTimestamp, $maxPages, max(1, min(self::PAGE_SIZE, $pageSize)), $before);
        } finally {
            $this->parser->keepUnloadedEmails = false;
        }
    }

    /**
     * What the last messages() call could not deliver, for the inbox to say so.
     *
     * @return array{failed_page: bool, reached_page_limit: bool, unloaded_emails: int, next_cursor: ?string}
     */
    public function lastStatus(): array
    {
        return [
            'next_cursor' => $this->nextCursor,
            'failed_page' => $this->failedPage,
            'reached_page_limit' => $this->reachedPageLimit,
            'unloaded_emails' => $this->parser->unloadedEmails,
        ];
    }

    /**
     * @return Collection<int, Message> oldest first
     */
    private function loadMessages(string $ghlConversationId, CarbonInterface|int|null $sinceTimestamp, ?int $maxPages, int $pageSize, ?string $before): Collection
    {
        $since = match (true) {
            $sinceTimestamp instanceof CarbonInterface => $sinceTimestamp,
            is_int($sinceTimestamp) => CarbonImmutable::createFromTimestamp($sinceTimestamp),
            default => null,
        };

        $messages = collect();
        $seenEntries = [];
        $seenMessages = [];
        $params = ['limit' => $pageSize] + ($before !== null ? ['lastMessageId' => $before] : []);
        $pageLimit = min(self::MAX_PAGES, max(1, $maxPages ?? self::MAX_PAGES));

        for ($page = 1; $page <= $pageLimit; $page++) {
            try {
                $response = $this->api->getConversationMessages($ghlConversationId, $params);
            } catch (Throwable $e) {
                Log::error('GHL thread load stopped; returning the messages loaded so far', [
                    'conversation_id' => $ghlConversationId,
                    'page' => $page,
                    'message' => $e->getMessage(),
                ]);
                $this->failedPage = true;

                break;
            }

            $entries = $this->extractMessages($response);

            // Opening a thread needs the content of many emails: fetch them together, not one request after another.
            if ($since === null) {
                $this->preloadEmailContent($entries);
            }

            foreach ($entries as $entry) {
                $entryId = is_array($entry) ? ($entry['id'] ?? null) : null;

                if (is_string($entryId) && isset($seenEntries[$entryId])) {
                    continue;
                }

                if (is_string($entryId)) {
                    $seenEntries[$entryId] = true;
                }

                try {
                    $parsedMessages = is_array($entry) ? $this->parser->messagesFromSearchApi($entry, $since) : [];
                } catch (Throwable $e) {
                    Log::error('GHL message could not be parsed; skipped', ['entry_id' => $entryId, 'message' => $e->getMessage()]);

                    continue;
                }

                foreach ($parsedMessages as $parsed) {
                    if (isset($seenMessages[$parsed->ghlMessageId])) {
                        continue;
                    }

                    $seenMessages[$parsed->ghlMessageId] = true;
                    $messages->push($this->toMessage($parsed));
                }
            }

            [$hasNextPage, $lastMessageId] = $this->nextPage($response);

            if (! $hasNextPage || $lastMessageId === null) {
                return $this->sorted($messages);
            }

            if ($page === $pageLimit) {
                $this->reachedPageLimit = true;
                $this->nextCursor = $lastMessageId;
                Log::warning('GHL thread reached the page limit and older messages were not loaded', [
                    'conversation_id' => $ghlConversationId,
                    'max_pages' => $pageLimit,
                ]);

                break;
            }

            $params = ['limit' => $pageSize, 'lastMessageId' => $lastMessageId];
        }

        return $this->sorted($messages);
    }

    /**
     * @param  array<int, mixed>  $entries
     */
    private function preloadEmailContent(array $entries): void
    {
        $emailIds = [];

        foreach ($entries as $entry) {
            if (is_array($entry)) {
                array_push($emailIds, ...$this->parser->emailIdsToHydrate($entry));
            }
        }

        $emailIds = array_values(array_unique($emailIds));

        if ($emailIds !== []) {
            try {
                $this->parser->preloadEmails($emailIds);
            } catch (Throwable $e) {
                Log::warning('GHL emails could not be preloaded; they are fetched one by one', ['message' => $e->getMessage()]);
            }
        }
    }

    /**
     * The list can arrive as: a plain list, messages.messages, messages (list), data (list).
     *
     * @param  array<string, mixed>  $response
     * @return array<int, mixed>
     */
    public function extractMessages(array $response): array
    {
        if (array_is_list($response) && $response !== []) {
            return $response;
        }

        $nested = $response['messages']['messages'] ?? null;

        if (is_array($nested) && array_is_list($nested)) {
            return $nested;
        }

        $messages = $response['messages'] ?? null;

        if (is_array($messages) && array_is_list($messages)) {
            return $messages;
        }

        $data = $response['data'] ?? null;

        return is_array($data) && array_is_list($data) ? $data : [];
    }

    /**
     * @param  array<string, mixed>  $response
     * @return array{0: bool, 1: ?string}
     */
    public function nextPage(array $response): array
    {
        $source = isset($response['messages']) && is_array($response['messages']) && ! array_is_list($response['messages'])
            ? $response['messages']
            : $response;

        $lastMessageId = $source['lastMessageId'] ?? null;

        return [
            ($source['nextPage'] ?? false) === true,
            is_string($lastMessageId) && $lastMessageId !== '' ? $lastMessageId : null,
        ];
    }

    private function toMessage(ParsedGhlMessageData $parsed): Message
    {
        return new Message([
            'ghl_message_id' => $parsed->ghlMessageId,
            'sender_type' => $parsed->isInbound() ? SenderType::Customer : SenderType::Agent,
            'message_type' => $parsed->messageType === 'whatsapp' ? MessageType::Whatsapp : MessageType::Email,
            'body' => $parsed->body,
            'attachments' => $parsed->attachments,
            'sent_at' => $parsed->sentAt,
            'sender_name' => $parsed->senderName,
            'sender_email' => $parsed->senderEmail,
            'subject' => $parsed->subject,
            'to' => $parsed->to,
            'cc' => $parsed->cc,
            'bcc' => $parsed->bcc,
            'thread_id' => $parsed->threadId,
            'email_message_id' => $parsed->emailMessageId,
        ]);
    }

    /**
     * @param  Collection<int, Message>  $messages
     * @return Collection<int, Message>
     */
    private function sorted(Collection $messages): Collection
    {
        return $messages->sortBy(fn (Message $message): int => $message->sent_at->getTimestamp())->values();
    }
}
