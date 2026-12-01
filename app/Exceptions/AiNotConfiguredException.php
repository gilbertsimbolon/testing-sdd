<?php

namespace App\Exceptions;

use App\Enums\AiProvider;
use RuntimeException;

class AiNotConfiguredException extends RuntimeException
{
    public static function disabled(): self
    {
        return new self('AI is not enabled. Set AI_ENABLED=true in the server .env file.');
    }

    public static function invalidProvider(string $value): self
    {
        $supported = implode(', ', array_map(fn (AiProvider $provider): string => $provider->value, AiProvider::cases()));

        return new self("AI_PROVIDER '{$value}' is not supported. Use one of: {$supported}.");
    }

    public static function missingApiKey(AiProvider $provider): self
    {
        return new self("AI provider API key is not configured. Set {$provider->apiKeyEnvVariable()} in the server .env file.");
    }
}
