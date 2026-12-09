<?php

use App\Modules\Modul2\Features\Assessment\Services\TemplateDokumenAsesmen as Templat;
use Tests\TestCase;

uses(TestCase::class);

it('memiliki berkas templat Word untuk 4 jenis dokumen di setiap tahap asesmen', function (string $tahap) {
    foreach ([Templat::DAFTAR_HADIR, Templat::FEEDBACK_PEMBIMBING, Templat::FEEDBACK_PENGUJI, Templat::BERITA_ACARA] as $jenis) {
        $nama = Templat::namaBerkas($jenis, $tahap);

        expect($nama)->toEndWith('-2627.docx')
            ->and(public_path("templates/modul2/{$nama}"))->toBeFile()
            ->and(Templat::url($jenis, $tahap))->toContain("templates/modul2/{$nama}");
    }
})->with(['Seminar Proposal', 'Sidang TA-I', 'Seminar Hasil', 'Sidang TA-II']);

it('mengembalikan null untuk tahap yang tidak dikenal', function () {
    expect(Templat::namaBerkas(Templat::BERITA_ACARA, 'Tahap Lain'))->toBeNull()
        ->and(Templat::url(Templat::DAFTAR_HADIR, 'Tahap Lain'))->toBeNull();
});
