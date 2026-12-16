<?php

return [
    'internal_url' => env('VISION_INTERNAL_URL', 'http://vision:8000'),
    'internal_token' => env('VISION_INTERNAL_TOKEN', ''),
    'model_key' => env('VISION_MODEL_KEY', 'siglip2-base-patch16-224-int8'),
    'model_version' => env('VISION_MODEL_VERSION', 'dedd1e35000301332db9d8d769b3c0f9d5af72ad'),
    'dimension' => 768,
    'connect_timeout' => 1,
    'timeout' => 5,
];
