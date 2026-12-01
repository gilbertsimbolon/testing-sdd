<?php

namespace App\Services\AI\Adapters;

use App\DataTransferObjects\AiChatResponse;
use App\DataTransferObjects\AiConnectionTestResult;
use App\DataTransferObjects\AiSettingsData;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class AnthropicAdapter extends AbstractAiProviderAdapter
{
    private const API_VERSION = '2023-06-01';

    public function chat(array $messages, AiSettingsData $settings): AiChatResponse
    {
        Log::info('AI request', ['provider' => $settings->provider->value, 'model' => $settings->model]);

        $system = collect($messages)
            ->where('role', 'system')
            ->pluck('content')
            ->implode("\n\n");

        $conversation = collect($messages)
            ->reject(fn (array $message): bool => $message['role'] === 'system')
            ->values()
            ->all();

        $response = $this->authenticated($settings)
            ->retry(3, 1000, fn (Throwable $e): bool => $this->retryTransientOnly($e))
            ->post('/v1/messages', $this->withoutNulls([
                'model' => $settings->model,
                'messages' => $conversation,
                'system' => $system === '' ? null : $system,
                'temperature' => $settings->temperature,
                'max_tokens' => $settings->maxTokens,
            ]))
            ->throw();

        $content = collect($response->json('content') ?? [])
            ->where('type', 'text')
            ->pluck('text')
            ->implode('');

        if (trim($content) === '') {
            throw new RuntimeException('Anthropic Claude returned an empty response.');
        }

        $usage = $response->json('usage') ?? [];

        Log::info('AI response', [
            'provider' => $settings->provider->value,
            'model' => $settings->model,
            'usage' => $usage,
        ]);

        return new AiChatResponse(trim($content), $usage, $response->json('model'));
    }

    public function testConnection(AiSettingsData $settings): AiConnectionTestResult
    {
        return $this->probe(fn () => $this->authenticated($settings)->get('/v1/models'));
    }

    private function authenticated(AiSettingsData $settings): PendingRequest
    {
        return $this->client($settings)->withHeaders([
            'x-api-key' => (string) $settings->apiKey,
            'anthropic-version' => self::API_VERSION,
        ]);
    }
}
