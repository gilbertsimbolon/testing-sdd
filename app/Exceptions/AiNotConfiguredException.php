<?php

namespace App\Exceptions;

use App\Enums\AiProvider;
use RuntimeException;

class AiNotConfiguredException extends RuntimeException
{
    public static function disabled(): self
    {
        return new self('AI is not enabled. An administrator must enable it in Settings > AI Configuration.');
    }

    public static function missingApiKey(AiProvider $provider): self
    {
        return new self("AI provider API key is not configured. Set {$provider->apiKeyEnvVariable()} in the server .env file.");
    }
}
