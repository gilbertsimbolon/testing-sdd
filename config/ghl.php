<?php

return [

    'base_url' => env('GHL_BASE_URL', 'https://services.leadconnectorhq.com'),

    'api_key' => env('GHL_API_KEY'),

    'location_id' => env('GHL_LOCATION_ID'),

    'conversation_provider_id' => env('GHL_CONVERSATION_PROVIDER_ID'),

    // Version header for Contacts & Payments endpoints.
    'version' => env('GHL_API_VERSION', '2021-07-28'),

    // Version header for Conversations/Messages endpoints.
    'conversations_version' => env('GHL_CONVERSATIONS_API_VERSION', '2021-07-28'),

    // Must stay well below PHP max_execution_time (30 seconds).
    'timeout' => (int) env('GHL_TIMEOUT', 10),

    'connect_timeout' => (int) env('GHL_CONNECT_TIMEOUT', 5),

    'retry_times' => (int) env('GHL_RETRY_TIMES', 2),

    'retry_delay_ms' => (int) env('GHL_RETRY_DELAY_MS', 500),

    // Only set to false for development behind an intercepting proxy.
    'verify_ssl' => (bool) env('GHL_VERIFY_SSL', true),

];
