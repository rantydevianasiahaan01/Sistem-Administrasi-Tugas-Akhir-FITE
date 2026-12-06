<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/*
| Konfigurasi Pest bersama (S-8.1; keputusan M12, 7 Des 2026).
|
| - Arch: tanpa aplikasi Laravel (arch() hanya membaca kode).
| - Contracts, Smoke: butuh aplikasi, tanpa database. Tes Contracts yang memakai database menambah
|   `uses(DatabaseTransactions::class)` di berkasnya sendiri.
| - Features/Modul1: PostgreSQL asli (ta_paperless_test); setiap tes dibungkus transaksi lalu di-rollback.
|   Jangan memakai RefreshDatabase (memanggil migrate:fresh, yang diblokir).
| - Features/Modul2 milik Kelompok 5 dan masih memasang uses() per berkas; pindahkan ke sini bila
|   Kelompok 5 setuju (hapus uses() di berkasnya agar tidak dobel).
*/

pest()->extend(TestCase::class)->in('Contracts', 'Smoke');

pest()->extend(TestCase::class)->use(DatabaseTransactions::class)->in('Features/Modul1');
