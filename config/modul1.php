<?php

return [
    // auto = Fake hanya untuk kontrak yang belum punya implementasi asli
    // fake = semua kontrak publik Modul 1 memakai Fake (tes Modul 2 tanpa database)
    'contracts' => env('MODUL1_CONTRACTS', 'auto'),

    // Impor pengguna massal (T4-32): cost bcrypt khusus impor agar 500 baris < 60 detik (AC1).
    // NFR-25 membolehkan >= 10; akun yang dibuat manual tetap memakai config hashing.
    'import_bcrypt_rounds' => (int) env('MODUL1_IMPORT_BCRYPT_ROUNDS', 10),
    // K-05: umur maksimum daftar kata sandi awal impor (credentials.enc) yang belum diunduh.
    'import_credentials_ttl_hours' => (int) env('MODUL1_IMPORT_CREDENTIALS_TTL_HOURS', 72),
    // K-06: batas percobaan login per akun per jam (di samping 5/menit per username + IP).
    'login_attempts_per_account_hour' => (int) env('MODUL1_LOGIN_ATTEMPTS_PER_ACCOUNT_HOUR', 20),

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
        // K-02: kunci HMAC-SHA256 isi berkas, TERPISAH dari APP_KEY (buat: php -r "echo bin2hex(random_bytes(32));").
        // Kosong = HMAC tidak dihitung. require_hmac=true: berkas tanpa HMAC ditolak saat unduh (setelah files:sign-checksums).
        'hmac_key' => env('MODUL1_FILE_HMAC_KEY'),
        'require_hmac' => (bool) env('MODUL1_FILE_REQUIRE_HMAC', false),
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
        '11322001' => ['role' => 'mahasiswa', 'name' => 'Nadia Siregar', 'identitas' => '11322001'],
        'dosen.demo' => ['role' => 'dosen', 'name' => 'Dr. Rina Siregar, S.T., M.T.', 'identitas' => '0987654321'],
        'koordinator.demo' => ['role' => 'koordinator', 'name' => 'Koordinator TA IF', 'identitas' => 'Koordinator TA · Informatika'],
        'baaf.demo' => ['role' => 'baaf', 'name' => 'Maya Simanjuntak', 'identitas' => 'Biro Administrasi Akademik FITE'],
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
        // HTML v6 (#/mhs/*, #/m2/mhs-*): Seminar & Sidang dan Nilai & Kelulusan terbuka setelah masuk kelompok.
        'mahasiswa' => [
            ['label' => 'Beranda', 'icon' => 'home', 'route' => 'm1.dashboard'],
            ['label' => 'Pendaftaran TA', 'icon' => 'document-text', 'route' => 'm1.registration.form', 'badge' => 'pendaftaran'],
            // HTML v6: Kelompok TA punya submenu = tab ruang kelompok (x-modul1.ruang-kelompok). 'route' grup tetap
            // m1.kelompok.index untuk API /me; 'ruang' = rute butuh {group} kelompok mahasiswa; 'tahap_c' = terkunci
            // sampai pembimbing dipublikasikan. 'active' = grup tetap terbuka di halaman ruang kelompok lain.
            ['label' => 'Kelompok TA', 'icon' => 'users', 'route' => 'm1.kelompok.index', 'active' => ['m1.kelompok.*', 'm1.groups.*'], 'children' => [
                ['label' => 'Ringkasan', 'route' => 'm1.groups.workspace', 'requires' => 'kelompok', 'ruang' => true],
                ['label' => 'Usulan Judul', 'route' => 'm1.groups.title', 'requires' => 'kelompok', 'ruang' => true],
                ['label' => 'Bimbingan & MoM', 'route' => 'm1.groups.sessions', 'requires' => 'kelompok', 'ruang' => true, 'tahap_c' => true],
                ['label' => 'LA Mingguan', 'route' => 'm1.groups.weekly-reports', 'requires' => 'kelompok', 'ruang' => true, 'tahap_c' => true],
                ['label' => 'Dokumen', 'route' => 'm1.groups.documents', 'requires' => 'kelompok', 'ruang' => true, 'tahap_c' => true],
                ['label' => 'Pengajuan Perubahan', 'route' => 'm1.groups.changes', 'requires' => 'kelompok', 'ruang' => true, 'tahap_c' => true],
            ]],
            ['label' => 'Seminar & Sidang', 'icon' => 'paper-airplane', 'children' => [
                ['label' => 'Ringkasan Asesmen', 'route' => 'm2.overview', 'requires' => 'kelompok'],
                // Halaman asli Kelompok 5 (PR #56, F06.1): /pengajuan-seminar-sidang.
                ['label' => 'Pengajuan Seminar/Sidang', 'route' => 'm2.submissions.index', 'requires' => 'kelompok', 'badge' => 'ajuan'],
                ['label' => 'Jadwal', 'route' => 'm2.schedules.index', 'requires' => 'kelompok'],
                // Halaman asli Kelompok 5 (PR #71, F09.2): /revisi (unggah revisi + tanggapan per lembar masukan).
                ['label' => 'Revisi', 'route' => 'm2.revisions.index', 'requires' => 'kelompok', 'badge' => 'revisi'],
            ]],
            ['label' => 'Nilai & Kelulusan', 'icon' => 'academic-cap', 'children' => [
                ['label' => 'Nilai', 'route' => 'm2.final-grades.mine', 'requires' => 'kelompok'],
                // Halaman asli Kelompok 5 (F11.1): lencana 1 selama artefak masih harus diunggah/dikirim.
                ['label' => 'Artefak Akhir', 'route' => 'm2.artifacts.mine', 'requires' => 'kelompok', 'badge' => 'artefak'],
                // F11.3/F11.4: tampil redup + gembok ('lock') sampai BAAF menerbitkan surat; URL tetap menampilkan "Menu terkunci".
                ['label' => 'Kelulusan & Surat', 'route' => 'm2.graduation.mine', 'requires' => 'kelompok', 'lock' => 'kelulusan_terkunci'],
            ]],
            // Repositori TA (F11.5, Should) disembunyikan sampai halaman aslinya dibuat (temuan demo 42, 11 Des 2026).
            ['label' => 'Pengumuman', 'icon' => 'megaphone', 'route' => 'm1.announcements.index'],
        ],

        // HTML v6 (#/dosen/*, #/m2/dsn-*).
        'dosen' => [
            ['label' => 'Beranda', 'icon' => 'home', 'route' => 'm1.dashboard'],
            ['label' => 'Usulan Judul', 'icon' => 'document-text', 'route' => 'm1.title-proposals.index', 'badge' => 'usulan'],
            ['label' => 'Kelompok Bimbingan', 'icon' => 'users', 'route' => 'm1.lecturer.supervised', 'badge' => 'bimbingan'],
            ['label' => 'Seminar & Sidang', 'icon' => 'paper-airplane', 'children' => [
                // Urutan hasil demo M06 (10 Des 2026): Ringkasan Asesmen, Persetujuan, Anak Penguji, Anak Bimbingan, Jadwal.
                ['label' => 'Ringkasan Asesmen', 'route' => 'm2.overview'],
                // Halaman asli Kelompok 5 (PR #69, F06.3/F06.5/F06.6): /persetujuan-pembimbing.
                ['label' => 'Persetujuan', 'route' => 'm2.submissions.approvals', 'badge' => 'persetujuan'],
                // Tampil untuk semua dosen (temuan demo M06, 10 Des 2026); dosen tanpa penugasan penguji melihat
                // halaman kosong "Belum ada kelompok yang Anda uji". Isi tetap dibatasi penugasan (FR-M03-13).
                // Persetujuan Revisi (F09.3, /persetujuan-revisi) dibuka dari tab Revisi Ruang Ujian dan notifikasi.
                ['label' => 'Anak Penguji', 'route' => 'm2.examination.index'],
                ['label' => 'Anak Bimbingan', 'route' => 'm2.supervision.index'],
                ['label' => 'Jadwal', 'route' => 'm2.schedules.index'],
            ]],
            ['label' => 'Topik TA', 'icon' => 'light-bulb', 'route' => 'm1.topik.index'],
            // Repositori TA (F11.5, Should) disembunyikan sampai halaman aslinya dibuat (temuan demo 42, 11 Des 2026).
            ['label' => 'Pengumuman', 'icon' => 'megaphone', 'route' => 'm1.announcements.index'],
        ],

        // Figma K01–K42 (PROTIPE DAN DESAIN; tidak berubah di revisi HTML v6).
        'koordinator' => [
            ['label' => 'Beranda', 'icon' => 'home', 'route' => 'm1.dashboard'],
            ['label' => 'Pendaftaran', 'icon' => 'check', 'route' => 'm1.registrations.queue', 'badge' => 'pendaftaran'],
            ['label' => 'Kelompok', 'icon' => 'users', 'children' => [
                ['label' => 'Pemetaan Kelompok', 'route' => 'm1.groups.index'],
                ['label' => 'Topik Dosen', 'route' => 'm1.topik-dosen.index', 'badge' => 'topik'],
                ['label' => 'Pembimbing', 'route' => 'm1.supervisors.validation', 'badge' => 'pembimbing'],
                ['label' => 'Penguji', 'route' => 'm1.examiners.index'],
                ['label' => 'Pengajuan Perubahan', 'route' => 'm1.perubahan.index'],
            ]],
            ['label' => 'Bimbingan', 'icon' => 'book-open', 'children' => [
                ['label' => 'Pemantauan', 'route' => 'm1.monitoring.index'],
                ['label' => 'Validasi MoM', 'route' => 'm1.validasi-mom.index', 'badge' => 'validasi_mom'],
                ['label' => 'Validasi LA Mingguan', 'route' => 'm1.validasi-la.index', 'badge' => 'validasi_la'],
                ['label' => 'Validasi Dokumen', 'route' => 'm1.validasi-dokumen.index', 'badge' => 'validasi_dokumen'],
            ]],
            ['label' => 'Seminar & Sidang', 'icon' => 'paper-airplane', 'children' => [
                ['label' => 'Ringkasan Asesmen', 'route' => 'm2.overview'],
                ['label' => 'Approval Pengajuan', 'route' => 'm2.submissions.queue', 'badge' => 'approval'],
                // Halaman asli Kelompok 5 (M07): antrean "Perlu dijadwalkan" keempat kegiatan asesmen.
                ['label' => 'Penjadwalan', 'route' => 'm2.schedules.index', 'badge' => 'penjadwalan'],
            ]],
            ['label' => 'Nilai', 'icon' => 'star', 'children' => [
                ['label' => 'Nilai Akhir', 'route' => 'm2.final-grades.index'],
                ['label' => 'Kunci Nilai', 'route' => 'm2.score-locks.index'],
            ]],
            ['label' => 'Laporan', 'icon' => 'chart-bar', 'children' => [
                ['label' => 'Monitoring & Statistik', 'route' => 'm2.reports'],
                ['label' => 'Ekspor Rekap', 'route' => 'm2.exports.index'],
            ]],
            ['label' => 'Pengumuman', 'icon' => 'megaphone', 'route' => 'm1.announcements.manage'],
            ['label' => 'Pengaturan', 'icon' => 'adjustments-horizontal', 'children' => [
                ['label' => 'Konfigurasi Prodi', 'route' => 'm1.konfigurasi.index'],
                ['label' => 'Periode', 'route' => 'm1.master.periods'],
                ['label' => 'Komponen Penilaian', 'route' => 'm1.config.assessment.home'],
                ['label' => 'Skala Nilai', 'route' => 'm1.config.grade-scale.home'],
            ]],
        ],

        // Figma "PERUBAHAN · HTML v6" (B01–B21): 'Kelola Akun' → 'Akun Pengguna', 'Master Data' dihapus
        // (Master Data milik Koordinator TA), submenu Seminar & Sidang · Kelulusan · Ekspor. BAAF tidak
        // memverifikasi berkas pengajuan seminar/sidang dan tidak melihat nilai.
        'baaf' => [
            ['label' => 'Beranda', 'icon' => 'home', 'route' => 'm1.dashboard'],
            ['label' => 'Akun Pengguna', 'icon' => 'users', 'route' => 'm1.akun.index'],
            ['label' => 'Pendaftaran', 'icon' => 'check', 'route' => 'm1.registrations.queue', 'badge' => 'pendaftaran'],
            ['label' => 'Seminar & Sidang', 'icon' => 'paper-airplane', 'children' => [
                ['label' => 'Ringkasan Asesmen', 'route' => 'm2.overview'],
                ['label' => 'Ruang & Tautan Zoom', 'route' => 'm2.schedules.index', 'badge' => 'ruang_zoom'],
            ]],
            ['label' => 'Kelulusan', 'icon' => 'academic-cap', 'children' => [
                ['label' => 'Verifikasi Artefak', 'route' => 'm2.graduation.index', 'badge' => 'verifikasi_artefak'],
                ['label' => 'Penerbitan Surat', 'route' => 'm2.graduation.letters', 'badge' => 'penerbitan_surat'],
                // Arsip Digital (F11.6 lama) dihapus PRD/ERD Modul 2 v2.0: Perpustakaan di luar sistem (temuan demo 42).
            ]],
            ['label' => 'Ruangan', 'icon' => 'building-office', 'route' => 'm1.master.rooms'],
            ['label' => 'Ekspor', 'icon' => 'arrow-down-tray', 'children' => [
                ['label' => 'Ekspor Rekap & Jadwal', 'route' => 'm2.exports.index'],
            ]],
            ['label' => 'Pengumuman', 'icon' => 'megaphone', 'route' => 'm1.announcements.manage'],
        ],
    ],
];
