<?php

declare(strict_types=1);

// Server lokal mode cepat (9 Des 2026): pemeriksaan berkas tampilan terkompilasi diingat selama satu permintaan.

use App\Shared\Support\FilesystemLokal;

it('mengingat berkas tampilan terkompilasi yang ada, tidak mengingat yang belum ada', function () {
    $dir = storage_path('framework/views');
    $berkas = $dir.'/uji-filesystem-lokal.php';
    @unlink($berkas);
    $fs = new FilesystemLokal;

    expect($fs->exists($berkas))->toBeFalse()->and($fs->isFile($berkas))->toBeFalse();
    file_put_contents($berkas, '<?php');
    expect($fs->exists($berkas))->toBeTrue()->and($fs->isFile($berkas))->toBeTrue();

    unlink($berkas);
    expect($fs->isFile($berkas))->toBeTrue(); // diingat selama permintaan ini

    // Berkas di luar tampilan terkompilasi tidak diingat.
    $lain = storage_path('app/uji-filesystem-lokal.txt');
    file_put_contents($lain, 'x');
    expect($fs->isFile($lain))->toBeTrue();
    unlink($lain);
    expect($fs->isFile($lain))->toBeFalse();
});
