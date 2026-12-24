<?php

return [
    'avatar_max_bytes' => (int) env('PROFILE_AVATAR_MAX_BYTES', 5 * 1024 * 1024),
    'avatar_min_side' => 128,
    'avatar_max_side' => 8000,
    'cache_ttl' => (int) env('PROFILE_CACHE_TTL', 600),
];
