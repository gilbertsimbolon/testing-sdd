<?php

namespace App\Services\Ghl;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Sleep;
use Illuminate\Support\Str;
use Throwable;

/**
 * Thin client for the GoHighLevel REST API. Everything is read live; nothing
 * is mirrored to the database. Configuration comes from config/ghl.php (.env).
 */
class GoHighLevelApiService
{
    private const RECEIPT_PREVIEW_URL = 'https://backend.leadconnectorhq.com/payments/receipts/preview';

    private const RECEIPT_TIMEOUT_SECONDS = 8;

    private const SENSITIVE_KEYS = [
        'authorization', 'bearer', 'token', 'access_token', 'refresh_token', 'secret', 'secret_key', 'client_secret',
        'stripe_secret_key', 'password', 'cookie', 'set-cookie', 'api_key', 'apikey', 'private_integration_token',
    ];

    public function isConfigured(): bool
    {
        return filled(config('ghl.api_key')) && filled(config('ghl.location_id'));
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    public function getConversations(array $params = []): array
    {
        $query = array_merge(['locationId' => $this->locationId(), 'limit' => 20], $params);

        return $this->request('getConversations', fn () => $this->conversationsClient()->get('/conversations/search', $query), $query);
    }

    /**
     * @return array<string, mixed>
     */
    public function getConversation(string $id): array
    {
        return $this->request('getConversation', fn () => $this->conversationsClient()->get('/conversations/'.$id), ['id' => $id]);
    }

    /**
     * Permanently deletes a conversation in GHL. A missing conversation (404)
     * is thrown like any other failure; the caller decides what that means.
     *
     * @return array<string, mixed>
     */
    public function deleteConversation(string $id): array
    {
        return $this->request('deleteConversation', fn () => $this->conversationsClient()->delete('/conversations/'.$id), ['id' => $id]);
    }

    /**
     * Updates a conversation in GHL; the inbox uses it to set `unreadCount`
     * (0 = read, 1 = unread) so GHL shows the same read state as this system.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function updateConversation(string $id, array $payload): array
    {
        $body = ['locationId' => $this->locationId()] + $payload;

        return $this->request('updateConversation', fn () => $this->conversationsClient()->put('/conversations/'.$id, $body), ['id' => $id] + $payload);
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    public function getConversationMessages(string $id, array $params = []): array
    {
        return $this->request(
            'getConversationMessages',
            fn () => $this->conversationsClient()->get('/conversations/'.$id.'/messages', $params),
            ['id' => $id] + $params,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function getEmailById(string $emailId): array
    {
        return $this->request(
            'getEmailById',
            fn () => $this->conversationsClient()->get('/conversations/messages/email/'.$emailId),
            ['email_id' => $emailId],
        );
    }

    /**
     * @param  array<int, mixed>  $ids
     * @return array<string, array<string, mixed>> responses keyed by email id; failed ids are absent
     */
    public function getEmailsById(array $ids): array
    {
        return $this->pool('getEmailsById', $ids, (string) config('ghl.conversations_version'), fn (PendingRequest $request, string $id) => $request
            ->get('/conversations/messages/email/'.$id));
    }

    /**
     * @return array<string, mixed>
     */
    public function getContact(string $id): array
    {
        return $this->request('getContact', fn () => $this->contactsClient()->get('/contacts/'.$id), ['id' => $id]);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function sendMessage(array $payload): array
    {
        Log::info('GHL sendMessage payload', $this->redactSensitive($this->truncateMessageFields($payload)));

        return $this->request('sendMessage', fn () => $this->conversationsClient()->post('/conversations/messages', $payload), [
            'conversation_id' => $payload['conversationId'] ?? null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function getOrders(string $contactId): array
    {
        $query = $this->locationQuery(['contactId' => $contactId, 'limit' => 10]);

        return $this->request('getOrders', fn () => $this->contactsClient()->get('/payments/orders', $query), ['contact_id' => $contactId]);
    }

    /**
     * @return array<string, mixed>
     */
    public function getOrder(string $orderId): array
    {
        return $this->request(
            'getOrder',
            fn () => $this->contactsClient()->get('/payments/orders/'.$orderId, $this->locationQuery()),
            ['order_id' => $orderId],
        );
    }

    /**
     * @param  array<int, mixed>  $ids
     * @return array<string, array<string, mixed>>
     */
    public function getOrdersDetail(array $ids): array
    {
        return $this->pool('getOrdersDetail', $ids, (string) config('ghl.version'), fn (PendingRequest $request, string $id) => $request
            ->get('/payments/orders/'.$id, $this->locationQuery()));
    }

    /**
     * @return array<string, mixed>
     */
    public function getTransactions(string $contactId): array
    {
        $query = $this->locationQuery(['contactId' => $contactId, 'limit' => 10]);

        return $this->request('getTransactions', fn () => $this->contactsClient()->get('/payments/transactions', $query), ['contact_id' => $contactId]);
    }

    /**
     * @param  array<int, mixed>  $ids
     * @return array<string, array<string, mixed>>
     */
    public function getTransactionsDetail(array $ids): array
    {
        return $this->pool('getTransactionsDetail', $ids, (string) config('ghl.version'), fn (PendingRequest $request, string $id) => $request
            ->get('/payments/transactions/'.$id, $this->locationQuery()));
    }

    /**
     * Internal GHL endpoint (not the public REST API): no Authorization header.
     *
     * @param  array<int, mixed>  $receiptIds
     * @return array<string, array<string, mixed>> responses keyed by receipt id; failed ids are absent
     */
    public function getReceipts(array $receiptIds): array
    {
        $ids = $this->cleanIds($receiptIds);

        if ($ids === []) {
            return [];
        }

        $responses = Http::pool(fn (Pool $pool) => array_map(
            fn (string $id) => $pool->as($id)
                ->withHeaders([
                    'Accept' => 'application/json, text/plain, */*',
                    'channel' => 'APP',
                    'source' => 'WEB_USER',
                    'Version' => (string) config('ghl.version'),
                    'Origin' => 'https://link.fastpaydirect.com',
                    'Referer' => 'https://link.fastpaydirect.com/',
                    'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/128.0.0.0 Safari/537.36',
                ])
                ->timeout(self::RECEIPT_TIMEOUT_SECONDS)
                ->get(self::RECEIPT_PREVIEW_URL, ['receiptId' => $id]),
            $ids,
        ));

        return $this->collectPool('getReceipts', $ids, $responses);
    }

    /**
     * Replace the value of sensitive keys (case-insensitive, recursive) with [REDACTED].
     *
     * @param  array<mixed>  $data
     * @return array<mixed>
     */
    public function redactSensitive(array $data): array
    {
        $redacted = [];

        foreach ($data as $key => $value) {
            if (is_string($key) && in_array(strtolower($key), self::SENSITIVE_KEYS, true)) {
                $redacted[$key] = '[REDACTED]';
            } elseif (is_array($value)) {
                $redacted[$key] = $this->redactSensitive($value);
            } else {
                $redacted[$key] = $value;
            }
        }

        return $redacted;
    }

    public function safeBodyPreview(string $body): string
    {
        return mb_strlen($body) > 2000 ? mb_substr($body, 0, 2000).'... [truncated]' : $body;
    }

    /**
     * What may be logged about the API key: never the key itself.
     *
     * @return array{api_key_present: bool, api_key_fingerprint: ?string, api_key_length: int}
     */
    public function apiKeyFingerprint(): array
    {
        $key = (string) config('ghl.api_key');

        return [
            'api_key_present' => $key !== '',
            'api_key_fingerprint' => $key === '' ? null : substr(hash('sha256', $key), 0, 12),
            'api_key_length' => strlen($key),
        ];
    }

    private function conversationsClient(): PendingRequest
    {
        return $this->client((string) config('ghl.conversations_version'));
    }

    private function contactsClient(): PendingRequest
    {
        return $this->client((string) config('ghl.version'));
    }

    private function client(string $version): PendingRequest
    {
        return $this->baseRequest(Http::baseUrl(rtrim((string) config('ghl.base_url'), '/')), $version)
            ->retry(
                max(1, (int) config('ghl.retry_times')),
                (int) config('ghl.retry_delay_ms'),
                fn (Throwable $exception): bool => $this->shouldRetry($exception),
                throw: false,
            );
    }

    private function baseRequest(PendingRequest $request, string $version): PendingRequest
    {
        $request = $request
            ->withToken((string) config('ghl.api_key'))
            ->acceptJson()
            ->contentType('application/json')
            ->withHeaders(['Version' => $version])
            ->timeout((int) config('ghl.timeout'))
            ->connectTimeout((int) config('ghl.connect_timeout'));

        return config('ghl.verify_ssl') ? $request : $request->withoutVerifying();
    }

    /**
     * Connection failures fail fast; 429 waits for Retry-After (1-10 s) and
     * retries; client errors are final; 5xx is retried.
     */
    private function shouldRetry(Throwable $exception): bool
    {
        if (! $exception instanceof RequestException) {
            return false;
        }

        $status = $exception->response->status();

        if ($status === 429) {
            $wait = max(1, min((int) $exception->response->header('Retry-After'), 10));

            Log::warning('GHL rate limited (429); waiting before retry', ['wait_seconds' => $wait]);
            Sleep::for($wait)->seconds();

            return true;
        }

        if (in_array($status, [400, 401, 403, 404, 422], true)) {
            return false;
        }

        return $status >= 500;
    }

    /**
     * Run a call, throw on failure (after logging) and return the decoded body.
     *
     * @param  callable(): Response  $call
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    private function request(string $operation, callable $call, array $context = []): array
    {
        try {
            $response = $call();
            $response->throw();
        } catch (RequestException $e) {
            Log::error("GHL {$operation} failed", $this->redactSensitive($context + $this->apiKeyFingerprint() + [
                'status' => $e->response->status(),
                'body' => $this->safeBodyPreview($e->response->body()),
            ]));

            throw $e;
        } catch (ConnectionException $e) {
            Log::error("GHL {$operation} connection failed", $this->redactSensitive($context + $this->apiKeyFingerprint() + [
                'message' => Str::limit($e->getMessage(), 300),
            ]));

            throw $e;
        }

        $json = $response->json() ?? [];

        Log::debug("GHL {$operation} succeeded", ['keys' => array_keys($json)]);

        return $json;
    }

    /**
     * One round of parallel GET requests. A failed response is logged and
     * skipped (its key is missing from the result); nothing is thrown.
     *
     * @param  array<int, mixed>  $ids
     * @param  callable(PendingRequest, string): mixed  $call
     * @return array<string, array<string, mixed>>
     */
    private function pool(string $operation, array $ids, string $version, callable $call): array
    {
        $ids = $this->cleanIds($ids);

        if ($ids === []) {
            return [];
        }

        $responses = Http::pool(fn (Pool $pool) => array_map(
            fn (string $id) => $call(
                $this->baseRequest($pool->as($id)->baseUrl(rtrim((string) config('ghl.base_url'), '/')), $version),
                $id,
            ),
            $ids,
        ));

        return $this->collectPool($operation, $ids, $responses);
    }

    /**
     * @param  array<int, string>  $ids
     * @param  array<string, mixed>  $responses
     * @return array<string, array<string, mixed>>
     */
    private function collectPool(string $operation, array $ids, array $responses): array
    {
        $results = [];

        foreach ($ids as $id) {
            $response = $responses[$id] ?? null;

            if ($response instanceof Response && $response->successful()) {
                $results[$id] = $response->json() ?? [];

                continue;
            }

            Log::warning("GHL {$operation} skipped a failed response", [
                'id' => $id,
                'status' => $response instanceof Response ? $response->status() : null,
            ]);
        }

        return $results;
    }

    /**
     * @param  array<int, mixed>  $ids
     * @return array<int, string>
     */
    private function cleanIds(array $ids): array
    {
        return array_values(array_unique(array_filter($ids, fn (mixed $id): bool => is_string($id) && $id !== '')));
    }

    /**
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    private function locationQuery(array $extra = []): array
    {
        return ['altId' => $this->locationId(), 'altType' => 'location'] + $extra;
    }

    private function locationId(): string
    {
        return (string) config('ghl.location_id');
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function truncateMessageFields(array $payload): array
    {
        foreach (['message', 'html'] as $field) {
            if (isset($payload[$field]) && is_string($payload[$field])) {
                $payload[$field] = Str::limit($payload[$field], 200);
            }
        }

        return $payload;
    }
}
