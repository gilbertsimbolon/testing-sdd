<?php

namespace App\Services\Inbox;

use App\DataTransferObjects\ParsedGhlContactData;
use App\Models\Conversation;
use App\Services\Ghl\GhlConversationAnchorService;
use App\Services\Ghl\GhlParserService;
use App\Services\Ghl\GhlPaymentService;
use App\Services\Ghl\GhlThreadLoader;
use App\Services\Ghl\GoHighLevelApiService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * What the inbox needs about one conversation: the anchor (created lazily when
 * an agent interacts), the live thread, the contact and the payment history.
 */
class InboxConversationService
{
    /** Entries of GHL read per request when a thread opens and when older ones are asked for while scrolling up. */
    public const THREAD_CHUNK = 8;

    public function __construct(
        private GoHighLevelApiService $api,
        private GhlParserService $parser,
        private GhlConversationAnchorService $anchors,
        private GhlThreadLoader $threads,
        private GhlPaymentService $payments,
    ) {}

    /**
     * The anchor for a GHL conversation id (or a local numeric id). A missing
     * anchor is created from the live conversation; GHL failures are thrown.
     *
     * @throws Throwable
     */
    public function resolveAnchor(string $value): Conversation
    {
        $existing = (new Conversation)->resolveRouteBinding($value);

        if ($existing !== null) {
            return $existing;
        }

        $response = $this->api->getConversation($value);
        $raw = is_array($response['conversation'] ?? null) ? $response['conversation'] : $response;
        $raw['id'] = $raw['id'] ?? $value;

        $anchor = $this->anchors->findOrCreate($this->parser->conversationFromSearchApi($raw));

        // The single-conversation response has no contact name: a new anchor takes it from the contact.
        if ($anchor->wasRecentlyCreated && blank($anchor->contact_name) && blank($anchor->contact_email)) {
            $this->contactDetails($anchor);
        }

        return $anchor;
    }

    /**
     * Same as resolveAnchor() but refreshes the identity from GHL (used when a
     * conversation is opened) and returns null when GHL cannot be reached.
     */
    public function open(string $value): ?Conversation
    {
        try {
            $response = $this->api->getConversation($value);
            $raw = is_array($response['conversation'] ?? null) ? $response['conversation'] : $response;
            $raw['id'] = $raw['id'] ?? $value;

            $data = $this->parser->conversationFromSearchApi($raw);

            return $this->anchors->syncReadFromLiveData($this->anchors->findOrCreate($data), $data);
        } catch (Throwable $e) {
            Log::warning('GHL conversation could not be opened', ['conversation_id' => $value, 'message' => $e->getMessage()]);

            return null;
        }
    }

    /**
     * Anchors for several GHL conversation ids, created from GHL when missing.
     * An id GHL cannot load is skipped and counted as failed.
     *
     * @param  array<int, string>  $ids
     * @return array{anchors: Collection<int, Conversation>, failed: int}
     */
    public function anchorsFor(array $ids): array
    {
        $anchors = collect();
        $failed = 0;

        foreach ($ids as $id) {
            try {
                $anchors->push($this->resolveAnchor($id));
            } catch (Throwable $e) {
                Log::warning('GHL conversation could not be loaded for a bulk action', ['conversation_id' => $id, 'message' => $e->getMessage()]);
                $failed++;
            }
        }

        return ['anchors' => $anchors, 'failed' => $failed];
    }

    /**
     * @return Collection<int, \App\Models\Message>
     */
    public function messages(Conversation $anchor, ?int $sinceTimestamp = null, ?int $maxPages = null): Collection
    {
        return $this->threads->messages((string) $anchor->ghl_conversation_id, $sinceTimestamp, $maxPages, keepUnloadedEmails: true);
    }


    /**
     * The whole thread (every GHL page, up to the loader limit), oldest first. Emails whose content cannot be read
     * are left out; `threadStatus()['failed_page']` tells when a page was missing.
     *
     * @return Collection<int, \App\Models\Message>
     */
    public function fullThread(Conversation $anchor): Collection
    {
        return $this->threads->messages((string) $anchor->ghl_conversation_id);
    }

    /**
     * One small page of the thread: the newest when `$before` is null, else the page older than that cursor. A thread
     * opens fast and older messages are read when the agent scrolls up; `threadStatus()['next_cursor']` is the cursor
     * of the next older page (null when the thread starts here).
     *
     * @return Collection<int, \App\Models\Message>
     */
    public function messagesPage(Conversation $anchor, ?string $before = null): Collection
    {
        return $this->threads->messages((string) $anchor->ghl_conversation_id, null, 1, keepUnloadedEmails: true, pageSize: self::THREAD_CHUNK, before: $before);
    }

    /**
     * What the last messages() call could not deliver (a page GHL did not answer, the page limit, emails whose
     * content could not be read), so the thread can say it is incomplete.
     *
     * @return array{failed_page: bool, reached_page_limit: bool, unloaded_emails: int, next_cursor: ?string}
     */
    public function threadStatus(): array
    {
        return $this->threads->lastStatus();
    }
    /**
     * Always fetched fresh (a cached DTO once broke unserialization). A contact
     * name or email missing on the anchor is filled from it.
     */
    public function contactDetails(Conversation $anchor): ?ParsedGhlContactData
    {
        if (blank($anchor->contact_id)) {
            return null;
        }

        try {
            $contact = $this->parser->contactFromApi($this->api->getContact($anchor->contact_id));
        } catch (Throwable $e) {
            Log::warning('GHL contact could not be loaded', ['contact_id' => $anchor->contact_id, 'message' => $e->getMessage()]);

            return null;
        }

        $changed = false;

        if (blank($anchor->contact_name) && $contact->fullName() !== null) {
            $anchor->contact_name = $contact->fullName();
            $changed = true;
        }

        if (blank($anchor->contact_email) && $contact->email !== null) {
            $anchor->contact_email = $contact->email;
            $changed = true;
        }

        if ($changed) {
            $anchor->saveQuietly();
        }

        return $contact;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function paymentHistory(Conversation $anchor): array
    {
        return blank($anchor->contact_id) ? [] : $this->payments->getAllPaymentDetails($anchor->contact_id);
    }
}
