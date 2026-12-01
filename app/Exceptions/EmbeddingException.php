<?php

namespace App\Exceptions;

use RuntimeException;

class EmbeddingException extends RuntimeException
{
    public static function notConfigured(): self
    {
        return new self('No OpenAI-compatible AI provider is configured, so embeddings cannot be generated.');
    }

    public static function providerFailure(string $detail): self
    {
        return new self('Embedding provider request failed: '.$detail);
    }

    public static function malformedResponse(): self
    {
        return new self('Embedding provider returned a response without a usable vector.');
    }
}
