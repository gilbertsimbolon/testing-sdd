<?php

use App\Services\Ghl\GoHighLevelApiService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Sleep;

beforeEach(function () {
    configureGhl();
    Http::preventStrayRequests();
    Sleep::fake();
});

function ghlApi(): GoHighLevelApiService
{
    return app(GoHighLevelApiService::class);
}

test('conversation endpoints use the conversations version and a bearer token', function () {
    Http::fake(['ghl.test/conversations/*' => Http::response(['conversations' => []])]);

    ghlApi()->getConversations();

    Http::assertSent(fn (Request $request) => $request->header('Version') === ['2021-04-15']
        && $request->header('Authorization') === ['Bearer test-secret-key']
        && $request->header('Accept') === ['application/json']
        && str_starts_with($request->url(), 'https://ghl.test/conversations/search'));
});

test('contacts and payments use the api version', function () {
    Http::fake(['ghl.test/*' => Http::response(['ok' => true])]);

    ghlApi()->getContact('c1');
    ghlApi()->getTransactions('c1');
    ghlApi()->getOrder('o1');

    Http::assertSentCount(3);
    Http::assertSent(fn (Request $request) => $request->header('Version') === ['2021-07-28']);
    Http::assertNotSent(fn (Request $request) => $request->header('Version') === ['2021-04-15']);
});

test('the conversation search always sends the location and a default limit that params can override', function () {
    Http::fake(['ghl.test/conversations/search*' => Http::response([])]);

    ghlApi()->getConversations(['query' => 'budi']);
    ghlApi()->getConversations(['limit' => 1, 'status' => 'unread']);

    $queries = [];
    Http::assertSent(function (Request $request) use (&$queries) {
        $queries[] = ghlQuery($request);

        return true;
    });

    expect($queries[0])->toMatchArray(['locationId' => 'loc_1', 'limit' => '20', 'query' => 'budi'])
        ->and($queries[1])->toMatchArray(['locationId' => 'loc_1', 'limit' => '1', 'status' => 'unread']);
});

test('payment endpoints send the location as altId and the contact with a limit of 10', function () {
    Http::fake(['ghl.test/payments/*' => Http::response([])]);

    ghlApi()->getTransactions('contact_9');
    ghlApi()->getOrders('contact_9');

    Http::assertSent(fn (Request $request) => ghlQuery($request) === [
        'altId' => 'loc_1', 'altType' => 'location', 'contactId' => 'contact_9', 'limit' => '10',
    ]);
});

test('sending a message posts the payload to the conversations api', function () {
    Http::fake(['ghl.test/conversations/messages' => Http::response(['messageId' => 'm1'])]);

    $response = ghlApi()->sendMessage(['conversationId' => 'c1', 'type' => 'SMS', 'message' => 'Halo']);

    expect($response)->toBe(['messageId' => 'm1']);

    Http::assertSent(fn (Request $request) => $request->method() === 'POST'
        && $request->url() === 'https://ghl.test/conversations/messages'
        && $request->header('Version') === ['2021-04-15']
        && $request->data() === ['conversationId' => 'c1', 'type' => 'SMS', 'message' => 'Halo']);
});

test('a server error is retried until the call succeeds', function () {
    Http::fake(['ghl.test/contacts/*' => Http::sequence()->push([], 500)->push(['contact' => ['id' => 'c1']])]);

    expect(ghlApi()->getContact('c1'))->toBe(['contact' => ['id' => 'c1']]);

    Http::assertSentCount(2);
});

test('a persistent server error is thrown after the configured retries', function () {
    Http::fake(['ghl.test/contacts/*' => Http::response(['message' => 'down'], 503)]);

    expect(fn () => ghlApi()->getContact('c1'))->toThrow(RequestException::class);

    Http::assertSentCount(2);
});

test('client errors are never retried', function (int $status) {
    Http::fake(['ghl.test/contacts/*' => Http::response([], $status)]);

    expect(fn () => ghlApi()->getContact('c1'))->toThrow(RequestException::class);

    Http::assertSentCount(1);
})->with([400, 401, 403, 404, 422]);

test('a rate limit waits for Retry-After, capped between 1 and 10 seconds, then retries', function (?string $retryAfter, int $expectedSeconds) {
    $headers = $retryAfter === null ? [] : ['Retry-After' => $retryAfter];

    Http::fake(['ghl.test/contacts/*' => Http::sequence()->push([], 429, $headers)->push(['contact' => []])]);

    ghlApi()->getContact('c1');

    Http::assertSentCount(2);
    Sleep::assertSlept(fn ($duration) => (int) $duration->totalSeconds === $expectedSeconds, 1);
})->with([
    'header 3' => ['3', 3],
    'header 60 is capped' => ['60', 10],
    'no header waits 1 second' => [null, 1],
    'header 0 waits 1 second' => ['0', 1],
]);

test('a connection failure is not retried', function () {
    $calls = 0;

    Http::fake(function () use (&$calls) {
        $calls++;

        throw new ConnectionException('cURL error 28: timed out');
    });

    expect(fn () => ghlApi()->getContact('c1'))->toThrow(ConnectionException::class);

    expect($calls)->toBe(1);
});

test('ssl verification can be switched off only through the config', function () {
    Http::fake(['ghl.test/*' => Http::response([])]);
    configureGhl(['verify_ssl' => false]);

    ghlApi()->getContact('c1');

    Http::assertSentCount(1);
});

test('batch emails are fetched in one pool with the conversations version and failures are skipped', function () {
    Http::fake([
        'ghl.test/conversations/messages/email/e1' => Http::response(['emailMessage' => ['body' => 'Satu']]),
        'ghl.test/conversations/messages/email/e2' => Http::response([], 500),
        'ghl.test/conversations/messages/email/e3' => Http::response(['body' => 'Tiga']),
    ]);

    $result = ghlApi()->getEmailsById(['e1', 'e2', 'e3', 'e1', '', null, 12]);

    expect(array_keys($result))->toBe(['e1', 'e3'])
        ->and($result['e1'])->toBe(['emailMessage' => ['body' => 'Satu']]);

    Http::assertSentCount(3);
    Http::assertSent(fn (Request $request) => $request->header('Version') === ['2021-04-15']
        && $request->header('Authorization') === ['Bearer test-secret-key']);
});

test('order and transaction details are fetched in a pool with the api version and the location', function () {
    Http::fake([
        'ghl.test/payments/orders/*' => Http::response(['_id' => 'o1']),
        'ghl.test/payments/transactions/*' => Http::response([['_id' => 't1']]),
    ]);

    $orders = ghlApi()->getOrdersDetail(['o1', 'o2']);
    $transactions = ghlApi()->getTransactionsDetail(['t1']);

    expect(array_keys($orders))->toBe(['o1', 'o2'])->and(array_keys($transactions))->toBe(['t1']);

    Http::assertSent(fn (Request $request) => $request->header('Version') === ['2021-07-28']
        && ghlQuery($request) === ['altId' => 'loc_1', 'altType' => 'location']);
});

test('empty pool calls make no request', function () {
    expect(ghlApi()->getEmailsById([]))->toBe([])
        ->and(ghlApi()->getOrdersDetail(['', null]))->toBe([])
        ->and(ghlApi()->getReceipts([]))->toBe([]);

    Http::assertNothingSent();
});

test('receipt previews use the internal host without an authorization header', function () {
    Http::fake(['backend.leadconnectorhq.com/*' => Http::sequence()->push(['receipt' => ['prefix' => 'REC', 'receiptNumber' => 67342]])->push([], 500)]);

    $result = ghlApi()->getReceipts(['r1', 'r2']);

    expect(array_keys($result))->toBe(['r1']);

    Http::assertSent(function (Request $request) {
        return str_starts_with($request->url(), 'https://backend.leadconnectorhq.com/payments/receipts/preview')
            && ! $request->hasHeader('Authorization')
            && $request->header('channel') === ['APP']
            && $request->header('source') === ['WEB_USER']
            && $request->header('Version') === ['2021-07-28']
            && $request->header('Origin') === ['https://link.fastpaydirect.com']
            && $request->header('Referer') === ['https://link.fastpaydirect.com/']
            && in_array(ghlQuery($request)['receiptId'], ['r1', 'r2'], true);
    });
});

test('sensitive keys are redacted recursively and case-insensitively', function () {
    $redacted = ghlApi()->redactSensitive([
        'Authorization' => 'Bearer abc',
        'safe' => 'ok',
        'nested' => ['API_KEY' => 'k', 'client_secret' => 's', 'list' => [['Password' => 'p', 'name' => 'n']]],
        'Set-Cookie' => 'c',
    ]);

    expect($redacted)->toBe([
        'Authorization' => '[REDACTED]',
        'safe' => 'ok',
        'nested' => ['API_KEY' => '[REDACTED]', 'client_secret' => '[REDACTED]', 'list' => [['Password' => '[REDACTED]', 'name' => 'n']]],
        'Set-Cookie' => '[REDACTED]',
    ]);
});

test('the api key is only ever logged as a fingerprint', function () {
    $fingerprint = ghlApi()->apiKeyFingerprint();

    expect($fingerprint['api_key_present'])->toBeTrue()
        ->and($fingerprint['api_key_fingerprint'])->toBe(substr(hash('sha256', 'test-secret-key'), 0, 12))
        ->and($fingerprint['api_key_length'])->toBe(15)
        ->and(json_encode($fingerprint))->not->toContain('test-secret-key');
});

test('a failed call is logged without the key and long bodies are truncated', function () {
    Log::spy();
    Http::fake(['ghl.test/contacts/*' => Http::response(str_repeat('x', 3000), 404)]);

    expect(fn () => ghlApi()->getContact('c1'))->toThrow(RequestException::class);

    Log::shouldHaveReceived('error')->once()->withArgs(function (string $message, array $context = []) {
        return ! str_contains(json_encode($context), 'test-secret-key')
            && str_ends_with($context['body'], '... [truncated]')
            && $context['status'] === 404;
    });
});

test('the send payload is logged redacted with long message fields cut to 200 characters', function () {
    Log::spy();
    Http::fake(['ghl.test/conversations/messages' => Http::response([])]);

    ghlApi()->sendMessage(['conversationId' => 'c1', 'message' => str_repeat('a', 500), 'html' => str_repeat('b', 500), 'token' => 'secret']);

    Log::shouldHaveReceived('info')->once()->withArgs(function (string $message, array $context = []) {
        return mb_strlen($context['message']) <= 203
            && mb_strlen($context['html']) <= 203
            && $context['token'] === '[REDACTED]';
    });
});
