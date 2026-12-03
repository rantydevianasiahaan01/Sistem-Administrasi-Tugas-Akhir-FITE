<?php

// CORS dari env (Route API §3.3). Middleware HandleCors bawaan Laravel
// sudah global; berkas ini hanya mengatur nilainya.
return [
    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],

    'allowed_origins' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('CORS_ALLOWED_ORIGINS', env('APP_URL', 'http://localhost:8000'))),
    ))),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => ['Retry-After', 'Content-Disposition'],

    'max_age' => 0,

    // Wajib true untuk cookie sesi Sanctum (statefulApi)
    'supports_credentials' => true,
];
