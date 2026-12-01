<?php

use App\Enums\ConversationStatus;
use App\Enums\DraftStatus;
use App\Models\Conversation;
use App\Models\Draft;
use App\Services\Ghl\GhlSendService;
use App\Support\ReplySubjectFormatter;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;

beforeEach(function () {
    configureGhl();
    Http::preventStrayRequests();
    Sleep::fake();
});

/**
 * @param  array<string, mixed>  $overrides
 */
function ghlAnchor(array $overrides = []): Conversation
{
    return Conversation::create(array_merge([
        'ghl_conversation_id' => 'c1',
        'contact_id' => 'ct_1',
        'channel' => 'email',
        'subject' => 'Mohon refund',
    ], $overrides));
}

/**
 * @param  array<string, mixed>  $content
 */
function ghlDraft(Conversation $anchor, array $content = []): Draft
{
    return Draft::create([
        'conversation_id' => $anchor->id,
        'type' => 'reply',
        'provider' => 'openai',
        'content' => array_merge(['body' => 'Halo Budi', 'subject' => 'Re: Refund'], $content),
        'version' => 1,
        'status' => DraftStatus::Active,
    ]);
}

/**
 * Fake the live conversation and the send call; returns nothing, read the sent payload with sentPayload().
 *
 * @param  array<string, mixed>  $conversation
 */
function fakeGhlSend(array $conversation = ['lastMessageType' => 'TYPE_EMAIL'], array $sendResponse = ['messageId' => 'msg_1']): void
{
    Http::fake([
        'ghl.test/conversations/messages' => Http::response($sendResponse),
        'ghl.test/conversations/c1' => Http::response(['conversation' => $conversation]),
    ]);
}

/**
 * @return array<string, mixed>
 */
function sentPayload(): array
{
    $payload = [];

    Http::assertSent(function (Request $request) use (&$payload) {
        if ($request->method() === 'POST') {
            $payload = $request->data();
        }

        return true;
    });

    return $payload;
}

function sender(): GhlSendService
{
    return app(GhlSendService::class);
}

test('an email reply is sent as an email with a subject and an html body', function () {
    fakeGhlSend();
    $anchor = ghlAnchor();

    $messageId = sender()->sendDraft(ghlDraft($anchor, ['body' => "Baris 1\nBaris <2>"]), $anchor);

    expect($messageId)->toBe('msg_1')
        ->and(sentPayload())->toBe([
            'conversationId' => 'c1',
            'contactId' => 'ct_1',
            'message' => "Baris 1\nBaris <2>",
            'type' => 'Email',
            'subject' => 'Re: Refund',
            'html' => "Baris 1<br />\nBaris &lt;2&gt;",
        ]);
});

test('an email without a draft subject gets a reply subject built from the conversation', function () {
    fakeGhlSend();
    $anchor = ghlAnchor(['subject' => 'Mohon refund']);
    $draft = ghlDraft($anchor);
    $draft->update(['content' => ['body' => 'Halo']]);

    sender()->sendDraft($draft->fresh(), $anchor);

    expect(sentPayload()['subject'])->toBe('Re: Mohon refund');
});

test('a successful send marks the draft as sent and the conversation as replied', function () {
    fakeGhlSend();
    $anchor = ghlAnchor();
    $draft = ghlDraft($anchor);

    sender()->sendDraft($draft, $anchor);

    expect($draft->fresh()->status)->toBe(DraftStatus::Sent)
        ->and($anchor->fresh()->status)->toBe(ConversationStatus::Replied);
});

test('the id of the sent message comes from messageId, msg.id or emailMessageId', function (array $response, ?string $expected) {
    fakeGhlSend(['lastMessageType' => 'TYPE_SMS'], $response);
    $anchor = ghlAnchor(['channel' => 'sms']);

    expect(sender()->sendDraft(ghlDraft($anchor), $anchor))->toBe($expected);
})->with([
    'messageId' => [['messageId' => 'a', 'msg' => ['id' => 'b'], 'emailMessageId' => 'c'], 'a'],
    'msg.id' => [['msg' => ['id' => 'b'], 'emailMessageId' => 'c'], 'b'],
    'emailMessageId' => [['emailMessageId' => 'c'], 'c'],
    'none' => [[], null],
]);

test('each channel is sent with its own message type', function (string $liveType, array $expected) {
    fakeGhlSend(['lastMessageType' => $liveType]);
    $anchor = ghlAnchor(['channel' => 'sms']);

    sender()->sendDraft(ghlDraft($anchor), $anchor);

    expect(array_intersect_key(sentPayload(), ['type' => 1, 'conversationProviderId' => 1]))->toBe($expected);
})->with([
    'whatsapp' => ['TYPE_WHATSAPP', ['type' => 'WhatsApp']],
    'sms' => ['TYPE_SMS', ['type' => 'SMS']],
    'facebook' => ['TYPE_FACEBOOK', ['type' => 'FB']],
    'short facebook' => ['TYPE_FB', ['type' => 'FB']],
    'instagram' => ['TYPE_INSTAGRAM', ['type' => 'IG']],
    'short instagram' => ['TYPE_IG', ['type' => 'IG']],
    'gmb' => ['TYPE_GMB', ['type' => 'GMB']],
    'live chat' => ['TYPE_LIVE_CHAT', ['type' => 'Live_Chat']],
]);

test('numeric live channel codes are normalized before the channel is chosen', function () {
    fakeGhlSend(['lastMessageType' => 17]);
    $anchor = ghlAnchor(['channel' => 'sms']);

    sender()->sendDraft(ghlDraft($anchor), $anchor);

    expect(sentPayload()['type'])->toBe('WhatsApp');
});

test('an email thread whose last message type is an activity is still sent as an email', function () {
    fakeGhlSend(['lastMessageType' => 'TYPE_ACTIVITY']);
    $anchor = ghlAnchor(['channel' => 'email']);

    sender()->sendDraft(ghlDraft($anchor), $anchor);

    expect(sentPayload()['type'])->toBe('Email');
});

test('the live channel wins over the stored one when it is recognized', function () {
    fakeGhlSend(['lastMessageType' => 'TYPE_WHATSAPP']);
    $anchor = ghlAnchor(['channel' => 'email']);

    sender()->sendDraft(ghlDraft($anchor), $anchor);

    expect(sentPayload()['type'])->toBe('WhatsApp');
});

test('the stored channel is used when the live check fails', function () {
    Http::fake([
        'ghl.test/conversations/messages' => Http::response(['messageId' => 'm']),
        'ghl.test/conversations/c1' => Http::response([], 404),
    ]);
    $anchor = ghlAnchor(['channel' => 'whatsapp']);

    sender()->sendDraft(ghlDraft($anchor), $anchor);

    expect(sentPayload()['type'])->toBe('WhatsApp');
});

test('an unknown channel is sent as custom with the provider id from the live conversation', function () {
    fakeGhlSend(['lastMessageType' => 'TYPE_ACTIVITY', 'conversationProviderId' => 'prov_live']);
    configureGhl(['conversation_provider_id' => 'prov_env']);
    $anchor = ghlAnchor(['channel' => 'activity']);

    sender()->sendDraft(ghlDraft($anchor), $anchor);

    expect(array_intersect_key(sentPayload(), ['type' => 1, 'conversationProviderId' => 1]))->toBe([
        'type' => 'Custom',
        'conversationProviderId' => 'prov_live',
    ]);
});

test('an unknown channel falls back to GHL_CONVERSATION_PROVIDER_ID from the config', function () {
    fakeGhlSend(['lastMessageType' => 'TYPE_ACTIVITY']);
    configureGhl(['conversation_provider_id' => 'prov_env']);
    $anchor = ghlAnchor(['channel' => 'activity']);

    sender()->sendDraft(ghlDraft($anchor), $anchor);

    expect(sentPayload()['conversationProviderId'])->toBe('prov_env');
});

test('an unknown channel without any provider id fails with a clear message and sends nothing', function () {
    fakeGhlSend(['lastMessageType' => 'TYPE_ACTIVITY']);
    $anchor = ghlAnchor(['channel' => 'activity']);
    $draft = ghlDraft($anchor);

    expect(fn () => sender()->sendDraft($draft, $anchor))
        ->toThrow(RuntimeException::class, 'GHL_CONVERSATION_PROVIDER_ID');

    Http::assertNotSent(fn (Request $request) => $request->method() === 'POST');

    expect($draft->fresh()->status)->toBe(DraftStatus::Active)
        ->and($anchor->fresh()->status)->toBe(ConversationStatus::PendingReview);
});

test('the error for an unknown channel names the detected and the stored channel', function () {
    fakeGhlSend(['lastMessageType' => 'TYPE_ACTIVITY']);
    $anchor = ghlAnchor(['channel' => 'activity']);

    expect(fn () => sender()->sendDraft(ghlDraft($anchor), $anchor))
        ->toThrow(RuntimeException::class, 'terdeteksi: TYPE_ACTIVITY, tersimpan: activity');
});

test('a conversation not linked to GHL cannot be replied to', function () {
    $anchor = Conversation::create(['contact_id' => 'ct_1']);

    expect(fn () => sender()->sendDraft(ghlDraft($anchor), $anchor))
        ->toThrow(RuntimeException::class, 'Percakapan ini belum terhubung dengan GoHighLevel, tidak bisa mengirim balasan.');

    Http::assertNothingSent();
});

test('a quoted snippet is put in front of the body as text because GHL has no reply-to id', function () {
    fakeGhlSend(['lastMessageType' => 'TYPE_SMS']);
    $anchor = ghlAnchor(['channel' => 'sms']);

    sender()->sendDraft(ghlDraft($anchor, ['body' => 'Baik, kami proses', 'quoted' => ['sender' => 'Budi', 'snippet' => 'Tolong refund']]), $anchor);

    expect(sentPayload()['message'])->toBe("> Budi: Tolong refund\n\nBaik, kami proses");
});

test('a quoted snippet without a sender uses a generic label', function () {
    fakeGhlSend(['lastMessageType' => 'TYPE_SMS']);
    $anchor = ghlAnchor(['channel' => 'sms']);

    sender()->sendDraft(ghlDraft($anchor, ['body' => 'Baik', 'quoted' => ['snippet' => 'Tolong']]), $anchor);

    expect(sentPayload()['message'])->toBe("> pesan sebelumnya: Tolong\n\nBaik");
});

test('a failed send leaves the draft and the conversation untouched and throws', function () {
    Http::fake([
        'ghl.test/conversations/messages' => Http::response(['message' => 'bad'], 422),
        'ghl.test/conversations/c1' => Http::response(['conversation' => ['lastMessageType' => 'TYPE_SMS']]),
    ]);
    $anchor = ghlAnchor(['channel' => 'sms']);
    $draft = ghlDraft($anchor);

    expect(fn () => sender()->sendDraft($draft, $anchor))->toThrow(Illuminate\Http\Client\RequestException::class);

    expect($draft->fresh()->status)->toBe(DraftStatus::Active)
        ->and($anchor->fresh()->status)->toBe(ConversationStatus::PendingReview);
});

test('the reply subject formatter adds Re: once and never invents a customer subject', function (?string $subject, string $expected) {
    expect(ReplySubjectFormatter::build($subject))->toBe($expected);
})->with([
    'plain' => ['Refund', 'Re: Refund'],
    'already prefixed' => ['Re: Refund', 'Re: Refund'],
    'prefixed in other case' => ['RE: Refund', 'RE: Refund'],
    'blank' => ['  ', 'Re: Your request'],
    'null' => [null, 'Re: Your request'],
]);
