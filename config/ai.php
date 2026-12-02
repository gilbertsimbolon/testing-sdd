<?php

return [

    /*
    | AI is connected from .env, like GoHighLevel: only the six AI_* variables
    | below. Nothing is stored in the database and there is no settings page;
    | after a change run `php artisan config:clear` and restart queue workers.
    | The values without env() are fixed and not meant to be configured.
    */

    // gemini | openai | openrouter | anthropic | ollama
    'provider' => env('AI_PROVIDER', 'gemini'),

    // One key, for the provider above (never committed, never rendered or logged).
    'api_key' => env('AI_API_KEY'),

    // Empty = the provider default (AiProvider::defaultBaseUrl() / defaultModel()).
    'base_url' => env('AI_BASE_URL'),
    'model' => env('AI_MODEL'),

    'temperature' => (float) env('AI_TEMPERATURE', 0.3),
    'max_tokens' => (int) env('AI_MAX_TOKENS', 2048),

    // Fixed values (no .env variable).
    'enabled' => true,
    'timeout' => 60,
    'top_p' => null,
    'reasoning_effort' => null,
    'presence_penalty' => null,
    'frequency_penalty' => null,
    'response_format' => 'text',

    'embeddings' => [
        'enabled' => false,
        'model' => 'text-embedding-3-small',
        'batch_size' => 96,
    ],

    'analysis' => ['enabled' => false],

    'kb' => [
        'semantic_retrieval' => false,
        'semantic_weight' => 0.65,
        'keyword_weight' => 0.35,
        'min_combined_score' => 0.15,
        'product_match_boost' => 0.10,
    ],

];
