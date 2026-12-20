<?php

return [

    'paths' => ['api/*'],

    'allowed_methods' => ['POST', 'PUT', 'GET', 'OPTIONS', 'DELETE', 'PATCH', 'HEAD'],

    'allowed_origins' => ['*'],

    'allowed_origins_patterns' => [],

    'allowed_headers' => [
        'Content-Type',
        'Accept',
        'Origin',
        'X-Token',
        'x-token',
        'Authorization',
        'Tus-Resumable',
        'Upload-Length',
        'Upload-Metadata',
        'Upload-Offset',
        'Content-Length',
        'Cache-Control',
        'pragma',
        'Range',
    ],

    'exposed_headers' => [
        'Location',
        'Upload-Offset',
        'Tus-Resumable',
        'Authorization',
        'X-File-ID',
        'Content-Disposition',
        'Transfer-Encoding',
        'Content-Range',
        'Accept-Ranges',
    ],

    'max_age' => 86400,

    'supports_credentials' => false,

];
