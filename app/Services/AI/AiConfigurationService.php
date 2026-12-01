<?php

namespace App\Services\AI;

use App\DataTransferObjects\AiSettingsData;
use App\Enums\AiProvider;
use App\Models\AiModel;
use App\Models\AiSetting;

/**
 * Effective AI configuration: AiModel::default() ?? AiSetting::current().
 *
 * There is intentionally no write method. The settings page writes to
 * ai_models, the row this service reads (see KEPUTUSAN.md G19). The API key
 * is not part of that row: it comes from .env (see KEPUTUSAN.md G25).
 */
class AiConfigurationService
{
    private const MINIMUM_MAX_TOKENS = 2048;

    private bool $loaded = false;

    private AiModel|AiSetting|null $setting = null;

    public function reload(): void
    {
        $this->loaded = false;
        $this->setting = null;
    }

    public function getProvider(): AiProvider
    {
        return $this->setting()?->provider ?? AiProvider::OpenAi;
    }

    /**
     * The key of the active provider, read from .env only.
     */
    public function getApiKey(): ?string
    {
        return $this->getProvider()->apiKey();
    }

    public function getBaseUrl(): string
    {
        return $this->setting()?->base_url ?: $this->getProvider()->defaultBaseUrl();
    }

    public function getModel(): string
    {
        return $this->setting()?->model ?: $this->getProvider()->defaultModel();
    }

    public function getTemperature(): float
    {
        return (float) ($this->setting()?->temperature ?? 0.3);
    }

    public function getMaxTokens(): int
    {
        return max((int) ($this->setting()?->max_tokens ?? 0), self::MINIMUM_MAX_TOKENS);
    }

    public function getTimeout(): int
    {
        return (int) ($this->setting()?->timeout ?? 60);
    }

    public function getTopP(): ?float
    {
        $setting = $this->setting();

        return $setting instanceof AiModel ? $setting->top_p : null;
    }

    public function getReasoningEffort(): ?string
    {
        $setting = $this->setting();

        return $setting instanceof AiModel ? $setting->reasoning_effort : null;
    }

    public function getPresencePenalty(): ?float
    {
        $setting = $this->setting();

        return $setting instanceof AiModel ? $setting->presence_penalty : null;
    }

    public function getFrequencyPenalty(): ?float
    {
        $setting = $this->setting();

        return $setting instanceof AiModel ? $setting->frequency_penalty : null;
    }

    public function getResponseFormat(): ?string
    {
        $setting = $this->setting();

        return $setting instanceof AiModel ? $setting->response_format?->value : null;
    }

    public function isEnabled(): bool
    {
        return (bool) ($this->setting()?->enabled ?? false);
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

    private function setting(): AiModel|AiSetting|null
    {
        if (! $this->loaded) {
            $this->setting = AiModel::default() ?? AiSetting::current();
            $this->loaded = true;
        }

        return $this->setting;
    }
}
