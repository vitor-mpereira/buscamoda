<?php

return [
    'offer_validity_days' => (int) env('CATALOG_OFFER_VALIDITY_DAYS', 30),
    'text_search_per_minute' => (int) env('CATALOG_TEXT_SEARCH_PER_MINUTE', 60),
];
