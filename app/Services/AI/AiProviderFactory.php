<?php

namespace App\Services\AI;

use App\Enums\AiProvider;
use App\Services\AI\Adapters\AnthropicAdapter;
use App\Services\AI\Adapters\GeminiAdapter;
use App\Services\AI\Adapters\OllamaAdapter;
use App\Services\AI\Adapters\OpenAiAdapter;
use App\Services\AI\Adapters\OpenRouterAdapter;

class AiProviderFactory
{
    public function make(AiProvider $provider): AiProviderAdapterInterface
    {
        $adapter = match ($provider) {
            AiProvider::OpenAi => OpenAiAdapter::class,
            AiProvider::OpenRouter => OpenRouterAdapter::class,
            AiProvider::Anthropic => AnthropicAdapter::class,
            AiProvider::Gemini => GeminiAdapter::class,
            AiProvider::Ollama => OllamaAdapter::class,
        };

        return app($adapter);
    }
}
