<?php

return [
    'issuer' => env('JWT_ISSUER', 'filmhelper-api'),
    'audience' => env('JWT_AUDIENCE', 'filmhelper-mobile'),
    'access_ttl' => (int) env('JWT_ACCESS_TTL', 900),
    'refresh_ttl' => (int) env('JWT_REFRESH_TTL', 2592000),
    'session_absolute_ttl' => (int) env('JWT_SESSION_ABSOLUTE_TTL', 7776000),
    'leeway' => (int) env('JWT_LEEWAY', 30),
    'reuse_grace' => (int) env('JWT_REUSE_GRACE', 10),
    'signing_key' => [
        'kid' => env('JWT_SIGNING_KEY_ID'),
        'secret' => env('JWT_SIGNING_SECRET_KEY'),
    ],
    'verification_keys' => array_filter([
        env('JWT_SIGNING_KEY_ID', '') => env('JWT_VERIFICATION_PUBLIC_KEY'),
        env('JWT_PREVIOUS_KEY_ID', '') => env('JWT_PREVIOUS_PUBLIC_KEY'),
    ], static fn (?string $key, string $kid): bool => $kid !== '' && $key !== null && $key !== '', ARRAY_FILTER_USE_BOTH),
    'session_state_cache_ttl' => (int) env('JWT_SESSION_STATE_CACHE_TTL', 900),
];
