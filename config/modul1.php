<?php

return [
    // auto = Fake hanya untuk kontrak yang belum punya implementasi asli
    // fake = semua kontrak publik Modul 1 memakai Fake (tes Modul 2 tanpa database)
    'contracts' => env('MODUL1_CONTRACTS', 'auto'),

    // Impor pengguna massal (T4-32): cost bcrypt khusus impor agar 500 baris < 60 detik (AC1).
    // NFR-25 membolehkan >= 10; akun yang dibuat manual tetap memakai config hashing.
    'import_bcrypt_rounds' => (int) env('MODUL1_IMPORT_BCRYPT_ROUNDS', 10),

    // ForceHttps + HSTS (FR-M00-11 AC2, FR-M00-12). Disiapkan S4, aktif S6.
    'https' => [
        'force' => (bool) env('MODUL1_FORCE_HTTPS', false),
        'hsts_max_age' => (int) env('MODUL1_HSTS_MAX_AGE', 31536000), // 1 tahun
        'hsts_include_subdomains' => (bool) env('MODUL1_HSTS_INCLUDE_SUBDOMAINS', false),
    ],
];
