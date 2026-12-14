<?php

declare(strict_types=1);

// Method publik komponen Livewire tidak boleh memakai nama alias $wire bawaan Livewire (upload, set, call, dispatch, ...):
// wire:click="upload(1)" dijalankan sebagai $wire.upload di browser dan tidak pernah sampai ke method PHP, padahal
// tes Livewire::test()->call() tetap lulus. Ditemukan saat uji alur Modul 1 (8 Des 2026).

const LIVEWIRE_ALIASES = [
    'on', 'el', 'id', 'js', 'get', 'set', 'refs', 'call', 'hook', 'watch', 'dirty', 'effect', 'commit', 'errors', 'island',
    'upload', 'entangle', 'dispatch', 'intercept', 'interceptAction', 'interceptMessage', 'interceptRequest', 'dispatchTo',
    'dispatchSelf', 'dispatchEl', 'dispatchRef', 'removeUpload', 'cancelUpload', 'uploadMultiple',
];

it('tidak ada aksi wire:click / wire:submit yang memakai nama alias $wire bawaan Livewire', function () {
    $root = dirname(__DIR__, 2);
    $files = [];
    foreach (['app/Modules', 'resources/views'] as $dir) {
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$root/$dir", FilesystemIterator::SKIP_DOTS)) as $f) {
            if (str_ends_with($f->getFilename(), '.blade.php')) {
                $files[] = $f->getPathname();
            }
        }
    }
    $bentrok = [];
    foreach ($files as $f) {
        preg_match_all('/wire:(?:click|submit|change|keydown)[a-z.\-]*="([A-Za-z_]+)\b/', (string) file_get_contents($f), $m);
        foreach ($m[1] as $aksi) {
            if (in_array($aksi, LIVEWIRE_ALIASES, true)) {
                $bentrok[] = str_replace($root.'/', '', $f).': '.$aksi;
            }
        }
    }

    expect($bentrok)->toBe([]);
});
