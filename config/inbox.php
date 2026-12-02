<?php

return [

    /*
    | Live updates of the Conversations page through Server-Sent Events. The stream keeps one PHP request open for
    | about 25 seconds at a time, so it needs a server with several workers (nginx or Apache with PHP-FPM, Laragon,
    | XAMPP). PHP's built-in server (`php artisan serve`) handles one request at a time and would freeze, so the page
    | falls back to polling there. Set INBOX_STREAM=false to always poll.
    */
    'stream' => (bool) env('INBOX_STREAM', true),

    'stream_seconds' => (int) env('INBOX_STREAM_SECONDS', 25),

    'stream_tick_seconds' => (int) env('INBOX_STREAM_TICK_SECONDS', 4),

];
