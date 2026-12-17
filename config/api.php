<?php

return [
    'pagination' => [
        'default_limit' => 20,
        'max_limit' => 100,
    ],
    'rate_limits' => [
        'api' => (int) env('API_RATE_LIMIT_PER_MINUTE', 120),
        'auth' => (int) env('AUTH_RATE_LIMIT_PER_MINUTE', 20),
        'search' => (int) env('SEARCH_RATE_LIMIT_PER_MINUTE', 60),
        'heavy' => (int) env('HEAVY_RATE_LIMIT_PER_MINUTE', 10),
    ],
    'system_settings_cache_ttl' => (int) env('SYSTEM_SETTINGS_CACHE_TTL', 300),
];
