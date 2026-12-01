<?php

use App\Enums\AiProvider;
use App\Exceptions\AiNotConfiguredException;
use App\Services\AI\AiConfigurationService;

test('the configuration is read from config/ai.php', function () {
    useAiApiKey('sk-env');
    configureAi([
        'provider' => AiProvider::Anthropic,
        'model' => 'claude-opus-4',
        'base_url' => 'https://proxy.example.com',
        'temperature' => 0.7,
        'max_tokens' => 4000,
        'timeout' => 30,
        'top_p' => '0.9',
        'reasoning_effort' => 'low',
        'presence_penalty' => '0.5',
        'frequency_penalty' => '-0.5',
        'response_format' => 'json',
    ]);

    $settings = (new AiConfigurationService)->toSettingsData();

    expect($settings->provider)->toBe(AiProvider::Anthropic)
        ->and($settings->apiKey)->toBe('sk-env')
        ->and($settings->baseUrl)->toBe('https://proxy.example.com')
        ->and($settings->model)->toBe('claude-opus-4')
        ->and($settings->temperature)->toBe(0.7)
        ->and($settings->maxTokens)->toBe(4000)
        ->and($settings->timeout)->toBe(30)
        ->and($settings->topP)->toBe(0.9)
        ->and($settings->reasoningEffort)->toBe('low')
        ->and($settings->presencePenalty)->toBe(0.5)
        ->and($settings->frequencyPenalty)->toBe(-0.5)
        ->and($settings->responseFormat)->toBe('json')
        ->and($settings->enabled)->toBeTrue();
});

test('blank model and base url fall back to the provider defaults', function (AiProvider $provider, string $baseUrl, string $model) {
    configureAi(['provider' => $provider, 'model' => '', 'base_url' => null]);

    $configuration = new AiConfigurationService;

    expect($configuration->getBaseUrl())->toBe($baseUrl)->and($configuration->getModel())->toBe($model);
})->with([
    [AiProvider::OpenAi, 'https://api.openai.com/v1', 'gpt-4o'],
    [AiProvider::OpenRouter, 'https://openrouter.ai/api/v1', 'openai/gpt-4o'],
    [AiProvider::Anthropic, 'https://api.anthropic.com', 'claude-sonnet-4-5'],
    [AiProvider::Gemini, 'https://generativelanguage.googleapis.com/v1beta', 'gemini-2.0-flash'],
    [AiProvider::Ollama, 'http://localhost:11434/v1', 'llama3.1'],
]);

test('optional sampling options are null when they are blank', function () {
    configureAi(['top_p' => '', 'reasoning_effort' => '', 'presence_penalty' => null, 'frequency_penalty' => null]);

    $settings = (new AiConfigurationService)->toSettingsData();

    expect($settings->topP)->toBeNull()
        ->and($settings->reasoningEffort)->toBeNull()
        ->and($settings->presencePenalty)->toBeNull()
        ->and($settings->frequencyPenalty)->toBeNull();
});

test('max tokens never drops below the 2048 floor', function (int $configured, int $effective) {
    configureAi(['max_tokens' => $configured]);

    expect((new AiConfigurationService)->getMaxTokens())->toBe($effective);
})->with([
    'below the floor' => [500, 2048],
    'unset' => [0, 2048],
    'at the floor' => [2048, 2048],
    'above the floor' => [4000, 4000],
]);

test('an unknown response format means text', function () {
    configureAi(['response_format' => 'xml']);

    expect((new AiConfigurationService)->getResponseFormat())->toBe('text');
});

test('the api key is the one of the active provider only', function () {
    config([
        'ai.providers.openai.api_key' => 'sk-openai',
        'ai.providers.anthropic.api_key' => 'sk-anthropic',
        'ai.providers.gemini.api_key' => null,
    ]);
    $configuration = new AiConfigurationService;

    configureAi(['provider' => AiProvider::Anthropic]);
    expect($configuration->getApiKey())->toBe('sk-anthropic')->and($configuration->isConfigured())->toBeTrue();

    configureAi(['provider' => AiProvider::Gemini]);
    expect($configuration->getApiKey())->toBeNull()->and($configuration->isConfigured())->toBeFalse();
});

test('an empty key in .env counts as missing', function () {
    useAiApiKey('');
    configureAi();

    expect((new AiConfigurationService)->isConfigured())->toBeFalse();
});

test('the enabled flag follows AI_ENABLED', function (bool $enabled) {
    configureAi(['enabled' => $enabled]);

    expect((new AiConfigurationService)->isEnabled())->toBe($enabled);
})->with([true, false]);

test('an unsupported provider is reported with the supported ones', function () {
    configureAi(['provider' => 'anthropc']);

    (new AiConfigurationService)->getProvider();
})->throws(AiNotConfiguredException::class, "AI_PROVIDER 'anthropc' is not supported. Use one of: openai, openrouter, anthropic, gemini, ollama.");
