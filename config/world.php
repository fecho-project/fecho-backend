<?php

return [

    'url' => rtrim((string) env('WORLD_URL', ''), '/'),

    'key' => env('WORLD_API_KEY', ''),

    'timeout' => env('WORLD_TIMEOUT', 20),

    'sources_cache_minutes' => 10,

];
