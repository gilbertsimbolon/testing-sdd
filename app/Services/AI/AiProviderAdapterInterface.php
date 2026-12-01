<?php

namespace App\Services\AI;

use App\DataTransferObjects\AiChatResponse;
use App\DataTransferObjects\AiSettingsData;

interface AiProviderAdapterInterface
{
    /**
     * @param  array<int, array{role: string, content: string}>  $messages
     */
    public function chat(array $messages, AiSettingsData $settings): AiChatResponse;
}
