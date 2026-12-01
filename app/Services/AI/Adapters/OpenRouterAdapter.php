<?php

namespace App\Services\AI\Adapters;

class OpenRouterAdapter extends OpenAiCompatibleAdapter
{
    /**
     * /models is public on OpenRouter and would not validate the key.
     */
    protected function connectionTestPath(): string
    {
        return '/auth/key';
    }
}
