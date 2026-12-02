<?php

use App\DataTransferObjects\ParsedGhlConversationData;
use App\Services\Ghl\GhlParserService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    configureGhl();
    Http::preventStrayRequests();
});

function ghlParser(): GhlParserService
{
    return app(GhlParserService::class);
}

test('a conversation takes each field from the first filled source', function () {
    $parsed = ghlParser()->conversationFromSearchApi([
        'id' => 'c1',
        'locationId' => 'loc_1',
        'contactId' => '',
        'contact' => ['id' => 'ct_9', 'name' => 'Nama Kontak', 'email' => 'kontak@example.com', 'phone' => '+62811'],
        'fullName' => 'Budi Santoso',
        'lastMessageBody' => '',
        'lastMessage' => ['body' => '<style>p{color:red}</style><p>Halo&nbsp;<b>dunia</b></p><script>alert(1)</script>', 'dateAdded' => '2026-08-16T10:00:00Z'],
        'lastMessageType' => 'TYPE_WHATSAPP',
        'unreadCount' => '3',
        'dateUpdated' => 1786874400000,
    ]);

    expect($parsed->ghlConversationId)->toBe('c1')
        ->and($parsed->ghlLocationId)->toBe('loc_1')
        ->and($parsed->contactId)->toBe('ct_9')
        ->and($parsed->contactName)->toBe('Budi Santoso')
        ->and($parsed->contactEmail)->toBe('kontak@example.com')
        ->and($parsed->contactPhone)->toBe('+62811')
        ->and($parsed->subject)->toBe('Halo dunia')
        ->and($parsed->channel)->toBe('TYPE_WHATSAPP')
        ->and($parsed->unreadCount)->toBe(3)
        ->and($parsed->isUnread())->toBeTrue()
        ->and($parsed->lastActivityAt->getTimestamp())->toBe(1786874400);
});

test('the channel code is mapped to its type, label and slug', function (mixed $code, string $type, string $label, string $slug) {
    $parsed = ghlParser()->conversationFromSearchApi(['id' => 'c1', 'lastMessageType' => $code]);

    expect($parsed->channel)->toBe($type)
        ->and($parsed->channelLabel())->toBe($label)
        ->and($parsed->channelSlug())->toBe($slug);
})->with([
    'sms code' => [2, 'TYPE_SMS', 'Sms', 'sms'],
    'email code' => [3, 'TYPE_EMAIL', 'Email', 'email'],
    'facebook code' => [11, 'TYPE_FACEBOOK', 'Facebook', 'facebook'],
    'gmb code' => [14, 'TYPE_GMB', 'Gmb', 'gmb'],
    'instagram code' => [16, 'TYPE_INSTAGRAM', 'Instagram', 'instagram'],
    'whatsapp code' => [17, 'TYPE_WHATSAPP', 'Whatsapp', 'whatsapp'],
    'live chat code' => [29, 'TYPE_LIVE_CHAT', 'Live Chat', 'live_chat'],
    'unknown code is kept' => [99, '99', '99', '99'],
    'unknown type string' => ['TYPE_ACTIVITY', 'TYPE_ACTIVITY', 'Activity', 'activity'],
]);

test('a conversation without a channel is labelled Conversation', function () {
    $parsed = ghlParser()->conversationFromSearchApi(['id' => 'c1']);

    expect($parsed->channel)->toBeNull()
        ->and($parsed->channelLabel())->toBe('Conversation')
        ->and($parsed->channelSlug())->toBe('conversation')
        ->and($parsed->isUnread())->toBeFalse()
        ->and($parsed->subject)->toBeNull();
});

test('the preview removes style and script blocks with their content', function (?string $html, ?string $expected) {
    expect(ghlParser()->plainTextPreview($html))->toBe($expected);
})->with([
    'plain' => ['Halo   dunia', 'Halo dunia'],
    'tags and entities' => ['<p>Tom &amp; Jerry</p>', 'Tom & Jerry'],
    'style and script gone' => ['<style>.a{}</style>Teks<script>x()</script>', 'Teks'],
    'only markup' => ['<br><p></p>', null],
    'empty' => ['   ', null],
    'null' => [null, null],
]);

test('the direction is taken only from the direction field and never guessed', function (mixed $direction, ?string $expected) {
    expect(ghlParser()->normalizeDirection($direction))->toBe($expected);
})->with([
    ['inbound', 'inbound'],
    ['IN', 'inbound'],
    ['Incoming', 'inbound'],
    ['outbound', 'outbound'],
    ['out', 'outbound'],
    ['OUTGOING', 'outbound'],
    ['sideways', null],
    ['', null],
    [null, null],
]);

test('a message without a recognized direction is not guessed from the author', function () {
    $messages = ghlParser()->messagesFromSearchApi(['id' => 'm1', 'body' => 'Halo', 'userId' => 'agent_1', 'source' => 'app', 'dateAdded' => '2026-08-16T10:00:00Z']);

    expect($messages)->toHaveCount(1)->and($messages[0]->direction)->toBeNull()->and($messages[0]->isInbound())->toBeFalse();
});

test('an email identity is split into name and address', function (string $value, ?string $name, ?string $email) {
    expect(ghlParser()->parseEmailIdentity($value))->toBe(['name' => $name, 'email' => $email]);
})->with([
    'name and address' => ['"Budi Santoso" <budi@example.com>', 'Budi Santoso', 'budi@example.com'],
    'unquoted name' => ['Budi Santoso <budi@example.com>', 'Budi Santoso', 'budi@example.com'],
    'address in brackets only' => ['<budi@example.com>', null, 'budi@example.com'],
    'plain address' => ['budi@example.com', null, 'budi@example.com'],
    'plain name' => ['Budi Santoso', 'Budi Santoso', null],
    'empty' => ['  ', null, null],
]);

test('dates are parsed from arrays, milliseconds, seconds and strings', function (mixed $value, ?int $timestamp) {
    $parsed = ghlParser()->parseDate($value);

    expect($parsed?->getTimestamp())->toBe($timestamp);
})->with([
    'milliseconds' => [1786874400000, 1786874400],
    'milliseconds as string' => ['1786874400000', 1786874400],
    'seconds' => [1786874400, 1786874400],
    'iso string' => ['2026-08-16T10:00:00Z', 1786874400],
    'array with value' => [['value' => '2026-08-16T10:00:00Z'], 1786874400],
    'array with timestamp' => [['timestamp' => 1786874400000], 1786874400],
    'garbage' => ['not a date', null],
    'empty' => ['', null],
    'null' => [null, null],
]);

test('a message entry takes sender, subject and body from its own fields', function () {
    $messages = ghlParser()->messagesFromSearchApi([
        'id' => 'm1',
        'direction' => 'inbound',
        'body' => '<p>Mohon bantuannya</p>',
        'dateAdded' => '2026-08-16T10:00:00Z',
        'meta' => ['email' => [
            'subject' => 'Refund',
            'fromName' => 'Budi Santoso',
            'from' => 'budi@example.com',
            'messageIds' => ['e1'],
            'to' => ['support@example.com'],
        ]],
        'attachments' => ['https://files.test/a.pdf', '', 5],
    ]);

    expect($messages)->toHaveCount(1);

    $message = $messages[0];

    expect($message->ghlMessageId)->toBe('m1')
        ->and($message->isInbound())->toBeTrue()
        ->and($message->body)->toBe('<p>Mohon bantuannya</p>')
        ->and($message->subject)->toBe('Refund')
        ->and($message->senderName)->toBe('Budi Santoso')
        ->and($message->senderEmail)->toBeNull()
        ->and($message->to)->toBe(['support@example.com'])
        ->and($message->emailMessageId)->toBe('e1')
        ->and($message->attachments)->toBe([['url' => 'https://files.test/a.pdf']])
        ->and($message->messageType)->toBe('email');
});

test('a message without sender information has no sender instead of an invented one', function () {
    $message = ghlParser()->messagesFromSearchApi(['id' => 'm1', 'body' => 'Halo', 'dateAdded' => '2026-08-16T10:00:00Z'])[0];

    expect($message->senderName)->toBeNull()->and($message->senderEmail)->toBeNull();
});

test('an entry without a body gets a readable placeholder', function () {
    $withSubject = ghlParser()->messagesFromSearchApi(['id' => 'm1', 'meta' => ['email' => ['subject' => 'Tes <b>']]])[0];
    $withoutSubject = ghlParser()->messagesFromSearchApi(['id' => 'm2'])[0];

    expect($withSubject->body)->toBe("<strong>Subject: Tes &lt;b&gt;</strong><br><span class='text-muted'>(Pesan masuk tanpa konten body teks)</span>")
        ->and($withoutSubject->body)->toBe("<span class='text-muted'>(Tidak ada isi pesan)</span>");
});

test('an entry without an id gives no message', function () {
    expect(ghlParser()->messagesFromSearchApi(['body' => 'Halo']))->toBe([]);
});

test('messages older than the since cursor are skipped but equal ones are kept', function () {
    $entry = ['id' => 'm1', 'body' => 'Halo', 'dateAdded' => '2026-08-16T10:00:00Z'];

    expect(ghlParser()->messagesFromSearchApi($entry, CarbonImmutable::parse('2026-08-16T10:00:01Z')))->toBe([])
        ->and(ghlParser()->messagesFromSearchApi($entry, CarbonImmutable::parse('2026-08-16T10:00:00Z')))->toHaveCount(1)
        ->and(ghlParser()->messagesFromSearchApi($entry, CarbonImmutable::parse('2026-08-16T09:59:59Z')))->toHaveCount(1);
});

test('an entry with several email ids becomes one message per email id from one pool', function () {
    Http::fake([
        'ghl.test/conversations/messages/email/e1' => Http::response(['emailMessage' => [
            'direction' => 'inbound', 'from' => '"Budi" <budi@example.com>', 'to' => ['support@example.com'],
            'subject' => 'Satu', 'body' => '<p>Pertama</p>', 'threadId' => 't1', 'dateAdded' => '2026-08-16T10:00:00Z',
        ]]),
        'ghl.test/conversations/messages/email/e2' => Http::response([
            'direction' => 'outbound', 'fromName' => 'Support', 'subject' => 'Dua', 'html' => '<p>Kedua</p>', 'dateAdded' => '2026-08-16T11:00:00Z',
        ]),
    ]);

    $messages = ghlParser()->messagesFromSearchApi([
        'id' => 'entry-1', 'direction' => 'inbound', 'meta' => ['email' => ['messageIds' => ['e1', 'e2']]],
    ]);

    expect($messages)->toHaveCount(2)
        ->and($messages[0]->ghlMessageId)->toBe('e1')
        ->and($messages[0]->emailMessageId)->toBe('e1')
        ->and($messages[0]->isInbound())->toBeTrue()
        ->and($messages[0]->senderName)->toBe('Budi')
        ->and($messages[0]->senderEmail)->toBe('budi@example.com')
        ->and($messages[0]->body)->toBe('<p>Pertama</p>')
        ->and($messages[0]->threadId)->toBe('t1')
        ->and($messages[1]->ghlMessageId)->toBe('e2')
        ->and($messages[1]->direction)->toBe('outbound')
        ->and($messages[1]->senderName)->toBe('Support')
        ->and($messages[1]->body)->toBe('<p>Kedua</p>');

    Http::assertSentCount(2);
});

test('a single email id with an empty root body is hydrated with one call', function () {
    Http::fake(['ghl.test/conversations/messages/email/e1' => Http::response(['body' => '<p>Isi email</p>', 'direction' => 'inbound'])]);

    $messages = ghlParser()->messagesFromSearchApi(['id' => 'entry-1', 'meta' => ['email' => ['messageIds' => ['e1']]], 'dateAdded' => '2026-08-16T10:00:00Z']);

    expect($messages)->toHaveCount(1)->and($messages[0]->body)->toBe('<p>Isi email</p>');

    Http::assertSentCount(1);
});

test('a single email id with a root body is not hydrated', function () {
    $messages = ghlParser()->messagesFromSearchApi(['id' => 'entry-1', 'body' => 'Isi langsung', 'meta' => ['email' => ['messageIds' => ['e1']]]]);

    expect($messages)->toHaveCount(1)->and($messages[0]->ghlMessageId)->toBe('entry-1');

    Http::assertNothingSent();
});

test('an email without a body is treated as failed and its message is dropped', function () {
    Http::fake([
        'ghl.test/conversations/messages/email/e1' => Http::response(['emailMessage' => ['body' => '']]),
        'ghl.test/conversations/messages/email/e2' => Http::response(['body' => '<p>Ada isi</p>', 'direction' => 'inbound']),
    ]);

    $messages = ghlParser()->messagesFromSearchApi(['id' => 'entry-1', 'meta' => ['email' => ['messageIds' => ['e1', 'e2']]]]);

    expect($messages)->toHaveCount(1)->and($messages[0]->ghlMessageId)->toBe('e2');
});

test('a whatsapp entry is typed as whatsapp', function () {
    $message = ghlParser()->messagesFromSearchApi(['id' => 'm1', 'body' => 'Halo', 'messageType' => 'TYPE_WHATSAPP'])[0];

    expect($message->messageType)->toBe('whatsapp');
});

test('a contact keeps only filled tags and custom fields', function () {
    $contact = ghlParser()->contactFromApi(['contact' => [
        'id' => 'ct_1', 'firstName' => 'Budi', 'lastName' => 'Santoso', 'email' => 'budi@example.com',
        'tags' => ['vip', '', 5, 'refund'],
        'customFields' => [
            ['id' => 'f1', 'key' => 'order_no', 'value' => 'A-100'],
            ['id' => 'f2', 'name' => 'Catatan', 'field_value' => 'Penting'],
            ['id' => 'f3', 'key' => 'kosong', 'value' => ''],
            'bukan array',
        ],
        'dnd' => false,
    ]]);

    expect($contact->id)->toBe('ct_1')
        ->and($contact->fullName())->toBe('Budi Santoso')
        ->and($contact->tags)->toBe(['vip', 'refund'])
        ->and($contact->customFields)->toBe([
            ['id' => 'f1', 'key' => 'order_no', 'value' => 'A-100'],
            ['id' => 'f2', 'key' => 'Catatan', 'value' => 'Penting'],
        ])
        ->and($contact->dnd)->toBeFalse();
});

test('a contact can be read from the root of the response and has no name when empty', function () {
    $contact = ghlParser()->contactFromApi(['id' => 'ct_2', 'email' => 'x@example.com']);

    expect($contact->id)->toBe('ct_2')->and($contact->fullName())->toBeNull()->and($contact->tags)->toBe([]);
});

test('the channel normalizer is shared with the sender', function () {
    expect(ParsedGhlConversationData::normalizeChannel(3))->toBe('TYPE_EMAIL')
        ->and(ParsedGhlConversationData::normalizeChannel(''))->toBeNull()
        ->and(ParsedGhlConversationData::normalizeChannel('TYPE_ACTIVITY'))->toBe('TYPE_ACTIVITY');
});

test('emails are requested in small batches and an email that got no pooled answer is fetched again alone instead of dropping its message', function () {
    $ids = array_map(fn (int $number): string => 'e'.$number, range(1, 12));
    $first = true;

    Http::fake(function (\Illuminate\Http\Client\Request $request) use (&$first) {
        // e3 is rate limited the first time and answered the second time (the single retry request).
        if (str_ends_with($request->url(), '/e3') && $first) {
            $first = false;

            return Http::response([], 429);
        }

        return Http::response(['body' => '<p>Isi '.basename($request->url()).'</p>', 'direction' => 'inbound']);
    });

    $messages = ghlParser()->messagesFromSearchApi(['id' => 'entry-1', 'meta' => ['email' => ['messageIds' => $ids]]]);

    expect($messages)->toHaveCount(12)
        ->and(collect($messages)->pluck('ghlMessageId')->all())->toBe($ids);
});

test('an email without readable content is kept as a placeholder when the inbox asks for it, and counted', function () {
    Http::fake([
        'ghl.test/conversations/messages/email/e1' => Http::response(['emailMessage' => ['body' => '']]),
        'ghl.test/conversations/messages/email/e2' => Http::response(['body' => '<p>Ada isi</p>', 'direction' => 'inbound']),
    ]);

    $parser = ghlParser();
    $parser->keepUnloadedEmails = true;

    $messages = $parser->messagesFromSearchApi([
        'id' => 'entry-1', 'direction' => 'inbound', 'meta' => ['email' => ['messageIds' => ['e1', 'e2'], 'subject' => 'Tagihan']],
        'dateAdded' => '2026-08-16T10:00:00Z',
    ]);

    expect($messages)->toHaveCount(2)
        ->and($messages[0]->ghlMessageId)->toBe('e1')
        ->and($messages[0]->body)->toContain('tidak dapat dimuat')
        ->and($messages[0]->subject)->toBe('Tagihan')
        ->and($messages[1]->body)->toBe('<p>Ada isi</p>')
        ->and($parser->unloadedEmails)->toBe(1);
});

test('attachments may be plain urls or objects with a url, a name and a type', function () {
    $message = ghlParser()->messagesFromSearchApi(['id' => 'm1', 'body' => 'Lihat', 'attachments' => [
        'https://s.test/a.png',
        ['url' => 'https://s.test/b.pdf', 'name' => 'Tagihan.pdf', 'type' => 'application/pdf'],
        ['noUrl' => true],
        '',
    ]])[0];

    expect($message->attachments)->toBe([
        ['url' => 'https://s.test/a.png'],
        ['url' => 'https://s.test/b.pdf', 'name' => 'Tagihan.pdf', 'type' => 'application/pdf'],
    ]);
});

test('the list time follows the last message, and the star flag of GHL is read when present', function () {
    $parser = ghlParser();

    $parsed = $parser->conversationFromSearchApi(['id' => 'c1', 'lastMessageDate' => 1786874400000, 'dateUpdated' => 1786960800000, 'starred' => true]);
    $plain = $parser->conversationFromSearchApi(['id' => 'c2', 'dateUpdated' => 1786960800000]);

    expect($parsed->lastActivityAt->getTimestamp())->toBe(1786874400)
        ->and($parsed->starred)->toBeTrue()
        ->and($plain->starred)->toBeNull();
});

test('a conversation whose last message is outbound counts as answered, and only an unanswered unread one needs attention', function () {
    $parser = ghlParser();

    $answered = $parser->conversationFromSearchApi(['id' => 'c1', 'unreadCount' => 2, 'lastMessageDirection' => 'outbound']);
    $waiting = $parser->conversationFromSearchApi(['id' => 'c2', 'unreadCount' => 2, 'lastMessageDirection' => 'inbound']);
    $read = $parser->conversationFromSearchApi(['id' => 'c3', 'unreadCount' => 0, 'lastMessageDirection' => 'inbound']);

    expect($answered->isReplied())->toBeTrue()->and($answered->needsAttention())->toBeFalse()
        ->and($waiting->needsAttention())->toBeTrue()
        ->and($read->needsAttention())->toBeFalse();
});
