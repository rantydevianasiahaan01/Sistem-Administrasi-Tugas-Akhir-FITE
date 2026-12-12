<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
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

/** Berkas proposal PDF palsu untuk usulan judul (wajib sejak masukan 7 Des 2026). */
function proposalPdf(string $name = 'Proposal.pdf'): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF\n".$name);
}
