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

    // Halaman prototipe (Features/Prototypes): tampilan Figma berisi data contoh untuk menu
    // yang fiturnya belum dibuat. Matikan (false) sebelum dipakai sungguhan.
    'prototype_pages' => (bool) env('MODUL1_PROTOTYPE_PAGES', true),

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

    /*
    | Menu sidebar per peran mengikuti Figma "figma-proyek" (M01, D01, K01, B01).
    | - Item biasa: label, icon (Flux/Heroicons), route.
    | - Item grup: label, icon, children[] (label, route). Grup terbuka otomatis bila
    |   salah satu anaknya halaman aktif; href grup = anak pertama yang sudah ada.
    | - Route yang belum terdaftar tampil redup + ikon gembok (fitur Modul 2 / sprint
    |   berikutnya) dan otomatis aktif begitu route-nya didaftarkan.
    */
    'menu' => [
        'mahasiswa' => [
            ['label' => 'Beranda', 'icon' => 'home', 'route' => 'm1.dashboard'],
            ['label' => 'Pendaftaran TA', 'icon' => 'clipboard-document-check', 'route' => 'm1.registration.form'],
            ['label' => 'Kelompok TA', 'icon' => 'user-group', 'route' => 'm1.kelompok.index'],
            ['label' => 'Seminar & Sidang', 'icon' => 'presentation-chart-bar', 'route' => 'm2.schedules.index'],
            ['label' => 'Nilai & Kelulusan', 'icon' => 'academic-cap', 'route' => 'm2.final-grades.mine'],
            ['label' => 'Repositori TA', 'icon' => 'building-library', 'route' => 'm2.repository'],
            ['label' => 'Pengumuman', 'icon' => 'megaphone', 'route' => 'm1.announcements.index'],
        ],

        'dosen' => [
            ['label' => 'Beranda', 'icon' => 'home', 'route' => 'm1.dashboard'],
            ['label' => 'Usulan Judul', 'icon' => 'pencil-square', 'route' => 'm1.title-proposals.index'],
            ['label' => 'Kelompok Bimbingan', 'icon' => 'user-group', 'route' => 'm1.lecturer.supervised'],
            ['label' => 'Seminar & Sidang', 'icon' => 'presentation-chart-bar', 'children' => [
                // Tampil hanya bila ada penugasan penguji aktif (FR-M03-13; GroupPolicy::viewExaminedGroups).
                ['label' => 'Anak Penguji', 'route' => 'm1.lecturer.examined',
                    'can' => ['viewExaminedGroups', 'App\Modules\Modul1\Features\Grouping\Models\Group']],
                ['label' => 'Pengajuan Sidang', 'route' => 'm2.submissions.queue'],
                ['label' => 'Jadwal & Penilaian', 'route' => 'm2.schedules.index'],
            ]],
            ['label' => 'Topik TA', 'icon' => 'light-bulb', 'route' => 'm1.topik.index'],
            ['label' => 'Repositori TA', 'icon' => 'building-library', 'route' => 'm2.repository'],
            ['label' => 'Pengumuman', 'icon' => 'megaphone', 'route' => 'm1.announcements.index'],
        ],

        'koordinator' => [
            ['label' => 'Beranda', 'icon' => 'home', 'route' => 'm1.dashboard'],
            ['label' => 'Pendaftaran', 'icon' => 'clipboard-document-check', 'route' => 'm1.registrations.queue'],
            ['label' => 'Kelompok', 'icon' => 'user-group', 'children' => [
                ['label' => 'Pemetaan Kelompok', 'route' => 'm1.groups.index'],
                ['label' => 'Topik Dosen', 'route' => 'm1.topik-dosen.index'],
                ['label' => 'Pembimbing', 'route' => 'm1.supervisors.validation'],
                ['label' => 'Penguji', 'route' => 'm2.examiners.index'],
                ['label' => 'Pengajuan Perubahan', 'route' => 'm1.perubahan.index'],
            ]],
            ['label' => 'Bimbingan', 'icon' => 'chat-bubble-left-right', 'children' => [
                ['label' => 'Pemantauan Bimbingan', 'route' => 'm1.monitoring.index'],
                ['label' => 'Validasi MoM & LA MoM', 'route' => 'm1.validasi-mom.index'],
                ['label' => 'Validasi Dokumen', 'route' => 'm1.validasi-dokumen.index'],
            ]],
            ['label' => 'Seminar & Sidang', 'icon' => 'presentation-chart-bar', 'children' => [
                ['label' => 'Pengajuan Sidang', 'route' => 'm2.submissions.queue'],
                ['label' => 'Jadwal', 'route' => 'm2.schedules.index'],
                ['label' => 'Pemantauan Revisi', 'route' => 'm2.revisions.overdue'],
            ]],
            ['label' => 'Nilai', 'icon' => 'chart-bar-square', 'children' => [
                ['label' => 'Nilai Akhir', 'route' => 'm2.final-grades.index'],
                ['label' => 'Kelulusan', 'route' => 'm2.graduation.index'],
            ]],
            ['label' => 'Laporan', 'icon' => 'document-chart-bar', 'route' => 'm2.reports'],
            ['label' => 'Pengumuman', 'icon' => 'megaphone', 'route' => 'm1.announcements.manage'],
            ['label' => 'Pengaturan', 'icon' => 'cog-6-tooth', 'children' => [
                ['label' => 'Konfigurasi Prodi', 'route' => 'm1.konfigurasi.index'],
                ['label' => 'Syarat Kelayakan', 'route' => 'm1.config.eligibility.home'],
                ['label' => 'Dokumen Wajib', 'route' => 'm1.config.required-documents.home'],
                ['label' => 'Template Form', 'route' => 'm1.config.form-templates.home'],
                ['label' => 'Periode', 'route' => 'm1.master.periods'],
            ]],
        ],

        'baaf' => [
            ['label' => 'Beranda', 'icon' => 'home', 'route' => 'm1.dashboard'],
            ['label' => 'Kelola Akun', 'icon' => 'identification', 'route' => 'm1.akun.index'],
            ['label' => 'Pendaftaran', 'icon' => 'clipboard-document-check', 'route' => 'm1.registrations.queue'],
            ['label' => 'Seminar & Sidang', 'icon' => 'presentation-chart-bar', 'children' => [
                ['label' => 'Pengajuan Sidang', 'route' => 'm2.submissions.queue'],
                ['label' => 'Jadwal Sidang', 'route' => 'm2.schedules.index'],
            ]],
            ['label' => 'Nilai & Kelulusan', 'icon' => 'academic-cap', 'children' => [
                ['label' => 'Nilai Akhir', 'route' => 'm2.final-grades.index'],
                ['label' => 'Kelulusan', 'route' => 'm2.graduation.index'],
            ]],
            ['label' => 'Master Data', 'icon' => 'circle-stack', 'route' => 'm1.master.periods'],
            ['label' => 'Ruangan', 'icon' => 'building-office', 'route' => 'm1.master.rooms'],
            ['label' => 'SK Pembimbing', 'icon' => 'document-check', 'route' => 'm1.dokumen-resmi.index'],
            ['label' => 'Ekspor', 'icon' => 'arrow-down-tray', 'route' => 'm2.exports.index'],
            ['label' => 'Pengumuman', 'icon' => 'megaphone', 'route' => 'm1.announcements.manage'],
        ],
    ],
];
