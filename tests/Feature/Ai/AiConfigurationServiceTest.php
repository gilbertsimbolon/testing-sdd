<?php

use App\Enums\AiProvider;
use App\Models\AiModel;
use App\Models\AiSetting;
use App\Services\AI\AiConfigurationService;

test('a default ai model wins over the legacy ai setting', function () {
    AiSetting::create(['provider' => AiProvider::Gemini, 'enabled' => true]);
    createDefaultAiModel(['provider' => AiProvider::Anthropic]);

    expect((new AiConfigurationService)->getProvider())->toBe(AiProvider::Anthropic);
});

test('the legacy ai setting is the fallback when no model is the default', function () {
    AiModel::create(['name' => 'Not default', 'is_default' => false]);
    AiSetting::create(['provider' => AiProvider::Gemini, 'enabled' => true, 'temperature' => 0.7]);

    $configuration = new AiConfigurationService;

    expect($configuration->getProvider())->toBe(AiProvider::Gemini)
        ->and($configuration->isEnabled())->toBeTrue()
        ->and($configuration->getTemperature())->toBe(0.7);
});

test('the default model is used even when it is disabled', function () {
    useAiApiKey('sk-test-key');
    createDefaultAiModel(['enabled' => false]);

    $configuration = new AiConfigurationService;

    expect($configuration->isEnabled())->toBeFalse()
        ->and($configuration->getApiKey())->toBe('sk-test-key');
});

test('without any row the service falls back to safe defaults', function () {
    useAiApiKey(null);

    $configuration = new AiConfigurationService;

    expect($configuration->getProvider())->toBe(AiProvider::OpenAi)
        ->and($configuration->getBaseUrl())->toBe('https://api.openai.com/v1')
        ->and($configuration->getModel())->toBe('gpt-4o')
        ->and($configuration->getTemperature())->toBe(0.3)
        ->and($configuration->getTimeout())->toBe(60)
        ->and($configuration->getMaxTokens())->toBe(2048)
        ->and($configuration->isEnabled())->toBeFalse()
        ->and($configuration->isConfigured())->toBeFalse();
});

test('blank base url and model fall back to the provider defaults', function () {
    createDefaultAiModel(['provider' => AiProvider::Anthropic, 'base_url' => null, 'model' => null]);

    $configuration = new AiConfigurationService;

    expect($configuration->getBaseUrl())->toBe('https://api.anthropic.com')
        ->and($configuration->getModel())->toBe('claude-sonnet-4-5');
});

test('max tokens never drops below the 2048 floor', function (int $stored, int $effective) {
    createDefaultAiModel(['max_tokens' => $stored]);

    expect((new AiConfigurationService)->getMaxTokens())->toBe($effective);
})->with([
    'below the floor' => [500, 2048],
    'at the floor' => [2048, 2048],
    'above the floor' => [4000, 4000],
]);

test('sampling options are only read from an ai model', function () {
    createDefaultAiModel([
        'top_p' => 0.9,
        'reasoning_effort' => 'low',
        'presence_penalty' => 0.5,
        'frequency_penalty' => -0.5,
        'response_format' => 'json',
    ]);

    $fromModel = (new AiConfigurationService)->toSettingsData();

    expect($fromModel->topP)->toBe(0.9)
        ->and($fromModel->reasoningEffort)->toBe('low')
        ->and($fromModel->presencePenalty)->toBe(0.5)
        ->and($fromModel->frequencyPenalty)->toBe(-0.5)
        ->and($fromModel->responseFormat)->toBe('json');

    AiModel::query()->delete();
    AiSetting::create(['enabled' => true]);

    $fromLegacy = (new AiConfigurationService)->toSettingsData();

    expect($fromLegacy->topP)->toBeNull()
        ->and($fromLegacy->reasoningEffort)->toBeNull()
        ->and($fromLegacy->responseFormat)->toBeNull();
});

test('the configuration is read once until it is reloaded', function () {
    $model = createDefaultAiModel(['model' => 'gpt-4o']);
    $configuration = new AiConfigurationService;

    expect($configuration->getModel())->toBe('gpt-4o');

    $model->update(['model' => 'gpt-4o-mini']);

    expect($configuration->getModel())->toBe('gpt-4o');

    $configuration->reload();

    expect($configuration->getModel())->toBe('gpt-4o-mini');
});

test('the api key is the one in .env for the active provider, never from the database', function () {
    config([
        'ai.providers.openai.api_key' => 'sk-openai',
        'ai.providers.anthropic.api_key' => 'sk-anthropic',
        'ai.providers.gemini.api_key' => null,
    ]);
    $model = createDefaultAiModel(['provider' => AiProvider::Anthropic]);

    $configuration = new AiConfigurationService;

    expect($configuration->getApiKey())->toBe('sk-anthropic')
        ->and($configuration->isConfigured())->toBeTrue()
        ->and($configuration->toSettingsData()->apiKey)->toBe('sk-anthropic');

    $model->update(['provider' => AiProvider::Gemini]);
    $configuration->reload();

    expect($configuration->getApiKey())->toBeNull()
        ->and($configuration->isConfigured())->toBeFalse();
});

test('an empty .env value counts as a missing key', function () {
    config(['ai.providers.openai.api_key' => '']);
    createDefaultAiModel();

    expect((new AiConfigurationService)->isConfigured())->toBeFalse();
});
