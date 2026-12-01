<?php

use App\Enums\MessageType;
use App\Enums\SenderType;
use App\Models\Message;
use App\Services\Ghl\GhlThreadLoader;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Sleep;

beforeEach(function () {
    configureGhl();
    Http::preventStrayRequests();
    Sleep::fake();
});

/**
 * @return array<string, mixed>
 */
function ghlEntry(int $number, string $direction = 'inbound'): array
{
    return [
        'id' => "m{$number}",
        'direction' => $direction,
        'body' => "Pesan {$number}",
        'dateAdded' => CarbonImmutable::parse('2026-08-16T00:00:00Z')->addSeconds($number)->toIso8601String(),
    ];
}

/**
 * @param  array<int, array<string, mixed>>  $entries
 * @return array<string, mixed>
 */
function ghlPage(array $entries, bool $nextPage, ?string $lastMessageId = null): array
{
    return ['messages' => ['lastMessageId' => $lastMessageId, 'nextPage' => $nextPage, 'messages' => $entries], 'traceId' => 't'];
}

function ghlLoader(): GhlThreadLoader
{
    return app(GhlThreadLoader::class);
}

test('a thread with more than 100 messages is loaded fully by following lastMessageId', function () {
    Http::fake(['ghl.test/conversations/c1/messages*' => Http::sequence()
        ->push(ghlPage(array_map(fn (int $i) => ghlEntry($i), range(1, 100)), true, 'm100'))
        ->push(ghlPage(array_map(fn (int $i) => ghlEntry($i), range(101, 150)), false)),
    ]);

    $messages = ghlLoader()->messages('c1');

    expect($messages)->toHaveCount(150)
        ->and($messages->first()->ghl_message_id)->toBe('m1')
        ->and($messages->last()->ghl_message_id)->toBe('m150');

    $queries = [];
    Http::assertSent(function (Request $request) use (&$queries) {
        $queries[] = ghlQuery($request);

        return true;
    });

    expect($queries)->toBe([['limit' => '100'], ['limit' => '100', 'lastMessageId' => 'm100']]);
});

test('loading stops when GHL says there is no next page or gives no last message id', function (array $response) {
    Http::fake(['ghl.test/conversations/c1/messages*' => Http::response($response)]);

    expect(ghlLoader()->messages('c1'))->toHaveCount(1);

    Http::assertSentCount(1);
})->with([
    'next page false' => [ghlPage([ghlEntry(1)], false, 'm1')],
    'next page true without last id' => [ghlPage([ghlEntry(1)], true, null)],
    'next page not exactly true' => [['messages' => ['nextPage' => 'true', 'lastMessageId' => 'm1', 'messages' => [ghlEntry(1)]]]],
]);

test('a thread longer than 50 pages is cut with a warning', function () {
    Log::spy();
    Http::fake(['ghl.test/conversations/c1/messages*' => Http::sequence()
        ->whenEmpty(Http::response(ghlPage([ghlEntry(1)], true, 'again'))),
    ]);

    ghlLoader()->messages('c1');

    Http::assertSentCount(50);
    Log::shouldHaveReceived('warning')->withArgs(fn (string $message) => str_contains($message, 'page limit'))->once();
});

test('a failure in the middle returns the messages loaded so far', function () {
    Log::spy();
    Http::fake(['ghl.test/conversations/c1/messages*' => Http::sequence()
        ->push(ghlPage([ghlEntry(1), ghlEntry(2)], true, 'm2'))
        ->push(['message' => 'boom'], 500)
        ->push(['message' => 'boom'], 500),
    ]);

    $messages = ghlLoader()->messages('c1');

    expect($messages->pluck('ghl_message_id')->all())->toBe(['m1', 'm2']);

    Log::shouldHaveReceived('error')->withArgs(fn (string $message) => str_contains($message, 'thread load stopped'));
});

test('a first page failure gives an empty thread instead of an error', function () {
    Http::fake(['ghl.test/conversations/c1/messages*' => Http::response([], 404)]);

    expect(ghlLoader()->messages('c1'))->toBeEmpty();
});

test('the message list can arrive in any of the known shapes', function (array $response) {
    Http::fake(['ghl.test/conversations/c1/messages*' => Http::response($response)]);

    expect(ghlLoader()->messages('c1')->pluck('ghl_message_id')->all())->toBe(['m1', 'm2']);
})->with([
    'plain list' => [[ghlEntry(1), ghlEntry(2)]],
    'messages.messages' => [['messages' => ['messages' => [ghlEntry(1), ghlEntry(2)]]]],
    'messages list' => [['messages' => [ghlEntry(1), ghlEntry(2)]]],
    'data list' => [['data' => [ghlEntry(1), ghlEntry(2)]]],
]);

test('an unknown shape gives an empty thread', function () {
    Http::fake(['ghl.test/conversations/c1/messages*' => Http::response(['something' => 'else'])]);

    expect(ghlLoader()->messages('c1'))->toBeEmpty();
});

test('duplicates are removed by raw entry id and by parsed message id', function () {
    Http::fake([
        'ghl.test/conversations/c1/messages*' => Http::response(ghlPage([
            ghlEntry(1),
            ghlEntry(1),
            ['id' => 'a', 'direction' => 'inbound', 'meta' => ['email' => ['messageIds' => ['e1', 'e2']]]],
            ['id' => 'b', 'direction' => 'inbound', 'meta' => ['email' => ['messageIds' => ['e1', 'e2']]]],
        ], false)),
        'ghl.test/conversations/messages/email/*' => Http::response(['body' => '<p>Isi</p>', 'direction' => 'inbound', 'dateAdded' => '2026-08-17T00:00:00Z']),
    ]);

    expect(ghlLoader()->messages('c1')->pluck('ghl_message_id')->all())->toBe(['m1', 'e1', 'e2']);

    Http::assertSentCount(3);
});

test('the sender type follows the direction and an unknown direction is an agent', function () {
    Http::fake(['ghl.test/conversations/c1/messages*' => Http::response(ghlPage([
        ghlEntry(1, 'inbound'),
        ghlEntry(2, 'outbound'),
        ghlEntry(3, 'sideways'),
    ], false))]);

    $types = ghlLoader()->messages('c1')->map(fn (Message $m) => $m->sender_type)->all();

    expect($types)->toBe([SenderType::Customer, SenderType::Agent, SenderType::Agent]);
});

test('messages are built in memory only and sorted oldest first', function () {
    Http::fake(['ghl.test/conversations/c1/messages*' => Http::response(ghlPage([ghlEntry(3), ghlEntry(1), ghlEntry(2)], false))]);

    $messages = ghlLoader()->messages('c1');

    expect($messages->pluck('ghl_message_id')->all())->toBe(['m1', 'm2', 'm3'])
        ->and($messages->first()->exists)->toBeFalse()
        ->and($messages->first()->message_type)->toBe(MessageType::Email)
        ->and(Message::count())->toBe(0);
});

test('the memory-only sender and recipient fields are kept on the message', function () {
    Http::fake(['ghl.test/conversations/c1/messages*' => Http::response(ghlPage([[
        'id' => 'm1', 'direction' => 'inbound', 'body' => 'Halo', 'dateAdded' => now()->toIso8601String(),
        'meta' => ['email' => ['subject' => 'Refund', 'from' => '"Budi" <budi@example.com>', 'to' => ['support@example.com'], 'threadId' => 'th1', 'messageIds' => ['e1']]],
    ]], false))]);

    $message = ghlLoader()->messages('c1')->first();

    expect($message->subject)->toBe('Refund')
        ->and($message->to)->toBe(['support@example.com'])
        ->and($message->thread_id)->toBe('th1')
        ->and($message->email_message_id)->toBe('e1');
});

test('only messages not older than the since timestamp are returned', function () {
    $base = CarbonImmutable::parse('2026-08-16T00:00:00Z');

    Http::fake(['ghl.test/conversations/c1/messages*' => Http::response(ghlPage([ghlEntry(1), ghlEntry(2), ghlEntry(3)], false))]);

    $messages = ghlLoader()->messages('c1', $base->addSeconds(2)->getTimestamp());

    expect($messages->pluck('ghl_message_id')->all())->toBe(['m2', 'm3']);
});
