<?php

namespace App\DataTransferObjects;

use App\Enums\AiProvider;

final readonly class AiSettingsData
{
    public function __construct(
        public AiProvider $provider,
        public ?string $apiKey,
        public string $baseUrl,
        public string $model,
        public float $temperature,
        public int $maxTokens,
        public int $timeout,
        public bool $enabled,
        public ?float $topP = null,
        public ?string $reasoningEffort = null,
        public ?float $presencePenalty = null,
        public ?float $frequencyPenalty = null,
        public ?string $responseFormat = null,
    ) {}
}
