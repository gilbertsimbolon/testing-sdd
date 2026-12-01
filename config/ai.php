<?php

return [

    /*
    | The AI API key of each provider lives ONLY in .env: it is never stored in
    | the database and cannot be changed from the UI. Provider, model and the
    | other parameters live in the database (ai_models).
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
