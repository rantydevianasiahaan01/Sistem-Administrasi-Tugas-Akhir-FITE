<?php

return [
    // auto = Fake hanya untuk kontrak yang belum punya implementasi asli
    // fake = semua kontrak publik Modul 1 memakai Fake (tes Modul 2 tanpa database)
    'contracts' => env('MODUL1_CONTRACTS', 'auto'),

    // ForceHttps + HSTS (FR-M00-11 AC2, FR-M00-12). Disiapkan S4, aktif S6.
    'https' => [
        'force' => (bool) env('MODUL1_FORCE_HTTPS', false),
        'hsts_max_age' => (int) env('MODUL1_HSTS_MAX_AGE', 31536000), // 1 tahun
        'hsts_include_subdomains' => (bool) env('MODUL1_HSTS_INCLUDE_SUBDOMAINS', false),
    ],
];
