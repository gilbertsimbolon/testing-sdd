<?php

use App\Services\AI\AiClientInterface;
use Mockery\MockInterface;

test('ai:check reports the settings and a working provider without printing the key', function () {
    useAiApiKey('sk-secret-value');
    configureAi(['provider' => 'gemini', 'model' => 'gemini-flash-latest']);

    $this->mock(AiClientInterface::class, fn (MockInterface $ai) => $ai->shouldReceive('chat')->once()->andReturn(['content' => 'OK', 'usage' => [], 'model' => null]));

    $this->artisan('ai:check')
        ->expectsOutputToContain('gemini-flash-latest')
        ->expectsOutputToContain('terisi')
        ->expectsOutputToContain('OK: the provider answered')
        ->doesntExpectOutputToContain('sk-secret-value')
        ->assertSuccessful();
});

test('ai:check fails and names AI_API_KEY when the key is empty', function () {
    useAiApiKey(null);
    configureAi(['provider' => 'gemini']);

    $this->artisan('ai:check')
        ->expectsOutputToContain('kosong')
        ->expectsOutputToContain('AI_API_KEY')
        ->assertFailed();
});

test('ai:check fails when the provider rejects the request', function () {
    useAiApiKey('sk-secret-value');
    configureAi();

    $this->mock(AiClientInterface::class, fn (MockInterface $ai) => $ai->shouldReceive('chat')->once()->andThrow(new RuntimeException('401 unauthorized')));

    $this->artisan('ai:check')->expectsOutputToContain('did not answer')->doesntExpectOutputToContain('sk-secret-value')->assertFailed();
});
