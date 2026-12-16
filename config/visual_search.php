<?php

return [
    'max_bytes' => (int) env('SEARCH_IMAGE_MAX_BYTES', 8 * 1024 * 1024),
    'ttl_hours' => (int) env('SEARCH_TTL_HOURS', 24),
    'uploads_per_minute' => (int) env('SEARCH_IMAGE_PER_MINUTE', 5),
    'uploads_per_day' => (int) env('SEARCH_IMAGE_PER_DAY', 30),
    'active_per_session' => 2,
];
