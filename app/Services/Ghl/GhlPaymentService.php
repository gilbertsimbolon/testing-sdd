<?php

namespace App\Services\Ghl;

use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Payment history and receipt numbers. Hard rules (03.7):
 * - payments come only from the transactions endpoint, never from orders;
 * - only succeeded / failed / refunded are shown; the rest is dropped;
 * - receipts are only looked up for succeeded and refunded;
 * - the receipt number is prefix + receiptNumber from GHL's receipt preview,
 *   never derived from receiptId, receipt_url, chargeSnapshot or any other id.
 */
class GhlPaymentService
{
    private const ALLOWED_STATUSES = ['succeeded', 'failed', 'refunded'];

    private const RECEIPT_ELIGIBLE_STATUSES = ['succeeded', 'refunded'];

    private const CACHE_SECONDS = 30;

    /**
     * @var array<string, string>
     */
    private const CURRENCY_SYMBOLS = ['USD' => '$', 'EUR' => '€', 'GBP' => '£', 'JPY' => '¥', 'IDR' => 'Rp', 'AUD' => 'A$', 'CAD' => 'CA$', 'SGD' => 'S$', 'MYR' => 'RM', 'INR' => '₹'];

    public function __construct(private GoHighLevelApiService $api) {}

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getAllPaymentDetails(?string $contactId): array
    {
        if (blank($contactId)) {
            return [];
        }

        return Cache::remember(
            "ghl_payments:{$contactId}",
            self::CACHE_SECONDS,
            fn (): array => $this->fetchAllPaymentDetails($contactId),
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function fetchAllPaymentDetails(string $contactId): array
    {
        try {
            $response = $this->api->getTransactions($contactId);
        } catch (Throwable $e) {
            Log::warning('GHL transactions could not be loaded', ['contact_id' => $contactId, 'message' => $e->getMessage()]);

            return [];
        }

        $transactions = [];

        foreach ($this->allRecords($response, ['transactions', 'data']) as $record) {
            if (! is_array($record)) {
                continue;
            }

            if (! in_array($this->status($record), self::ALLOWED_STATUSES, true)) {
                Log::debug('GHL transaction skipped', ['reason' => 'status_not_allowed']);

                continue;
            }

            $transactions[] = $record;
        }

        $orders = $this->fetchRelatedOrderDetails($transactions);
        $details = $this->fetchTransactionDetails($transactions);
        $receipts = $this->fetchReceipts($details);

        $payments = [];

        foreach ($transactions as $transaction) {
            $transactionId = $this->transactionId($transaction);
            $detail = $transactionId !== null ? ($details[$transactionId] ?? null) : null;
            $receiptId = is_array($detail) && is_string($detail['receiptId'] ?? null) && $detail['receiptId'] !== ''
                ? $detail['receiptId']
                : null;

            $payments[] = $this->normalizeTransaction(
                $transaction,
                $contactId,
                $orders[(string) ($transaction['entityId'] ?? '')] ?? null,
                $receiptId,
                $receiptId !== null ? ($receipts[$receiptId] ?? null) : null,
            );
        }

        return $this->postProcess($payments);
    }

    /**
     * Only a label that GHL itself calls "Receipt Number" may use this; it just trims.
     */
    public function formatReceiptNumber(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    /**
     * @param  array<int, array<string, mixed>>  $transactions
     * @return array<string, array<string, mixed>> order details by order id
     */
    private function fetchRelatedOrderDetails(array $transactions): array
    {
        $orderIds = [];

        foreach ($transactions as $transaction) {
            if (($transaction['entityType'] ?? null) === 'order' && is_string($transaction['entityId'] ?? null) && $transaction['entityId'] !== '') {
                $orderIds[] = $transaction['entityId'];
            }
        }

        $orderIds = array_values(array_unique($orderIds));

        return $orderIds === [] ? [] : $this->api->getOrdersDetail($orderIds);
    }

    /**
     * @param  array<int, array<string, mixed>>  $transactions
     * @return array<string, array<string, mixed>> transaction detail (unwrapped) by transaction id
     */
    private function fetchTransactionDetails(array $transactions): array
    {
        $ids = [];

        foreach ($transactions as $transaction) {
            $id = $this->transactionId($transaction);

            if ($id !== null && in_array($this->status($transaction), self::RECEIPT_ELIGIBLE_STATUSES, true)) {
                $ids[] = $id;
            }
        }

        if ($ids === []) {
            return [];
        }

        $details = [];

        foreach ($this->api->getTransactionsDetail($ids) as $id => $body) {
            // The body is an array holding a single object: [{...}].
            $details[$id] = is_array($body) && array_is_list($body) ? (is_array($body[0] ?? null) ? $body[0] : []) : $body;
        }

        return $details;
    }

    /**
     * @param  array<string, array<string, mixed>>  $details
     * @return array<string, array<string, mixed>> receipt objects by receipt id
     */
    private function fetchReceipts(array $details): array
    {
        $receiptIds = [];

        foreach ($details as $detail) {
            if (is_string($detail['receiptId'] ?? null) && $detail['receiptId'] !== '') {
                $receiptIds[] = $detail['receiptId'];
            }
        }

        if ($receiptIds === []) {
            return [];
        }

        try {
            $responses = $this->api->getReceipts($receiptIds);
        } catch (Throwable $e) {
            Log::warning('GHL receipt previews could not be loaded', ['message' => $e->getMessage()]);

            return [];
        }

        $receipts = [];

        foreach ($responses as $receiptId => $response) {
            if (is_array($response['receipt'] ?? null)) {
                $receipts[$receiptId] = $response['receipt'];
            }
        }

        return $receipts;
    }

    /**
     * @param  array<string, mixed>  $transaction
     * @param  ?array<string, mixed>  $order
     * @param  ?array<string, mixed>  $receipt
     * @return array<string, mixed>
     */
    private function normalizeTransaction(array $transaction, string $contactId, ?array $order, ?string $receiptId, ?array $receipt): array
    {
        $prefix = is_array($receipt) && filled($receipt['prefix'] ?? null) ? trim((string) $receipt['prefix']) : null;
        $number = is_array($receipt) && filled($receipt['receiptNumber'] ?? null) ? (string) $receipt['receiptNumber'] : null;
        $display = $number !== null ? trim(($prefix ?? '').$number) : null;

        $amount = $transaction['amount'] ?? null;
        $currency = $transaction['currency'] ?? null;
        $product = $this->product($transaction, $order);
        $createdAt = $transaction['createdAt'] ?? ($transaction['created_at'] ?? null);

        return [
            'type' => 'payment',
            'status' => $this->status($transaction),
            'transaction_id' => $this->transactionId($transaction),
            'entity_type' => $transaction['entityType'] ?? null,
            'entity_id' => $transaction['entityId'] ?? null,
            'contact_id' => $transaction['contactId'] ?? $contactId,
            'contact_name' => $transaction['contactName'] ?? null,
            'contact_email' => $transaction['contactEmail'] ?? null,
            'amount' => $amount,
            'formatted_amount' => $this->formatPrice($amount, $currency),
            'currency' => $currency,
            'amount_refunded' => $transaction['amountRefunded'] ?? null,
            'payment_provider_type' => $transaction['paymentProviderType'] ?? null,
            'payment_method' => $transaction['paymentMethod'] ?? null,
            'product' => $product,
            'products' => $product !== null ? [$product] : [],
            'purchase_date' => $this->formatPurchaseDate($createdAt),
            'created_at' => $createdAt,
            'updated_at' => $transaction['updatedAt'] ?? ($transaction['updated_at'] ?? null),
            'receipt_id' => $receiptId,
            'receipt_prefix' => $prefix,
            'receipt_number' => $number,
            'receipt_display' => $display,
            'charge_snapshot' => is_array($transaction['chargeSnapshot'] ?? null) ? $transaction['chargeSnapshot'] : null,
            'payment_providers' => $transaction['paymentProviders'] ?? [],
            'raw_transaction' => $transaction,
        ];
    }

    /**
     * Product name in priority order; the order's item names come last.
     *
     * @param  array<string, mixed>  $transaction
     * @param  ?array<string, mixed>  $order
     */
    private function product(array $transaction, ?array $order): ?string
    {
        $candidates = [
            $transaction['productName'] ?? null,
            $transaction['description'] ?? null,
            data_get($transaction, 'chargeSnapshot.description'),
            data_get($transaction, 'chargeSnapshot.charges.data.0.description'),
            $this->orderItemNames($order),
        ];

        foreach ($candidates as $candidate) {
            if (is_string($candidate) && trim($candidate) !== '') {
                return trim($candidate);
            }
        }

        return null;
    }

    /**
     * @param  ?array<string, mixed>  $order
     */
    private function orderItemNames(?array $order): ?string
    {
        if ($order === null) {
            return null;
        }

        $names = [];

        foreach ((array) ($order['items'] ?? []) as $item) {
            if (! is_array($item)) {
                continue;
            }

            foreach ([$item['name'] ?? null, data_get($item, 'product.name'), $item['displayText'] ?? null] as $name) {
                if (is_string($name) && trim($name) !== '') {
                    $names[] = trim($name);

                    break;
                }
            }
        }

        $names = array_values(array_unique($names));

        return $names === [] ? null : implode(', ', $names);
    }

    /**
     * Drop meaningless rows, dedupe by transaction id (never by amount) and
     * sort newest first by created_at (string comparison).
     *
     * @param  array<int, array<string, mixed>>  $payments
     * @return array<int, array<string, mixed>>
     */
    private function postProcess(array $payments): array
    {
        $kept = [];
        $seen = [];

        foreach ($payments as $payment) {
            if (blank($payment['transaction_id']) && blank($payment['entity_id']) && blank($payment['amount'])
                && blank($payment['product']) && blank($payment['created_at'])) {
                continue;
            }

            $id = $payment['transaction_id'];

            if ($id !== null && isset($seen[$id])) {
                continue;
            }

            if ($id !== null) {
                $seen[$id] = true;
            }

            $kept[] = $payment;
        }

        usort($kept, fn (array $a, array $b): int => strcmp((string) $b['created_at'], (string) $a['created_at']));

        return $kept;
    }

    private function formatPrice(mixed $amount, mixed $currency): ?string
    {
        if (is_array($amount)) {
            $amount = $amount['amount'] ?? ($amount['value'] ?? null);
        }

        if ($amount === null || $amount === '') {
            return null;
        }

        if (! filled($currency)) {
            return (string) $amount;
        }

        $code = strtoupper((string) $currency);
        $symbol = self::CURRENCY_SYMBOLS[$code] ?? null;

        return $symbol !== null ? $symbol.$amount : $code.' '.$amount;
    }

    private function formatPurchaseDate(mixed $value): ?string
    {
        if (blank($value)) {
            return null;
        }

        try {
            return Carbon::parse((string) $value)->format('d M Y');
        } catch (Throwable) {
            return (string) $value;
        }
    }

    /**
     * @param  array<string, mixed>  $transaction
     */
    private function status(array $transaction): string
    {
        return strtolower(trim((string) ($transaction['status'] ?? '')));
    }

    /**
     * @param  array<string, mixed>  $transaction
     */
    private function transactionId(array $transaction): ?string
    {
        $id = $transaction['_id'] ?? ($transaction['id'] ?? null);

        return is_string($id) && $id !== '' ? $id : null;
    }

    /**
     * Records live under the first of the given keys that holds a list; a plain
     * list response is used as is; anything else is empty.
     *
     * @param  array<string, mixed>  $response
     * @param  array<int, string>  $keys
     * @return array<int, mixed>
     */
    private function allRecords(array $response, array $keys): array
    {
        foreach ($keys as $key) {
            if (isset($response[$key]) && is_array($response[$key])) {
                return array_values($response[$key]);
            }
        }

        return array_is_list($response) ? $response : [];
    }
}
