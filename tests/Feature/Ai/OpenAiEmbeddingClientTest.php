<?php

use App\Enums\AiProvider;
use App\Exceptions\EmbeddingException;
use App\Services\AI\EmbeddingClientInterface;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    Http::preventStrayRequests();
    useAiApiKey('sk-test-key');
});

test('embeddings are only available for openai and openrouter with a key in .env', function (AiProvider $provider, ?string $key, bool $available) {
    useAiApiKey($key);
    createDefaultAiModel(['provider' => $provider]);

    expect(app(EmbeddingClientInterface::class)->isAvailable())->toBe($available);
})->with([
    'openai' => [AiProvider::OpenAi, 'k', true],
    'openrouter' => [AiProvider::OpenRouter, 'k', true],
    'anthropic' => [AiProvider::Anthropic, 'k', false],
    'gemini' => [AiProvider::Gemini, 'k', false],
    'ollama' => [AiProvider::Ollama, 'k', false],
    'openai without key' => [AiProvider::OpenAi, null, false],
]);

test('an unavailable provider cannot embed', function () {
    createDefaultAiModel(['provider' => AiProvider::Anthropic]);

    app(EmbeddingClientInterface::class)->embed(['halo']);
})->throws(EmbeddingException::class, 'embeddings cannot be generated');

test('embedding nothing needs no provider and no request', function () {
    expect(app(EmbeddingClientInterface::class)->embed([]))->toBe([]);

    Http::assertNothingSent();
});

test('the openrouter model name gets the openai prefix only when it has no slash', function (string $configured, string $expected) {
    config(['ai.embeddings.model' => $configured]);
    createDefaultAiModel(['provider' => AiProvider::OpenRouter]);

    expect(app(EmbeddingClientInterface::class)->model())->toBe($expected);
})->with([
    'bare name' => ['text-embedding-3-small', 'openai/text-embedding-3-small'],
    'already namespaced' => ['openai/text-embedding-3-large', 'openai/text-embedding-3-large'],
]);

test('vectors are returned in input order even when the provider shuffles them', function () {
    Http::fake(['api.openai.com/v1/embeddings' => Http::response(['data' => [
        ['index' => 1, 'embedding' => ['0.3', 0.4]],
        ['index' => 0, 'embedding' => [0.1, 0.2]],
    ]])]);
    useAiApiKey('sk-embed');
    createDefaultAiModel();

    $vectors = app(EmbeddingClientInterface::class)->embed(['pertama', 'kedua']);

    expect($vectors)->toBe([[0.1, 0.2], [0.3, 0.4]]);

    Http::assertSent(fn (Request $request) => $request->url() === 'https://api.openai.com/v1/embeddings'
        && $request->header('Authorization') === ['Bearer sk-embed']
        && $request['model'] === 'text-embedding-3-small'
        && $request['input'] === ['pertama', 'kedua']);
});

test('embedOne returns a single vector', function () {
    Http::fake(['api.openai.com/*' => Http::response(['data' => [['index' => 0, 'embedding' => [0.5]]]])]);
    createDefaultAiModel();

    expect(app(EmbeddingClientInterface::class)->embedOne('halo'))->toBe([0.5]);
});

test('an http failure carries the status and the start of the body', function () {
    Http::fake(['api.openai.com/*' => Http::response(str_repeat('x', 800), 500)]);
    createDefaultAiModel();

    try {
        app(EmbeddingClientInterface::class)->embed(['halo']);
        $this->fail('Expected an EmbeddingException.');
    } catch (EmbeddingException $e) {
        expect($e->getMessage())->toBe('Embedding provider request failed: HTTP 500 '.str_repeat('x', 500));
    }
});

test('unusable responses are rejected', function (array $body) {
    Http::fake(['api.openai.com/*' => Http::response($body)]);
    createDefaultAiModel();

    app(EmbeddingClientInterface::class)->embed(['satu', 'dua']);
})->with([
    'no data' => [['object' => 'list']],
    'empty data' => [['data' => []]],
    'empty vector' => [['data' => [['index' => 0, 'embedding' => []], ['index' => 1, 'embedding' => [0.1]]]]],
    'missing vector' => [['data' => [['index' => 0], ['index' => 1, 'embedding' => [0.1]]]]],
    'fewer vectors than texts' => [['data' => [['index' => 0, 'embedding' => [0.1]]]]],
])->throws(EmbeddingException::class, 'without a usable vector');
