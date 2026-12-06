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

    // Penyimpanan file (FR-M00-05, FR-M05-05; architect.md "File"). Disk privat: berkas tidak
    // pernah dilayani langsung, hanya lewat signed URL /files/{file}/download (BR-42).
    'files' => [
        'disk' => env('MODUL1_FILES_DISK', 'local'),       // root storage/app/private
        'directory' => 'modul1/files',
        'default_max_mb' => (int) env('MODUL1_FILES_MAX_MB', 10),
        'signed_url_minutes' => 5,                          // BR-42
        'orphan_grace_hours' => 24,                         // berkas tanpa baris `files` dihapus setelah ini
    ],

    // Pendaftaran TA (FR-M02-01…04). Jendela = kegiatan timeline periode yang namanya diawali kata ini (R7);
    // bila tidak ada kegiatan seperti itu, pendaftaran dianggap terbuka. Bukti: PDF/JPG/PNG.
    'registration' => [
        'window_activity' => env('MODUL1_REGISTRATION_ACTIVITY', 'Pendaftaran'),
        'evidence_max_mb' => (int) env('MODUL1_REGISTRATION_EVIDENCE_MB', 5),
    ],

    // Pengumuman (FR-M00-08, FR-M00-13). Tempat terbit bawaan untuk kolom announcements.published_place
    // bila pembuat tidak mengisinya (perlu dikonfirmasi, Q-16).
    'announcements' => [
        'default_place' => env('MODUL1_ANNOUNCEMENT_PLACE', 'Sitoluama'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Tampilan: peran dan menu sidebar per jenis akun (S-9.2, porting T4-25)
    |--------------------------------------------------------------------------
    | Sumber: Figma "KELOMPOK 4" > FITE M1 / 03 · Navigation & actors >
    | 02 / Sidebars by actor. Urutan dan label mengikuti desain.
    | Item yang route-nya belum ada tampil redup; otomatis aktif begitu
    | fitur mendaftarkan route dengan nama itu (prefiks nama m1.).
    */

    // Dipakai bila jenis akun belum bisa ditentukan (account_type kosong/akun layanan).
    'default_role' => env('MODUL1_DEFAULT_ROLE', 'mahasiswa'),

    // Akun contoh untuk demo lokal (APP_ENV=local saja), dikunci per username (BR-15:
    // tanpa email). Dibuat oleh Database\Seeders\DemoUserSeeder (S-10.6). Akun
    // koordinator demo dilewati bila prodinya sudah punya Koordinator aktif.
    'demo_accounts' => [
        '11322001' => ['role' => 'mahasiswa', 'name' => 'Nadia Siregar', 'identitas' => 'NIM 11322001'],
        'dosen.demo' => ['role' => 'dosen', 'name' => 'Dr. Rina Siregar, S.T., M.T.', 'identitas' => 'NIP/NIDN 0987654321'],
        'koordinator.demo' => ['role' => 'koordinator', 'name' => 'Koordinator TA IF', 'identitas' => 'Koordinator TA · Informatika'],
        'baaf.demo' => ['role' => 'baaf', 'name' => 'Maya Simanjuntak', 'identitas' => 'BAA FITE'],
    ],

    'roles' => [
        'mahasiswa' => 'Mahasiswa',
        'dosen' => 'Dosen',
        'koordinator' => 'Koordinator TA',
        'baaf' => 'BAAF',
    ],

    'menu' => [
        'mahasiswa' => [
            ['label' => 'Beranda', 'icon' => 'home', 'route' => 'm1.dashboard'],
            ['label' => 'Pendaftaran TA', 'icon' => 'document-text', 'route' => 'm1.registration.form'],
            ['label' => 'Kelompok Saya', 'icon' => 'users', 'route' => 'm1.kelompok.index'],
            ['label' => 'Bimbingan', 'icon' => 'book-open', 'route' => 'm1.bimbingan.index'],
            ['label' => 'Dokumen', 'icon' => 'folder', 'route' => 'm1.dokumen.index'],
        ],

        'dosen' => [
            ['label' => 'Beranda', 'icon' => 'home', 'route' => 'm1.dashboard'],
            ['label' => 'Anak Bimbingan', 'icon' => 'users', 'route' => 'm1.lecturer.supervised'],
            ['label' => 'Usulan Judul', 'icon' => 'document-text', 'route' => 'm1.title-proposals.index'],
            // Tampil hanya bila ada penugasan penguji aktif (FR-M03-13; GroupPolicy::viewExaminedGroups).
            ['label' => 'Anak Penguji', 'icon' => 'book-open', 'route' => 'm1.lecturer.examined',
                'can' => ['viewExaminedGroups', 'App\Modules\Modul1\Features\Grouping\Models\Group']],
            ['label' => 'Topik Saya', 'icon' => 'light-bulb', 'route' => 'm1.topik.index'],
        ],

        'koordinator' => [
            ['label' => 'Beranda', 'icon' => 'home', 'route' => 'm1.dashboard'],
            ['label' => 'Data Peserta', 'icon' => 'users', 'route' => 'm1.peserta.index'],
            ['label' => 'Master Data', 'icon' => 'folder', 'route' => 'm1.master.periods'],
            ['label' => 'Konfigurasi', 'icon' => 'adjustments-horizontal', 'route' => 'm1.konfigurasi.index'],
            ['label' => 'Pendaftaran', 'icon' => 'document-text', 'route' => 'm1.registrations.queue'],
            ['label' => 'Kelompok & Pembimbing', 'icon' => 'user-group', 'route' => 'm1.groups.index'],
            ['label' => 'Penetapan Pembimbing', 'icon' => 'check', 'route' => 'm1.supervisors.validation'],
            ['label' => 'Monitoring', 'icon' => 'chart-bar', 'route' => 'm1.monitoring.index'],
            ['label' => 'Kunci Nilai', 'icon' => 'lock-closed', 'route' => 'm2.score-locks.index'],
            ['label' => 'Template Form', 'icon' => 'folder', 'route' => 'm1.config.form-templates.home'],
            ['label' => 'Pengumuman', 'icon' => 'megaphone', 'route' => 'm1.announcements.manage'],
        ],

        'baaf' => [
            ['label' => 'Beranda', 'icon' => 'home', 'route' => 'm1.dashboard'],
            ['label' => 'Verifikasi', 'icon' => 'check', 'route' => 'm1.baaf-verifikasi.index'],
            ['label' => 'Dokumen Resmi', 'icon' => 'document-text', 'route' => 'm1.dokumen-resmi.index'],
            ['label' => 'Kelola Akun', 'icon' => 'users', 'route' => 'm1.akun.index'],
            ['label' => 'Master Data', 'icon' => 'folder', 'route' => 'm1.master.periods'],
            ['label' => 'Ruangan', 'icon' => 'building-office', 'route' => 'm1.master.rooms'],
            ['label' => 'Pengumuman', 'icon' => 'megaphone', 'route' => 'm1.announcements.manage'],
        ],
    ],
];
