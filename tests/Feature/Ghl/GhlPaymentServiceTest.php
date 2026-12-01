<?php

use App\Services\Ghl\GhlPaymentService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;

beforeEach(function () {
    configureGhl();
    Http::preventStrayRequests();
    Sleep::fake();
    Cache::flush();
});

function ghlPayments(): GhlPaymentService
{
    return app(GhlPaymentService::class);
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function ghlTransaction(string $id, string $status, array $overrides = []): array
{
    return array_merge([
        '_id' => $id,
        'status' => $status,
        'amount' => 49,
        'currency' => 'USD',
        'createdAt' => '2026-08-10T10:00:00Z',
        'productName' => 'Content360',
        'entityType' => 'subscription',
        'entityId' => "sub_{$id}",
    ], $overrides);
}

/**
 * Fake the payment endpoints. `details` are the transaction detail bodies by id,
 * `receipts` the receipt preview bodies by receipt id (a body of null = HTTP 500).
 *
 * @param  array<int, array<string, mixed>>  $transactions
 * @param  array<string, mixed>  $details
 * @param  array<string, mixed>  $receipts
 * @param  array<string, mixed>  $orders
 */
function fakeGhlPayments(array $transactions, array $details = [], array $receipts = [], array $orders = []): void
{
    $stubs = [];

    foreach ($receipts as $receiptId => $body) {
        $stubs["backend.leadconnectorhq.com/payments/receipts/preview?receiptId={$receiptId}"] = $body === null
            ? Http::response([], 500)
            : Http::response($body);
    }

    foreach ($details as $transactionId => $body) {
        $stubs["ghl.test/payments/transactions/{$transactionId}*"] = Http::response($body);
    }

    foreach ($orders as $orderId => $body) {
        $stubs["ghl.test/payments/orders/{$orderId}*"] = Http::response($body);
    }

    $stubs['ghl.test/payments/transactions?*'] = Http::response(['data' => $transactions]);

    Http::fake($stubs);
}

function requestedUrls(): array
{
    $urls = [];

    Http::assertSent(function (Request $request) use (&$urls) {
        $urls[] = $request->url();

        return true;
    });

    return $urls;
}

test('a succeeded payment shows the receipt number built from prefix and receipt number', function () {
    fakeGhlPayments(
        [ghlTransaction('t1', 'succeeded')],
        ['t1' => [['_id' => 't1', 'receiptId' => 'r1']]],
        ['r1' => ['receipt' => ['prefix' => 'REC', 'receiptNumber' => 67342]]],
    );

    $payment = ghlPayments()->getAllPaymentDetails('ct_1')[0];

    expect($payment['receipt_id'])->toBe('r1')
        ->and($payment['receipt_prefix'])->toBe('REC')
        ->and($payment['receipt_number'])->toBe('67342')
        ->and($payment['receipt_display'])->toBe('REC67342')
        ->and($payment['status'])->toBe('succeeded')
        ->and($payment['type'])->toBe('payment')
        ->and($payment['transaction_id'])->toBe('t1')
        ->and($payment['formatted_amount'])->toBe('USD 49')
        ->and($payment['purchase_date'])->toBe('10 Aug 2026');
});

test('a receipt without a prefix shows only the number', function () {
    fakeGhlPayments(
        [ghlTransaction('t1', 'succeeded')],
        ['t1' => [['receiptId' => 'r1']]],
        ['r1' => ['receipt' => ['prefix' => '  ', 'receiptNumber' => '8890']]],
    );

    $payment = ghlPayments()->getAllPaymentDetails('ct_1')[0];

    expect($payment['receipt_prefix'])->toBeNull()->and($payment['receipt_display'])->toBe('8890');
});

test('payments with a status other than succeeded, failed or refunded never appear', function (string $status) {
    fakeGhlPayments([ghlTransaction('t1', $status)]);

    expect(ghlPayments()->getAllPaymentDetails('ct_1'))->toBe([]);

    expect(requestedUrls())->toHaveCount(1);
})->with(['pending', 'processing', 'requires_payment_method', 'cancelled', 'unpaid', 'open', '', 'PENDING ']);

test('the status is normalized before it is checked', function () {
    fakeGhlPayments(
        [ghlTransaction('t1', ' Succeeded ')],
        ['t1' => [['receiptId' => 'r1']]],
        ['r1' => ['receipt' => ['prefix' => 'REC', 'receiptNumber' => 1]]],
    );

    expect(ghlPayments()->getAllPaymentDetails('ct_1')[0]['status'])->toBe('succeeded');
});

test('a failed payment is shown without any receipt lookup', function () {
    fakeGhlPayments([ghlTransaction('t1', 'failed')]);

    $payment = ghlPayments()->getAllPaymentDetails('ct_1')[0];

    expect($payment['status'])->toBe('failed')
        ->and($payment['receipt_id'])->toBeNull()
        ->and($payment['receipt_number'])->toBeNull()
        ->and($payment['receipt_display'])->toBeNull();

    expect(collect(requestedUrls())->filter(fn (string $url) => str_contains($url, '/payments/transactions/') || str_contains($url, 'receipts'))->all())->toBe([]);
});

test('a refunded payment also looks up its receipt', function () {
    fakeGhlPayments(
        [ghlTransaction('t1', 'refunded', ['amountRefunded' => 49])],
        ['t1' => [['receiptId' => 'r1']]],
        ['r1' => ['receipt' => ['prefix' => 'REC', 'receiptNumber' => 5]]],
    );

    $payment = ghlPayments()->getAllPaymentDetails('ct_1')[0];

    expect($payment['receipt_display'])->toBe('REC5')->and($payment['amount_refunded'])->toBe(49);
});

test('only eligible transactions are looked up, in one round', function () {
    fakeGhlPayments(
        [ghlTransaction('t1', 'succeeded'), ghlTransaction('t2', 'pending'), ghlTransaction('t3', 'failed')],
        ['t1' => [['receiptId' => 'r1']]],
        ['r1' => ['receipt' => ['prefix' => 'REC', 'receiptNumber' => 67342]]],
    );

    $payments = ghlPayments()->getAllPaymentDetails('ct_1');

    expect(collect($payments)->pluck('transaction_id')->all())->toBe(['t1', 't3']);

    $urls = requestedUrls();

    expect(collect($urls)->filter(fn (string $url) => str_contains($url, '/transactions/t1'))->all())->toHaveCount(1)
        ->and(collect($urls)->filter(fn (string $url) => str_contains($url, '/transactions/t2') || str_contains($url, '/transactions/t3'))->all())->toBe([])
        ->and(collect($urls)->filter(fn (string $url) => str_contains($url, 'receiptId=r1'))->all())->toHaveCount(1);
});

test('a transaction without a receipt id keeps the payment and leaves every receipt field null', function () {
    fakeGhlPayments([ghlTransaction('t1', 'succeeded')], ['t1' => [['_id' => 't1']]]);

    $payment = ghlPayments()->getAllPaymentDetails('ct_1')[0];

    expect($payment['transaction_id'])->toBe('t1')
        ->and($payment['receipt_id'])->toBeNull()
        ->and($payment['receipt_prefix'])->toBeNull()
        ->and($payment['receipt_number'])->toBeNull()
        ->and($payment['receipt_display'])->toBeNull();
});

test('a failed receipt preview keeps the payment and leaves every receipt number field null', function () {
    fakeGhlPayments([ghlTransaction('t1', 'succeeded')], ['t1' => [['receiptId' => 'r1']]], ['r1' => null]);

    $payment = ghlPayments()->getAllPaymentDetails('ct_1')[0];

    expect($payment['receipt_id'])->toBe('r1')
        ->and($payment['receipt_prefix'])->toBeNull()
        ->and($payment['receipt_number'])->toBeNull()
        ->and($payment['receipt_display'])->toBeNull();
});

test('the stripe receipt number and the receipt url are never used as the receipt number', function () {
    fakeGhlPayments(
        [ghlTransaction('t1', 'succeeded', [
            'chargeSnapshot' => ['receipt_number' => '1234-5678', 'receipt_url' => 'https://pay.stripe.com/receipts/x', 'description' => 'Plan'],
            'receiptUrl' => 'https://pay.stripe.com/receipts/y',
        ])],
        ['t1' => [['receiptId' => 'r1', 'receiptUrl' => 'https://pay.stripe.com/receipts/z']]],
        ['r1' => null],
    );

    $payment = ghlPayments()->getAllPaymentDetails('ct_1')[0];

    expect($payment['receipt_number'])->toBeNull()
        ->and($payment['receipt_display'])->toBeNull()
        ->and($payment['receipt_prefix'])->toBeNull()
        ->and(json_encode(array_diff_key($payment, ['charge_snapshot' => 1, 'raw_transaction' => 1])))->not->toContain('1234-5678')
        ->and(json_encode(array_diff_key($payment, ['charge_snapshot' => 1, 'raw_transaction' => 1])))->not->toContain('stripe.com');
});

test('the receipt id is not turned into a receipt number', function () {
    fakeGhlPayments([ghlTransaction('t1', 'succeeded')], ['t1' => [['receiptId' => 'abc123']]], ['abc123' => ['receipt' => []]]);

    $payment = ghlPayments()->getAllPaymentDetails('ct_1')[0];

    expect($payment['receipt_id'])->toBe('abc123')->and($payment['receipt_number'])->toBeNull()->and($payment['receipt_display'])->toBeNull();
});

test('orders are only product metadata and are not requested for dropped transactions', function () {
    fakeGhlPayments(
        [
            ghlTransaction('t1', 'succeeded', ['productName' => null, 'entityType' => 'order', 'entityId' => 'o1']),
            ghlTransaction('t2', 'pending', ['productName' => null, 'entityType' => 'order', 'entityId' => 'o2']),
        ],
        ['t1' => [['receiptId' => 'r1']]],
        ['r1' => ['receipt' => ['prefix' => 'REC', 'receiptNumber' => 9]]],
        ['o1' => ['items' => [['name' => 'Content360 Pro'], ['product' => ['name' => 'Bonus']], ['displayText' => 'Tambahan'], ['name' => 'Content360 Pro']]]],
    );

    $payments = ghlPayments()->getAllPaymentDetails('ct_1');

    expect($payments)->toHaveCount(1)
        ->and($payments[0]['product'])->toBe('Content360 Pro, Bonus, Tambahan')
        ->and($payments[0]['products'])->toBe(['Content360 Pro, Bonus, Tambahan']);

    expect(collect(requestedUrls())->filter(fn (string $url) => str_contains($url, '/orders/o2'))->all())->toBe([]);
});

test('the product name follows the documented priority', function (array $overrides, ?string $expected) {
    fakeGhlPayments([ghlTransaction('t1', 'failed', $overrides + ['productName' => null, 'description' => null])]);

    expect(ghlPayments()->getAllPaymentDetails('ct_1')[0]['product'])->toBe($expected);
})->with([
    'product name first' => [['productName' => 'A', 'description' => 'B'], 'A'],
    'then description' => [['description' => 'B', 'chargeSnapshot' => ['description' => 'C']], 'B'],
    'then charge snapshot description' => [['chargeSnapshot' => ['description' => 'C']], 'C'],
    'then first charge description' => [['chargeSnapshot' => ['charges' => ['data' => [['description' => 'D']]]]], 'D'],
    'nothing known' => [[], null],
]);

test('duplicates are removed by transaction id and sorted newest first', function () {
    fakeGhlPayments([
        ghlTransaction('t1', 'failed', ['createdAt' => '2026-08-01T10:00:00Z']),
        ghlTransaction('t2', 'failed', ['createdAt' => '2026-08-20T10:00:00Z']),
        ghlTransaction('t1', 'failed', ['createdAt' => '2026-08-01T10:00:00Z']),
        ghlTransaction('t3', 'failed', ['createdAt' => '2026-08-10T10:00:00Z', 'amount' => 49]),
    ]);

    expect(collect(ghlPayments()->getAllPaymentDetails('ct_1'))->pluck('transaction_id')->all())->toBe(['t2', 't3', 't1']);
});

test('the same amount on different transactions is not treated as a duplicate', function () {
    fakeGhlPayments([ghlTransaction('t1', 'failed'), ghlTransaction('t2', 'failed')]);

    expect(ghlPayments()->getAllPaymentDetails('ct_1'))->toHaveCount(2);
});

test('records can arrive under transactions, data or as a plain list', function (array $response) {
    Http::fake(['ghl.test/payments/transactions?*' => Http::response($response)]);

    expect(ghlPayments()->getAllPaymentDetails('ct_1'))->toHaveCount(1);
})->with([
    'transactions' => [['transactions' => [ghlTransaction('t1', 'failed')]]],
    'data' => [['data' => [ghlTransaction('t1', 'failed')]]],
    'plain list' => [[ghlTransaction('t1', 'failed')]],
]);

test('a transaction list that cannot be loaded gives an empty history', function () {
    Http::fake(['ghl.test/payments/transactions?*' => Http::response([], 500)]);

    expect(ghlPayments()->getAllPaymentDetails('ct_1'))->toBe([]);
});

test('a blank contact id gives an empty history without any request', function (?string $contactId) {
    expect(ghlPayments()->getAllPaymentDetails($contactId))->toBe([]);

    Http::assertNothingSent();
})->with([null, '']);

test('the history is cached per contact for a short time', function () {
    fakeGhlPayments([ghlTransaction('t1', 'failed')]);

    ghlPayments()->getAllPaymentDetails('ct_1');
    ghlPayments()->getAllPaymentDetails('ct_1');

    Http::assertSentCount(1);

    $this->travel(31)->seconds();

    ghlPayments()->getAllPaymentDetails('ct_1');

    Http::assertSentCount(2);
});

test('the cache is separate for each contact', function () {
    fakeGhlPayments([ghlTransaction('t1', 'failed')]);

    ghlPayments()->getAllPaymentDetails('ct_1');
    ghlPayments()->getAllPaymentDetails('ct_2');

    Http::assertSentCount(2);
});

test('the receipt number keeps its original form unless the label says Receipt Number', function () {
    expect(ghlPayments()->formatReceiptNumber('  ABC12345 '))->toBe('ABC12345')
        ->and(ghlPayments()->formatReceiptNumber(''))->toBeNull()
        ->and(ghlPayments()->formatReceiptNumber(null))->toBeNull();
});
