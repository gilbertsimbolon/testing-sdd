<?php

use App\Enums\AiProvider;
use App\Exceptions\AiNotConfiguredException;
use App\Services\AI\Adapters\AnthropicAdapter;
use App\Services\AI\Adapters\GeminiAdapter;
use App\Services\AI\Adapters\OllamaAdapter;
use App\Services\AI\Adapters\OpenAiAdapter;
use App\Services\AI\Adapters\OpenRouterAdapter;
use App\Services\AI\AiClientInterface;
use App\Services\AI\AiProviderFactory;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;

beforeEach(function () {
    Http::preventStrayRequests();
    useAiApiKey('sk-test-key');
});

function openAiReply(string $content = 'Halo'): array
{
    return [
        'choices' => [['message' => ['content' => $content]]],
        'usage' => ['prompt_tokens' => 10, 'completion_tokens' => 4],
        'model' => 'gpt-4o',
    ];
}

test('each provider is mapped to its adapter', function (AiProvider $provider, string $adapter) {
    expect(app(AiProviderFactory::class)->make($provider))->toBeInstanceOf($adapter);
})->with([
    [AiProvider::OpenAi, OpenAiAdapter::class],
    [AiProvider::OpenRouter, OpenRouterAdapter::class],
    [AiProvider::Anthropic, AnthropicAdapter::class],
    [AiProvider::Gemini, GeminiAdapter::class],
    [AiProvider::Ollama, OllamaAdapter::class],
]);

test('the client interface resolves to the configured service', function () {
    expect(app(AiClientInterface::class))->toBeInstanceOf(App\Services\AI\AiClientService::class);
});

test('no row at all means AI is not enabled', function () {
    app(AiClientInterface::class)->chat([['role' => 'user', 'content' => 'Hi']]);
})->throws(AiNotConfiguredException::class, 'AI is not enabled');

test('a disabled default model means AI is not enabled', function () {
    createDefaultAiModel(['enabled' => false]);

    app(AiClientInterface::class)->chat([['role' => 'user', 'content' => 'Hi']]);
})->throws(AiNotConfiguredException::class, 'AI is not enabled');

test('an enabled model without an api key in .env reports which variable to set', function () {
    useAiApiKey(null);
    createDefaultAiModel(['provider' => AiProvider::Anthropic]);

    app(AiClientInterface::class)->chat([['role' => 'user', 'content' => 'Hi']]);
})->throws(AiNotConfiguredException::class, 'Set ANTHROPIC_API_KEY in the server .env file.');

test('openai compatible request carries bearer token, filtered payload and the usage', function () {
    Http::fake(['api.openai.com/v1/chat/completions' => Http::response(openAiReply('  Halo  '))]);
    createDefaultAiModel(['temperature' => 0, 'top_p' => null, 'response_format' => 'json']);

    $result = app(AiClientInterface::class)->chat([['role' => 'user', 'content' => 'Hi']]);

    expect($result)->toBe([
        'content' => 'Halo',
        'usage' => ['prompt_tokens' => 10, 'completion_tokens' => 4],
        'model' => 'gpt-4o',
    ]);

    Http::assertSent(fn (Request $request) => $request->url() === 'https://api.openai.com/v1/chat/completions'
        && $request->header('Authorization') === ['Bearer sk-test-key']
        && $request['model'] === 'gpt-4o'
        && $request['temperature'] === 0.0
        && $request['response_format'] === ['type' => 'json_object']
        && ! array_key_exists('top_p', $request->data()));
});

test('openrouter and ollama use their own base urls with the same wire format', function (AiProvider $provider, string $url) {
    Http::fake([$url => Http::response(openAiReply())]);
    createDefaultAiModel(['provider' => $provider, 'base_url' => null]);

    app(AiClientInterface::class)->chat([['role' => 'user', 'content' => 'Hi']]);

    Http::assertSent(fn (Request $request) => $request->url() === $url);
})->with([
    [AiProvider::OpenRouter, 'https://openrouter.ai/api/v1/chat/completions'],
    [AiProvider::Ollama, 'http://localhost:11434/v1/chat/completions'],
]);

test('an empty openai response is an error', function () {
    Http::fake(['api.openai.com/*' => Http::response(openAiReply('   '))]);
    createDefaultAiModel();

    app(AiClientInterface::class)->chat([['role' => 'user', 'content' => 'Hi']]);
})->throws(RuntimeException::class, 'OpenAI returned an empty response.');

test('anthropic gets one merged system field and no system message', function () {
    Http::fake(['api.anthropic.com/v1/messages' => Http::response([
        'content' => [['type' => 'text', 'text' => 'Halo'], ['type' => 'tool_use'], ['type' => 'text', 'text' => ' dunia']],
        'usage' => ['input_tokens' => 5, 'output_tokens' => 2],
        'model' => 'claude-sonnet-4-5',
    ])]);
    createDefaultAiModel(['provider' => AiProvider::Anthropic, 'base_url' => null, 'top_p' => 0.9]);

    $result = app(AiClientInterface::class)->chat([
        ['role' => 'system', 'content' => 'Rule A'],
        ['role' => 'user', 'content' => 'Hi'],
        ['role' => 'system', 'content' => 'Rule B'],
    ]);

    expect($result['content'])->toBe('Halo dunia')
        ->and($result['usage'])->toBe(['input_tokens' => 5, 'output_tokens' => 2]);

    Http::assertSent(fn (Request $request) => $request->url() === 'https://api.anthropic.com/v1/messages'
        && $request->header('x-api-key') === ['sk-test-key']
        && $request->header('anthropic-version') === ['2023-06-01']
        && $request['system'] === "Rule A\n\nRule B"
        && $request['messages'] === [['role' => 'user', 'content' => 'Hi']]
        && ! array_key_exists('top_p', $request->data()));
});

test('anthropic omits the system field when there is no system message', function () {
    Http::fake(['api.anthropic.com/*' => Http::response(['content' => [['type' => 'text', 'text' => 'ok']]])]);
    createDefaultAiModel(['provider' => AiProvider::Anthropic, 'base_url' => null]);

    app(AiClientInterface::class)->chat([['role' => 'user', 'content' => 'Hi']]);

    Http::assertSent(fn (Request $request) => ! array_key_exists('system', $request->data()));
});

test('anthropic without text blocks is an error', function () {
    Http::fake(['api.anthropic.com/*' => Http::response(['content' => []])]);
    createDefaultAiModel(['provider' => AiProvider::Anthropic, 'base_url' => null]);

    app(AiClientInterface::class)->chat([['role' => 'user', 'content' => 'Hi']]);
})->throws(RuntimeException::class, 'Anthropic Claude returned an empty response.');

test('gemini maps assistant to model and sends the key as a header', function () {
    Http::fake(['generativelanguage.googleapis.com/*' => Http::response([
        'candidates' => [['content' => ['parts' => [['text' => 'Halo'], ['text' => ' dunia']]]]],
        'usageMetadata' => ['promptTokenCount' => 3],
        'modelVersion' => 'gemini-2.0-flash-001',
    ])]);
    createDefaultAiModel(['provider' => AiProvider::Gemini, 'base_url' => null, 'model' => 'gemini-2.0-flash']);

    $result = app(AiClientInterface::class)->chat([
        ['role' => 'system', 'content' => 'Rule'],
        ['role' => 'user', 'content' => 'Hi'],
        ['role' => 'assistant', 'content' => 'Hello'],
    ]);

    expect($result)->toBe([
        'content' => 'Halo dunia',
        'usage' => ['promptTokenCount' => 3],
        'model' => 'gemini-2.0-flash-001',
    ]);

    Http::assertSent(fn (Request $request) => $request->url() === 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.0-flash:generateContent'
        && $request->header('x-goog-api-key') === ['sk-test-key']
        && $request['systemInstruction'] === ['parts' => [['text' => 'Rule']]]
        && $request['contents'] === [
            ['role' => 'user', 'parts' => [['text' => 'Hi']]],
            ['role' => 'model', 'parts' => [['text' => 'Hello']]],
        ]
        && $request['generationConfig']['maxOutputTokens'] === 4000);
});

test('gemini without candidates is an error', function () {
    Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['candidates' => []])]);
    createDefaultAiModel(['provider' => AiProvider::Gemini, 'base_url' => null]);

    app(AiClientInterface::class)->chat([['role' => 'user', 'content' => 'Hi']]);
})->throws(RuntimeException::class, 'Google Gemini returned an empty response.');

test('stored max tokens are floored at 2048 on the wire', function (int $stored, int $sent) {
    Http::fake(['api.openai.com/*' => Http::response(openAiReply())]);
    createDefaultAiModel(['max_tokens' => $stored]);

    app(AiClientInterface::class)->chat([['role' => 'user', 'content' => 'Hi']]);

    Http::assertSent(fn (Request $request) => $request['max_tokens'] === $sent);
})->with([
    'stored 500' => [500, 2048],
    'stored 4000' => [4000, 4000],
]);

test('transient failures are retried until the provider recovers', function () {
    Sleep::fake();
    Http::fake(['api.openai.com/*' => Http::sequence()
        ->push(['error' => ['message' => 'rate limited']], 429)
        ->push(['error' => ['message' => 'boom']], 503)
        ->push(openAiReply('Pulih')),
    ]);
    createDefaultAiModel();

    $result = app(AiClientInterface::class)->chat([['role' => 'user', 'content' => 'Hi']]);

    expect($result['content'])->toBe('Pulih');
    Http::assertSentCount(3);
});

test('an authentication failure is not retried', function () {
    Sleep::fake();
    Http::fake(['api.openai.com/*' => Http::response(['error' => ['message' => 'bad key']], 401)]);
    createDefaultAiModel();

    expect(fn () => app(AiClientInterface::class)->chat([['role' => 'user', 'content' => 'Hi']]))
        ->toThrow(RequestException::class);

    Http::assertSentCount(1);
});

test('json strips code fences and decodes the object', function (string $content) {
    Http::fake(['api.openai.com/*' => Http::response(openAiReply($content))]);
    createDefaultAiModel();

    expect(app(AiClientInterface::class)->json([['role' => 'user', 'content' => 'Hi']]))
        ->toBe(['reply_body' => 'Halo', 'reasoning' => ['intent' => 'greeting']]);
})->with([
    'plain' => ['{"reply_body":"Halo","reasoning":{"intent":"greeting"}}'],
    'json fence' => ["```json\n{\"reply_body\":\"Halo\",\"reasoning\":{\"intent\":\"greeting\"}}\n```"],
    'bare fence' => ["```\n{\"reply_body\":\"Halo\",\"reasoning\":{\"intent\":\"greeting\"}}\n```"],
]);

test('json rejects content that is not valid json', function () {
    Http::fake(['api.openai.com/*' => Http::response(openAiReply('{"reply_body": "terpotong'))]);
    createDefaultAiModel();

    app(AiClientInterface::class)->json([['role' => 'user', 'content' => 'Hi']]);
})->throws(RuntimeException::class, 'AI provider returned invalid JSON');

test('the .env key is never present in an error that leaves the client', function () {
    Http::fake(['api.openai.com/*' => Http::response(['error' => ['message' => 'bad key']], 401)]);
    useAiApiKey('sk-super-secret');
    createDefaultAiModel();

    try {
        app(AiClientInterface::class)->chat([['role' => 'user', 'content' => 'Hi']]);
        $this->fail('Expected a RequestException.');
    } catch (RequestException $e) {
        expect($e->getMessage())->not->toContain('sk-super-secret');
    }

    Http::assertSent(fn (Request $request) => $request->header('Authorization') === ['Bearer sk-super-secret']);
});
