<?php

namespace App\Services\AI;

use App\DataTransferObjects\AiConnectionTestResult;
use App\DataTransferObjects\AiSettingsData;
use App\Exceptions\AiNotConfiguredException;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class AiClientService implements AiClientInterface
{
    public function __construct(
        private AiConfigurationService $configuration,
        private AiProviderFactory $factory,
    ) {}

    public function chat(array $messages): array
    {
        if (! $this->configuration->isEnabled()) {
            throw AiNotConfiguredException::disabled();
        }

        if (! $this->configuration->isConfigured()) {
            throw AiNotConfiguredException::missingApiKey($this->configuration->getProvider());
        }

        try {
            return $this->factory
                ->make($this->configuration->getProvider())
                ->chat($messages, $this->configuration->toSettingsData())
                ->toArray();
        } catch (Throwable $e) {
            Log::error('AI request failed', [
                'provider' => $this->configuration->getProvider()->value,
                'message' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    public function json(array $messages): array
    {
        $content = $this->cleanJson($this->chat($messages)['content']);

        $decoded = json_decode($content, true);

        if (json_last_error() !== JSON_ERROR_NONE || ! is_array($decoded)) {
            $error = json_last_error() !== JSON_ERROR_NONE ? json_last_error_msg() : 'response is not a JSON object or array';

            Log::error('AI provider returned invalid JSON', ['message' => $error]);

            throw new RuntimeException('AI provider returned invalid JSON: '.$error);
        }

        return $decoded;
    }

    public function testConnection(AiSettingsData $settings): AiConnectionTestResult
    {
        return $this->factory->make($settings->provider)->testConnection($settings);
    }

    private function cleanJson(string $content): string
    {
        $content = trim($content);
        $content = preg_replace('/^```(?:json)?\s*/i', '', $content) ?? $content;
        $content = preg_replace('/\s*```$/', '', $content) ?? $content;

        return trim($content);
    }
}
