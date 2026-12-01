<?php

namespace App\Services\AI;

use App\DataTransferObjects\AiSettingsData;
use App\Enums\AiCenter\ResponseFormat;
use App\Enums\AiProvider;
use App\Exceptions\AiNotConfiguredException;

/**
 * Effective AI configuration, read only from config/ai.php (.env).
 *
 * Nothing is stored in the database and there is no write path (see
 * KEPUTUSAN.md G26): the owner edits .env and clears the config cache.
 */
class AiConfigurationService
{
    private const MINIMUM_MAX_TOKENS = 2048;

    public function getProvider(): AiProvider
    {
        $value = (string) config('ai.provider');

        return AiProvider::tryFrom($value) ?? throw AiNotConfiguredException::invalidProvider($value);
    }

    public function getApiKey(): ?string
    {
        return $this->getProvider()->apiKey();
    }

    public function getBaseUrl(): string
    {
        return $this->stringOrNull('ai.base_url') ?? $this->getProvider()->defaultBaseUrl();
    }

    public function getModel(): string
    {
        return $this->stringOrNull('ai.model') ?? $this->getProvider()->defaultModel();
    }

    public function getTemperature(): float
    {
        return (float) config('ai.temperature', 0.3);
    }

    public function getMaxTokens(): int
    {
        return max((int) config('ai.max_tokens', 0), self::MINIMUM_MAX_TOKENS);
    }

    public function getTimeout(): int
    {
        return (int) config('ai.timeout', 60);
    }

    public function getTopP(): ?float
    {
        return $this->floatOrNull('ai.top_p');
    }

    public function getReasoningEffort(): ?string
    {
        return $this->stringOrNull('ai.reasoning_effort');
    }

    public function getPresencePenalty(): ?float
    {
        return $this->floatOrNull('ai.presence_penalty');
    }

    public function getFrequencyPenalty(): ?float
    {
        return $this->floatOrNull('ai.frequency_penalty');
    }

    public function getResponseFormat(): string
    {
        return (ResponseFormat::tryFrom((string) config('ai.response_format')) ?? ResponseFormat::Text)->value;
    }

    public function isEnabled(): bool
    {
        return (bool) config('ai.enabled', false);
    }

    public function isConfigured(): bool
    {
        return filled($this->getApiKey());
    }

    public function toSettingsData(): AiSettingsData
    {
        return new AiSettingsData(
            provider: $this->getProvider(),
            apiKey: $this->getApiKey(),
            baseUrl: $this->getBaseUrl(),
            model: $this->getModel(),
            temperature: $this->getTemperature(),
            maxTokens: $this->getMaxTokens(),
            timeout: $this->getTimeout(),
            enabled: $this->isEnabled(),
            topP: $this->getTopP(),
            reasoningEffort: $this->getReasoningEffort(),
            presencePenalty: $this->getPresencePenalty(),
            frequencyPenalty: $this->getFrequencyPenalty(),
            responseFormat: $this->getResponseFormat(),
        );
    }

    private function stringOrNull(string $key): ?string
    {
        $value = config($key);

        return filled($value) ? (string) $value : null;
    }

    private function floatOrNull(string $key): ?float
    {
        $value = config($key);

        return filled($value) ? (float) $value : null;
    }
}
