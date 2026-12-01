<?php

namespace App\Services\AI;

use App\DataTransferObjects\AiConnectionTestResult;
use App\DataTransferObjects\AiSettingsData;

interface AiClientInterface
{
    /**
     * @param  array<int, array{role: string, content: string}>  $messages
     * @return array{content: string, usage: array<string, mixed>, model: ?string}
     */
    public function chat(array $messages): array;

    /**
     * @param  array<int, array{role: string, content: string}>  $messages
     * @return array<string, mixed>
     */
    public function json(array $messages): array;

    public function testConnection(AiSettingsData $settings): AiConnectionTestResult;
}
