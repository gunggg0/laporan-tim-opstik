<?php

return [

    /*
    |--------------------------------------------------------------------------
    | AI Description Driver
    |--------------------------------------------------------------------------
    |
    | Supported drivers:
    | - "auto": Try local Ollama HTTP API first with a short timeout, then
    |   seamlessly fall back to the built-in PHP Local Semantic Recommender.
    | - "ollama": Prefer Ollama HTTP API (still falls back safely if down).
    | - "local": Use only the built-in PHP Local Semantic Recommender +
    |   privacy-isolated Historical Matcher (zero external HTTP calls).
    |
    */

    'driver' => env('AI_DRIVER', 'auto'),

    /*
    |--------------------------------------------------------------------------
    | Local Ollama Configuration
    |--------------------------------------------------------------------------
    |
    | 100% self-hosted local inference via Ollama running on Ubuntu Server
    | or workstation (default http://127.0.0.1:11434). Keep timeouts short
    | so the UI never blocks when Ollama is stopped or not installed.
    |
    */

    'ollama' => [
        'url' => env('OLLAMA_URL', 'http://127.0.0.1:11434'),
        'model' => env('OLLAMA_MODEL', 'qwen2.5:3b'),
        'timeout' => (float) env('OLLAMA_TIMEOUT', 4.0),
        'connect_timeout' => (float) env('OLLAMA_CONNECT_TIMEOUT', 1.5),
        'temperature' => (float) env('OLLAMA_TEMPERATURE', 0.4),
    ],

    /*
    |--------------------------------------------------------------------------
    | Suggestion & Historical Matching Settings
    |--------------------------------------------------------------------------
    */

    'suggestions_count' => 4,

    'history' => [
        'enabled' => (bool) env('AI_HISTORY_ENABLED', true),
        'scan_limit' => (int) env('AI_HISTORY_SCAN_LIMIT', 100),
        'min_score' => (float) env('AI_HISTORY_MIN_SCORE', 0.22),
    ],

];
