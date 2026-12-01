<?php

namespace App\Services\AI\Adapters;

use App\DataTransferObjects\AiChatResponse;
use App\DataTransferObjects\AiConnectionTestResult;
use App\DataTransferObjects\AiSettingsData;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

abstract class OpenAiCompatibleAdapter extends AbstractAiProviderAdapter
{
    public function chat(array $messages, AiSettingsData $settings): AiChatResponse
    {
        Log::info('AI request', ['provider' => $settings->provider->value, 'model' => $settings->model]);

        $response = $this->client($settings)
            ->withToken((string) $settings->apiKey)
            ->retry(3, 1000, fn (Throwable $e): bool => $this->retryTransientOnly($e))
            ->post('/chat/completions', $this->payload($messages, $settings))
            ->throw();

        $content = $response->json('choices.0.message.content');

        if (! is_string($content) || trim($content) === '') {
            throw new RuntimeException($settings->provider->label().' returned an empty response.');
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
        return $this->probe(fn () => $this->client($settings)
            ->withToken((string) $settings->apiKey)
            ->get($this->connectionTestPath()));
    }

    protected function connectionTestPath(): string
    {
        return '/models';
    }

    /**
     * @param  array<int, array{role: string, content: string}>  $messages
     * @return array<string, mixed>
     */
    private function payload(array $messages, AiSettingsData $settings): array
    {
        $payload = $this->withoutNulls([
            'model' => $settings->model,
            'messages' => $messages,
            'temperature' => $settings->temperature,
            'max_tokens' => $settings->maxTokens,
            'top_p' => $settings->topP,
            'reasoning_effort' => $settings->reasoningEffort,
            'presence_penalty' => $settings->presencePenalty,
            'frequency_penalty' => $settings->frequencyPenalty,
        ]);

        if ($settings->responseFormat === 'json') {
            $payload['response_format'] = ['type' => 'json_object'];
        }

        return $payload;
    }
}
