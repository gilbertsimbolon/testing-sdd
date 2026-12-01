<?php

return [

    /*
    | All AI settings live in .env. Nothing is stored in the database and there
    | is no settings page: change a value here (or in .env), then run
    | `php artisan config:clear` and restart queue workers.
    */

    'enabled' => (bool) env('AI_ENABLED', true),

    // openai | openrouter | anthropic | gemini | ollama
    'provider' => env('AI_PROVIDER', 'openai'),

    // Empty = the provider default (AiProvider::defaultModel() / defaultBaseUrl()).
    'model' => env('AI_MODEL'),
    'base_url' => env('AI_BASE_URL'),

    'temperature' => (float) env('AI_TEMPERATURE', 0.3),
    'max_tokens' => (int) env('AI_MAX_TOKENS', 2048),
    'timeout' => (int) env('AI_TIMEOUT', 60),
    'top_p' => env('AI_TOP_P'),
    'reasoning_effort' => env('AI_REASONING_EFFORT'),
    'presence_penalty' => env('AI_PRESENCE_PENALTY'),
    'frequency_penalty' => env('AI_FREQUENCY_PENALTY'),

    // text | json
    'response_format' => env('AI_RESPONSE_FORMAT', 'text'),

    /*
    | One API key per provider; only the key of the active provider is used.
    */

    'providers' => [
        'openai' => ['api_key' => env('OPENAI_API_KEY')],
        'openrouter' => ['api_key' => env('OPENROUTER_API_KEY')],
        'anthropic' => ['api_key' => env('ANTHROPIC_API_KEY')],
        'gemini' => ['api_key' => env('GEMINI_API_KEY')],
        'ollama' => ['api_key' => env('OLLAMA_API_KEY')],
    ],

    'embeddings' => [
        'enabled' => (bool) env('AI_EMBEDDINGS_ENABLED', true),
        'model' => env('AI_EMBEDDINGS_MODEL', 'text-embedding-3-small'),
        'batch_size' => (int) env('AI_EMBEDDINGS_BATCH_SIZE', 96),
    ],

    'analysis' => [
        'enabled' => (bool) env('AI_CASE_ANALYSIS_ENABLED', false),
    ],

    'kb' => [
        'semantic_retrieval' => (bool) env('AI_KB_SEMANTIC_RETRIEVAL', false),
        'semantic_weight' => (float) env('AI_KB_SEMANTIC_WEIGHT', 0.65),
        'keyword_weight' => (float) env('AI_KB_KEYWORD_WEIGHT', 0.35),
        'min_combined_score' => (float) env('AI_KB_MIN_COMBINED_SCORE', 0.15),
        'product_match_boost' => (float) env('AI_KB_PRODUCT_MATCH_BOOST', 0.10),
    ],

];
