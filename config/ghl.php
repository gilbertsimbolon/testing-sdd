<?php

/*
| Every key below is read from the GHL_* variables of .env (see .env.example).
| The defaults match .env.example, so a .env copied from it works as is.
| GHL_RETRY_DELAY_MS and GHL_VERIFY_SSL are optional and not listed in
| .env.example; they only exist to tune retries or to debug behind a proxy.
*/

return [

    'base_url' => env('GHL_BASE_URL', 'https://services.leadconnectorhq.com'),

    // Private Integration token, sent as a Bearer token. Never rendered or logged.
    'api_key' => env('GHL_API_KEY'),

    'location_id' => env('GHL_LOCATION_ID'),

    // Required to send to a channel that GHL labels "Custom".
    'conversation_provider_id' => env('GHL_CONVERSATION_PROVIDER_ID'),

    // Version header for Contacts & Payments endpoints.
    'version' => env('GHL_API_VERSION', '2021-07-28'),

    // Version header for Conversations/Messages endpoints. GHL currently only
    // accepts 2021-04-15 here, not the 2021-07-28 used above (.env.example).
    'conversations_version' => env('GHL_CONVERSATIONS_API_VERSION', '2021-04-15'),

    // Must stay well below PHP max_execution_time (30 seconds).
    'timeout' => (int) env('GHL_TIMEOUT', 10),

    'connect_timeout' => (int) env('GHL_CONNECT_TIMEOUT', 5),

    'retry_times' => (int) env('GHL_RETRY_TIMES', 2),

    // Optional (not in .env.example).
    'retry_delay_ms' => (int) env('GHL_RETRY_DELAY_MS', 500),

    // Optional (not in .env.example). Only false for development behind an intercepting proxy.
    'verify_ssl' => (bool) env('GHL_VERIFY_SSL', true),

];
