<?php

use App\Exceptions\AiResponseException;
use App\Exceptions\EmbeddingException;
use App\Exceptions\GenerateReplyException;
use GuzzleHttp\Psr7\Response as PsrResponse;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;

function providerRequestException(int $status, string $providerMessage): RequestException
{
    return new RequestException(new Response(new PsrResponse(
        $status,
        ['Content-Type' => 'application/json'],
        json_encode(['error' => ['message' => $providerMessage]]),
    )));
}

test('provider failures are classified in the documented order', function (Throwable $failure, string $code) {
    $exception = GenerateReplyException::fromProviderFailure($failure);

    expect($exception)->toBeInstanceOf(AiResponseException::class)
        ->and($exception->errorCode)->toBe($code)
        ->and($exception->getPrevious())->toBe($failure);
})->with([
    'timeout message' => [new ConnectionException('cURL error 28: Operation timed out'), 'AI_TIMEOUT'],
    'timeout beats authentication' => [new RuntimeException('authentication timed out'), 'AI_TIMEOUT'],
    'connection without timeout' => [new ConnectionException('Could not resolve host'), 'AI_PROVIDER_ERROR'],
    'http 401' => [providerRequestException(401, 'nope'), 'AI_AUTH_ERROR'],
    'http 403' => [providerRequestException(403, 'nope'), 'AI_AUTH_ERROR'],
    'status in message' => [new RuntimeException('HTTP request returned status code 401'), 'AI_AUTH_ERROR'],
    'blocked key message' => [new RuntimeException('API-key is blocked'), 'AI_AUTH_ERROR'],
    'incorrect key message' => [new RuntimeException('Incorrect API key provided'), 'AI_AUTH_ERROR'],
    'http 402' => [providerRequestException(402, 'pay up'), 'AI_QUOTA_EXCEEDED'],
    'quota message' => [new RuntimeException('You exceeded your current quota'), 'AI_QUOTA_EXCEEDED'],
    'server error' => [providerRequestException(500, 'boom'), 'AI_PROVIDER_ERROR'],
    'anything else' => [new RuntimeException('something odd'), 'AI_PROVIDER_ERROR'],
]);

test('auth and quota errors carry the provider message and a fix hint', function () {
    $auth = GenerateReplyException::fromProviderFailure(providerRequestException(401, 'API-key is blocked'));
    $quota = GenerateReplyException::fromProviderFailure(providerRequestException(402, 'No credit left'));

    expect($auth->details)->toBe(['fix' => 'update_api_key', 'provider_message' => 'API-key is blocked'])
        ->and($quota->details)->toBe(['fix' => 'top_up_or_change_key', 'provider_message' => 'No credit left']);
});

test('a plain provider error keeps the provider detail', function () {
    $connection = GenerateReplyException::fromProviderFailure(new ConnectionException('Could not resolve host'));
    $server = GenerateReplyException::fromProviderFailure(providerRequestException(500, 'overloaded'));

    expect($connection->details)->toBe(['detail' => 'connection'])
        ->and($server->details)->toBe(['detail' => 'overloaded']);
});

test('user facing messages are in indonesian', function (GenerateReplyException $exception, string $code, string $message) {
    expect($exception->errorCode)->toBe($code)->and($exception->getMessage())->toBe($message);
})->with([
    'missing conversation' => [
        GenerateReplyException::missingConversation(),
        'MISSING_CONVERSATION',
        'Percakapan ini belum memiliki pesan yang dapat dianalisis AI. Tunggu pesan masuk dari pelanggan, atau jawab secara manual.',
    ],
    'no customer message' => [
        GenerateReplyException::noCustomerMessage(),
        'NO_CUSTOMER_MESSAGE',
        'Percakapan ini belum memiliki pesan dari pelanggan untuk dibalas. AI tidak akan membuat balasan tanpa ada permintaan dari pelanggan.',
    ],
    'no new customer message' => [
        GenerateReplyException::noCustomerMessage(sinceLastReply: true),
        'NO_CUSTOMER_MESSAGE',
        'Belum ada pesan baru dari pelanggan sejak balasan terakhir. Tidak ada yang perlu dibalas untuk saat ini.',
    ],
    'no knowledge' => [
        GenerateReplyException::noKnowledge(),
        'NO_KNOWLEDGE',
        'Knowledge Base belum dikonfigurasi. Tambahkan minimal satu knowledge di AI Knowledge → Knowledge Base sebelum AI dapat membuat balasan yang aman, atau jawab secara manual.',
    ],
    'timeout' => [
        GenerateReplyException::timeout(),
        'AI_TIMEOUT',
        'AI membutuhkan waktu terlalu lama untuk merespons. Silakan coba lagi.',
    ],
    'truncated' => [
        GenerateReplyException::responseTruncated(),
        'AI_RESPONSE_TRUNCATED',
        'Balasan AI terpotong sebelum selesai. Naikkan "Max Tokens" pada model di AI Settings → Advanced → AI Models (disarankan 2048 atau lebih), lalu coba Generate lagi.',
    ],
]);

test('the no customer message error tells the pipeline there is nothing to do', function () {
    expect(GenerateReplyException::noCustomerMessage()->details)->toBe(['next_best_action' => 'no_action'])
        ->and(GenerateReplyException::responseTruncated()->details)->toBe(['fix' => 'increase_max_tokens']);
});

test('embedding exceptions use the documented messages', function () {
    expect(EmbeddingException::notConfigured()->getMessage())
        ->toBe('No OpenAI-compatible AI provider is configured, so embeddings cannot be generated.')
        ->and(EmbeddingException::providerFailure('HTTP 500 x')->getMessage())
        ->toBe('Embedding provider request failed: HTTP 500 x')
        ->and(EmbeddingException::malformedResponse()->getMessage())
        ->toBe('Embedding provider returned a response without a usable vector.');
});
