<?php

/*
|--------------------------------------------------------------------------
| Modul 1 (Kelompok 4) - Menu sidebar per jenis akun
|--------------------------------------------------------------------------
|
| Sumber: Figma "KELOMPOK 4" > FITE M1 / 03 · Navigation & actors >
| 02 / Sidebars by actor. Urutan dan label mengikuti desain.
|
| Setiap item: label, icon (Heroicons outline lewat Flux), route.
| Jika route belum dibuat, item tetap tampil tetapi redup dan belum
| bisa diklik; otomatis aktif begitu route dengan nama itu dibuat.
|
*/

return [

    // Dipakai bila jenis akun belum bisa ditentukan (RBAC T4-27 belum ada).
    'default_role' => env('MODUL1_DEFAULT_ROLE', 'mahasiswa'),

    /*
    | Akun contoh untuk demo lokal (APP_ENV=local saja).
    | Dibuat oleh: php artisan db:seed --class="Database\\Seeders\\Modul1\\DemoPeranSeeder"
    | Peran dibaca dari email ini SAMPAI RBAC (T4-27) selesai. Setelah itu hapus bagian ini.
    */
    'demo_accounts' => [
        'mahasiswa@fite.test' => ['role' => 'mahasiswa', 'name' => 'Nadia Siregar', 'identitas' => 'NIM 11322001', 'prodi' => 'Informatika'],
        'dosen@fite.test' => ['role' => 'dosen', 'name' => 'Dr. Rina Siregar, S.T., M.T.', 'identitas' => 'NIP/NIDN 0987654321', 'prodi' => 'Informatika'],
        'koordinator@fite.test' => ['role' => 'koordinator', 'name' => 'Koordinator TA IF', 'identitas' => 'Koordinator TA · Informatika', 'prodi' => 'Informatika'],
        'baaf@fite.test' => ['role' => 'baaf', 'name' => 'Maya Simanjuntak', 'identitas' => 'BAA FITE', 'prodi' => 'Semua prodi FITE'],
    ],

    'roles' => [
        'mahasiswa' => 'Mahasiswa',
        'dosen' => 'Dosen',
        'koordinator' => 'Koordinator TA',
        'baaf' => 'BAAF',
    ],

    'menu' => [

        'mahasiswa' => [
            ['label' => 'Beranda', 'icon' => 'home', 'route' => 'dashboard'],
            ['label' => 'Pendaftaran TA', 'icon' => 'document-text', 'route' => 'modul1.pendaftaran.index'],
            ['label' => 'Kelompok Saya', 'icon' => 'users', 'route' => 'modul1.kelompok.index'],
            ['label' => 'Bimbingan', 'icon' => 'book-open', 'route' => 'modul1.bimbingan.index'],
            ['label' => 'Dokumen', 'icon' => 'folder', 'route' => 'modul1.dokumen.index'],
        ],

        'dosen' => [
            ['label' => 'Beranda', 'icon' => 'home', 'route' => 'dashboard'],
            ['label' => 'Anak Bimbingan', 'icon' => 'users', 'route' => 'modul1.anak-bimbingan.index'],
            ['label' => 'Anak Penguji', 'icon' => 'book-open', 'route' => 'modul1.anak-penguji.index'],
            ['label' => 'Topik Saya', 'icon' => 'light-bulb', 'route' => 'modul1.topik.index'],
        ],

        'koordinator' => [
            ['label' => 'Beranda', 'icon' => 'home', 'route' => 'dashboard'],
            ['label' => 'Data Peserta', 'icon' => 'users', 'route' => 'modul1.peserta.index'],
            ['label' => 'Master Data', 'icon' => 'folder', 'route' => 'modul1.master-data.index'],
            ['label' => 'Konfigurasi', 'icon' => 'adjustments-horizontal', 'route' => 'modul1.konfigurasi.index'],
            ['label' => 'Pendaftaran', 'icon' => 'document-text', 'route' => 'modul1.verifikasi.index'],
            ['label' => 'Kelompok & Pembimbing', 'icon' => 'user-group', 'route' => 'modul1.kelompok-pembimbing.index'],
            ['label' => 'Monitoring', 'icon' => 'chart-bar', 'route' => 'modul1.monitoring.index'],
            ['label' => 'Template Form', 'icon' => 'folder', 'route' => 'modul1.template-form.index'],
            ['label' => 'Pengumuman', 'icon' => 'megaphone', 'route' => 'modul1.pengumuman.index'],
        ],

        'baaf' => [
            ['label' => 'Beranda', 'icon' => 'home', 'route' => 'dashboard'],
            ['label' => 'Verifikasi', 'icon' => 'check', 'route' => 'modul1.baaf-verifikasi.index'],
            ['label' => 'Dokumen Resmi', 'icon' => 'document-text', 'route' => 'modul1.dokumen-resmi.index'],
            ['label' => 'Kelola Akun', 'icon' => 'users', 'route' => 'modul1.akun.index'],
            ['label' => 'Master Data', 'icon' => 'folder', 'route' => 'modul1.master-data.index'],
            ['label' => 'Ruangan', 'icon' => 'building-office', 'route' => 'modul1.ruangan.index'],
            ['label' => 'Pengumuman', 'icon' => 'megaphone', 'route' => 'modul1.pengumuman.index'],
        ],

    ],

];
