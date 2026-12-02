<?php

namespace App\Services\Ghl;

use App\DataTransferObjects\ParsedGhlContactData;
use App\DataTransferObjects\ParsedGhlConversationData;
use App\DataTransferObjects\ParsedGhlMessageData;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Turns raw GHL API arrays into DTOs. Nothing is invented: a missing sender,
 * direction or receipt stays null and the Blade decides what to show.
 */
class GhlParserService
{
    /** Emails requested at the same time; more at once is answered with 429 by GHL. */
    private const EMAIL_POOL_SIZE = 10;

    /**
     * Normalized hydrated emails by email id, memoized for the request.
     *
     * @var array<string, ?array<string, mixed>>
     */
    private array $emailCache = [];

    /** The thread of the inbox keeps an email it could not read, as a placeholder, instead of dropping it. */
    public bool $keepUnloadedEmails = false;

    /** Emails whose content could not be read since the counter was last reset. */
    public int $unloadedEmails = 0;

    public function __construct(private GoHighLevelApiService $api) {}

    /**
     * @param  array<string, mixed>  $raw
     */
    public function conversationFromSearchApi(array $raw): ParsedGhlConversationData
    {
        return new ParsedGhlConversationData(
            ghlConversationId: (string) ($raw['id'] ?? ''),
            ghlLocationId: $this->stringOrNull($raw['locationId'] ?? null),
            contactId: $this->stringOrNull($this->firstFilled($raw['contactId'] ?? null, data_get($raw, 'contact.id'))),
            contactName: $this->stringOrNull($this->firstFilled($raw['contactName'] ?? null, $raw['fullName'] ?? null, data_get($raw, 'contact.name'))),
            contactEmail: $this->stringOrNull($this->firstFilled($raw['email'] ?? null, data_get($raw, 'contact.email'))),
            contactPhone: $this->stringOrNull($this->firstFilled($raw['phone'] ?? null, data_get($raw, 'contact.phone'))),
            subject: $this->plainTextPreview($this->firstFilled($raw['lastMessageBody'] ?? null, data_get($raw, 'lastMessage.body'))),
            channel: ParsedGhlConversationData::normalizeChannel(
                $this->firstFilled($raw['lastMessageType'] ?? null, $raw['type'] ?? null, $raw['channel'] ?? null),
            ),
            unreadCount: (int) ($raw['unreadCount'] ?? 0),
            // GHL shows the time of the last message, not of the last change of the conversation.
            lastActivityAt: $this->parseDate($this->firstFilled(
                $raw['lastMessageDate'] ?? null,
                $raw['dateUpdated'] ?? null,
                $raw['dateAdded'] ?? null,
                data_get($raw, 'lastMessage.dateAdded'),
            )),
            starred: isset($raw['starred']) ? filter_var($raw['starred'], FILTER_VALIDATE_BOOLEAN) : null,
            lastMessageDirection: $this->stringOrNull($raw['lastMessageDirection'] ?? data_get($raw, 'lastMessage.direction')),
        );
    }

    /**
     * Messages built from one entry of the messages list. A multi-email entry
     * becomes one message per email id (see 03.5, "Hidrasi").
     *
     * @param  array<string, mixed>  $raw
     * @return array<int, ParsedGhlMessageData>
     */
    public function messagesFromSearchApi(array $raw, ?CarbonInterface $since = null): array
    {
        $id = $this->stringOrNull($raw['id'] ?? null);

        if ($id === null) {
            return [];
        }

        if ($since !== null) {
            $date = $this->parseDate($this->firstFilled($raw['dateUpdated'] ?? null, $raw['dateAdded'] ?? null));

            // Strictly older only: two messages can share the same second.
            if ($date !== null && $date->lt($since)) {
                return [];
            }
        }

        $emailIds = $this->emailIdsToHydrate($raw);

        if ($emailIds === []) {
            return [$this->messageFromRawEntry($raw, $id)];
        }

        if (count($emailIds) > 1) {
            $this->preloadEmails($emailIds);
        }

        $messages = [];

        foreach ($emailIds as $emailId) {
            $message = $this->messageFromHydratedEmail($raw, $emailId);

            if ($message !== null) {
                $messages[] = $message;
            }
        }

        return $messages;
    }

    /**
     * Ids of the emails whose full content must be fetched for one entry of the
     * messages list: several emails in one entry, or one email while the entry
     * itself has no body. Empty when the entry already carries its content.
     *
     * @param  array<string, mixed>  $raw
     * @return array<int, string>
     */
    public function emailIdsToHydrate(array $raw): array
    {
        $emailIds = array_values(array_filter(
            Arr::wrap(data_get($raw, 'meta.email.messageIds')),
            fn (mixed $emailId): bool => is_string($emailId) && $emailId !== '',
        ));

        $rootBodyEmpty = blank($raw['body'] ?? null) && blank($raw['html'] ?? null) && blank($raw['text'] ?? null);

        return count($emailIds) > 1 || ($rootBodyEmpty && count($emailIds) >= 1) ? $emailIds : [];
    }

    /**
     * Fetch several emails in one pool and memoize them.
     *
     * @param  array<int, string>  $emailIds
     */
    public function preloadEmails(array $emailIds): void
    {
        $missing = array_values(array_filter($emailIds, fn (string $emailId): bool => ! array_key_exists($emailId, $this->emailCache)));

        if ($missing === []) {
            return;
        }

        // GHL limits bursts of requests: a pool of a whole page (up to 100 emails) is answered with 429s that
        // would drop messages, so the pool is sent in small batches.
        foreach (array_chunk($missing, self::EMAIL_POOL_SIZE) as $batch) {
            $responses = $this->api->getEmailsById($batch);

            // An email that got no answer is left out of the cache: messageFromHydratedEmail() fetches it again
            // on its own, with the retry and the 429 wait of a single request, instead of dropping the message.
            foreach ($batch as $emailId) {
                if (isset($responses[$emailId])) {
                    $this->emailCache[$emailId] = $this->normalizeHydratedEmail($responses[$emailId]);
                }
            }
        }
    }

    /**
     * @param  array<string, mixed>  $response
     */
    public function contactFromApi(array $response): ParsedGhlContactData
    {
        $contact = is_array($response['contact'] ?? null) ? $response['contact'] : $response;

        $customFields = [];

        foreach (Arr::wrap($contact['customFields'] ?? []) as $field) {
            if (! is_array($field)) {
                continue;
            }

            $value = $this->firstFilled($field['value'] ?? null, $field['field_value'] ?? null);

            if (filled($value)) {
                $customFields[] = [
                    'id' => $field['id'] ?? null,
                    'key' => $field['key'] ?? ($field['name'] ?? null),
                    'value' => $value,
                ];
            }
        }

        return new ParsedGhlContactData(
            id: $this->stringOrNull($contact['id'] ?? null),
            firstName: $this->stringOrNull($contact['firstName'] ?? null),
            lastName: $this->stringOrNull($contact['lastName'] ?? null),
            email: $this->stringOrNull($contact['email'] ?? null),
            phone: $this->stringOrNull($contact['phone'] ?? null),
            dateOfBirth: $this->stringOrNull($contact['dateOfBirth'] ?? null),
            tags: array_values(array_filter(Arr::wrap($contact['tags'] ?? []), fn (mixed $tag): bool => is_string($tag) && $tag !== '')),
            customFields: $customFields,
            dnd: isset($contact['dnd']) ? (bool) $contact['dnd'] : null,
            companyName: $this->stringOrNull($contact['companyName'] ?? null),
            address1: $this->stringOrNull($contact['address1'] ?? null),
            city: $this->stringOrNull($contact['city'] ?? null),
            state: $this->stringOrNull($contact['state'] ?? null),
            postalCode: $this->stringOrNull($contact['postalCode'] ?? null),
            country: $this->stringOrNull($contact['country'] ?? null),
            website: $this->stringOrNull($contact['website'] ?? null),
            timezone: $this->stringOrNull($contact['timezone'] ?? null),
            source: $this->stringOrNull($contact['source'] ?? null),
            assignedTo: $this->stringOrNull($contact['assignedTo'] ?? null),
            dateAdded: $this->stringOrNull($contact['dateAdded'] ?? null),
            dateUpdated: $this->stringOrNull($contact['dateUpdated'] ?? null),
        );
    }

    /**
     * Strip style/script blocks with their content, tags and entities; collapse spaces.
     */
    public function plainTextPreview(mixed $html): ?string
    {
        if (! is_string($html) || trim($html) === '') {
            return null;
        }

        $text = preg_replace('#<(style|script)\b[^>]*>.*?</\1>#is', ' ', $html) ?? $html;
        $text = str_replace("\u{00A0}", ' ', html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5));
        $text = trim(preg_replace('/\s+/u', ' ', $text) ?? $text);

        return $text === '' ? null : $text;
    }

    /**
     * Direction comes only from the `direction` field; it is never guessed.
     */
    public function normalizeDirection(mixed $direction): ?string
    {
        $value = is_string($direction) ? strtolower(trim($direction)) : '';

        return match ($value) {
            'inbound', 'in', 'incoming' => 'inbound',
            'outbound', 'out', 'outgoing' => 'outbound',
            default => $this->unknownDirection($direction),
        };
    }

    /**
     * @return array{name: ?string, email: ?string}
     */
    public function parseEmailIdentity(?string $value): array
    {
        $value = trim((string) $value);

        if ($value === '') {
            return ['name' => null, 'email' => null];
        }

        if (preg_match('/^\s*"?([^"<]*?)"?\s*<([^<>]+)>\s*$/', $value, $matches) === 1) {
            $name = trim($matches[1]);

            return ['name' => $name === '' ? null : $name, 'email' => trim($matches[2])];
        }

        if (filter_var($value, FILTER_VALIDATE_EMAIL) !== false) {
            return ['name' => null, 'email' => $value];
        }

        return ['name' => $value, 'email' => null];
    }

    /**
     * Arrays use date|value|timestamp; 13 digits are milliseconds; other
     * numbers are seconds; strings go through Carbon. Failure gives null.
     */
    public function parseDate(mixed $value): ?CarbonImmutable
    {
        if (is_array($value)) {
            $value = $this->firstFilled($value['date'] ?? null, $value['value'] ?? null, $value['timestamp'] ?? null);
        }

        if ($value === null || $value === '') {
            return null;
        }

        try {
            if (is_numeric($value)) {
                $number = (string) $value;
                $seconds = strlen(ltrim($number, '-')) === 13 ? ((float) $number) / 1000 : (float) $number;

                return CarbonImmutable::createFromTimestamp($seconds);
            }

            return CarbonImmutable::parse((string) $value);
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @param  array<string, mixed>  $raw
     */
    private function messageFromRawEntry(array $raw, string $id): ParsedGhlMessageData
    {
        $subject = $this->stringOrNull(data_get($raw, 'meta.email.subject'));
        $body = $this->firstFilled($raw['body'] ?? null, $raw['html'] ?? null, $raw['text'] ?? null);

        if (blank($body)) {
            $body = $subject !== null
                ? "<strong>Subject: ".e($subject)."</strong><br><span class='text-muted'>(Pesan masuk tanpa konten body teks)</span>"
                : "<span class='text-muted'>(Tidak ada isi pesan)</span>";
        }

        $sender = $this->extractSenderIdentity($raw);

        return new ParsedGhlMessageData(
            ghlMessageId: $id,
            direction: $this->normalizeDirection($raw['direction'] ?? null),
            senderName: $sender['name'],
            senderEmail: $sender['email'],
            subject: $subject,
            body: (string) $body,
            to: $this->stringList(data_get($raw, 'meta.email.to', $raw['to'] ?? [])),
            cc: $this->stringList(data_get($raw, 'meta.email.cc', $raw['cc'] ?? [])),
            bcc: $this->stringList(data_get($raw, 'meta.email.bcc', $raw['bcc'] ?? [])),
            threadId: $this->stringOrNull($this->firstFilled(data_get($raw, 'meta.email.threadId'), $raw['threadId'] ?? null)),
            attachments: $this->attachments($raw['attachments'] ?? []),
            sentAt: $this->parseDate($this->firstFilled(
                $raw['dateAdded'] ?? null,
                $raw['dateUpdated'] ?? null,
                $raw['date'] ?? null,
                $raw['createdAt'] ?? null,
            )) ?? CarbonImmutable::now(),
            emailMessageId: $this->stringOrNull(data_get($raw, 'meta.email.messageIds.0')),
            messageType: $this->messageType($raw),
        );
    }

    /**
     * The hydrated email is the authoritative source for direction, sender,
     * recipients, thread, subject, attachments and date. An email without a
     * body counts as failed and its message is dropped.
     *
     * @param  array<string, mixed>  $raw
     */
    private function messageFromHydratedEmail(array $raw, string $emailId): ?ParsedGhlMessageData
    {
        if (! array_key_exists($emailId, $this->emailCache)) {
            try {
                $this->emailCache[$emailId] = $this->normalizeHydratedEmail($this->api->getEmailById($emailId));
            } catch (Throwable $e) {
                Log::warning('GHL email could not be loaded; message skipped', ['email_id' => $emailId, 'message' => $e->getMessage()]);
                $this->emailCache[$emailId] = null;
            }
        }

        $email = $this->emailCache[$emailId];

        if ($email === null) {
            $this->unloadedEmails++;
            Log::warning('GHL email has no body; message '.($this->keepUnloadedEmails ? 'kept as a placeholder' : 'skipped'), ['email_id' => $emailId]);

            return $this->keepUnloadedEmails ? $this->unloadedEmailPlaceholder($raw, $emailId) : null;
        }

        $sender = $this->parseEmailIdentity($email['from']);

        return new ParsedGhlMessageData(
            ghlMessageId: $emailId,
            direction: $this->normalizeDirection($this->firstFilled($email['direction'], $raw['direction'] ?? null)),
            senderName: $sender['name'],
            senderEmail: $sender['email'],
            subject: $email['subject'],
            body: $email['body'],
            to: $email['to'],
            cc: $email['cc'],
            bcc: $email['bcc'],
            threadId: $email['threadId'],
            attachments: $email['attachments'],
            sentAt: $this->parseDate($this->firstFilled(
                $email['dateAdded'],
                $raw['dateAdded'] ?? null,
                $raw['dateUpdated'] ?? null,
            )) ?? CarbonImmutable::now(),
            emailMessageId: $emailId,
            messageType: 'email',
        );
    }

    /**
     * A message for an email GHL lists but whose content could not be read, so the thread still shows that it exists.
     *
     * @param  array<string, mixed>  $raw
     */
    private function unloadedEmailPlaceholder(array $raw, string $emailId): ParsedGhlMessageData
    {
        $sender = $this->extractSenderIdentity($raw);

        return new ParsedGhlMessageData(
            ghlMessageId: $emailId,
            direction: $this->normalizeDirection($raw['direction'] ?? null),
            senderName: $sender['name'],
            senderEmail: $sender['email'],
            subject: $this->stringOrNull(data_get($raw, 'meta.email.subject')),
            body: "<span class='text-muted'>(Isi email ini tidak dapat dimuat dari GoHighLevel)</span>",
            to: $this->stringList(data_get($raw, 'meta.email.to', $raw['to'] ?? [])),
            cc: [],
            bcc: [],
            threadId: $this->stringOrNull($this->firstFilled(data_get($raw, 'meta.email.threadId'), $raw['threadId'] ?? null)),
            attachments: [],
            sentAt: $this->parseDate($this->firstFilled($raw['dateAdded'] ?? null, $raw['dateUpdated'] ?? null)) ?? CarbonImmutable::now(),
            emailMessageId: $emailId,
            messageType: 'email',
        );
    }

    /**
     * @param  array<string, mixed>  $response
     * @return ?array<string, mixed>
     */
    private function normalizeHydratedEmail(array $response): ?array
    {
        $email = is_array($response['emailMessage'] ?? null) ? $response['emailMessage'] : $response;
        $body = $this->firstFilled($email['body'] ?? null, $email['html'] ?? null, $email['message'] ?? null);

        if (blank($body)) {
            return null;
        }

        return [
            'direction' => $email['direction'] ?? null,
            'from' => $this->stringOrNull($this->firstFilled($email['from'] ?? null, $email['fromName'] ?? null)),
            'to' => $this->stringList($email['to'] ?? []),
            'cc' => $this->stringList($email['cc'] ?? []),
            'bcc' => $this->stringList($email['bcc'] ?? []),
            'threadId' => $this->stringOrNull($email['threadId'] ?? null),
            'subject' => $this->stringOrNull($email['subject'] ?? null),
            'attachments' => $this->attachments($email['attachments'] ?? []),
            'body' => (string) $body,
            'dateAdded' => $email['dateAdded'] ?? null,
        ];
    }

    /**
     * @param  array<string, mixed>  $raw
     * @return array{name: ?string, email: ?string}
     */
    private function extractSenderIdentity(array $raw): array
    {
        $candidates = [
            data_get($raw, 'meta.email.fromName'),
            data_get($raw, 'meta.email.from'),
            $raw['fromName'] ?? null,
            $raw['from'] ?? null,
        ];

        foreach ($candidates as $candidate) {
            if (is_string($candidate) && trim($candidate) !== '') {
                return $this->parseEmailIdentity($candidate);
            }
        }

        return ['name' => null, 'email' => null];
    }

    /**
     * @param  array<string, mixed>  $raw
     */
    private function messageType(array $raw): string
    {
        $type = strtoupper((string) $this->firstFilled($raw['messageType'] ?? null, $raw['type'] ?? null));

        return str_contains($type, 'WHATSAPP') ? 'whatsapp' : 'email';
    }

    /**
     * @return array<int, array{url: string, name?: string, type?: string}>
     */
    private function attachments(mixed $value): array
    {
        $attachments = [];

        if (is_array($value) && (isset($value['url']) || isset($value['link']))) {
            $value = [$value];
        }

        foreach (Arr::wrap($value) as $item) {
            if (is_string($item) && $item !== '') {
                $attachments[] = ['url' => $item];

                continue;
            }

            if (is_array($item)) {
                $url = $this->stringOrNull($this->firstFilled($item['url'] ?? null, $item['link'] ?? null));

                if ($url !== null) {
                    $attachment = ['url' => $url];
                    $name = $this->stringOrNull($this->firstFilled($item['name'] ?? null, $item['fileName'] ?? null, $item['filename'] ?? null));
                    $type = $this->stringOrNull($this->firstFilled($item['type'] ?? null, $item['mimeType'] ?? null, $item['contentType'] ?? null));

                    if ($name !== null) {
                        $attachment['name'] = $name;
                    }

                    if ($type !== null) {
                        $attachment['type'] = $type;
                    }

                    $attachments[] = $attachment;
                }
            }
        }

        return $attachments;
    }

    /**
     * @return array<int, string>
     */
    private function stringList(mixed $value): array
    {
        return array_values(array_filter(
            Arr::wrap($value),
            fn (mixed $item): bool => is_string($item) && trim($item) !== '',
        ));
    }

    private function unknownDirection(mixed $direction): null
    {
        Log::warning('GHL message has an unknown direction; it is not guessed', [
            'direction' => is_scalar($direction) ? (string) $direction : null,
        ]);

        return null;
    }

    private function firstFilled(mixed ...$values): mixed
    {
        foreach ($values as $value) {
            if (filled($value)) {
                return $value;
            }
        }

        return null;
    }

    private function stringOrNull(mixed $value): ?string
    {
        return is_scalar($value) && (string) $value !== '' ? (string) $value : null;
    }
}
