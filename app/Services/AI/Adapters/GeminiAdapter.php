<?php

namespace App\Services\AI\Adapters;

use App\DataTransferObjects\AiChatResponse;
use App\DataTransferObjects\AiConnectionTestResult;
use App\DataTransferObjects\AiSettingsData;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class GeminiAdapter extends AbstractAiProviderAdapter
{
    public function chat(array $messages, AiSettingsData $settings): AiChatResponse
    {
        Log::info('AI request', ['provider' => $settings->provider->value, 'model' => $settings->model]);

        $system = collect($messages)
            ->where('role', 'system')
            ->pluck('content')
            ->implode("\n\n");

        $contents = collect($messages)
            ->reject(fn (array $message): bool => $message['role'] === 'system')
            ->map(fn (array $message): array => [
                'role' => $message['role'] === 'assistant' ? 'model' : 'user',
                'parts' => [['text' => $message['content']]],
            ])
            ->values()
            ->all();

        $payload = [
            'contents' => $contents,
            'generationConfig' => [
                'temperature' => $settings->temperature,
                'maxOutputTokens' => $settings->maxTokens,
            ],
        ];

        if ($system !== '') {
            $payload['systemInstruction'] = ['parts' => [['text' => $system]]];
        }

        $response = $this->authenticated($settings)
            ->retry(3, 1000, fn (Throwable $e): bool => $this->retryTransientOnly($e))
            ->post('/models/'.$settings->model.':generateContent', $payload)
            ->throw();

        $content = collect($response->json('candidates.0.content.parts') ?? [])
            ->pluck('text')
            ->filter(fn (mixed $text): bool => is_string($text))
            ->implode('');

        if (trim($content) === '') {
            throw new RuntimeException('Google Gemini returned an empty response.');
        }

        $usage = $response->json('usageMetadata') ?? [];

        Log::info('AI response', [
            'provider' => $settings->provider->value,
            'model' => $settings->model,
            'usage' => $usage,
        ]);

        return new AiChatResponse(trim($content), $usage, $response->json('modelVersion'));
    }

    public function testConnection(AiSettingsData $settings): AiConnectionTestResult
    {
        return $this->probe(fn () => $this->authenticated($settings)->get('/models'));
    }

    private function authenticated(AiSettingsData $settings): PendingRequest
    {
        return $this->client($settings)->withHeaders(['x-goog-api-key' => (string) $settings->apiKey]);
    }
}
