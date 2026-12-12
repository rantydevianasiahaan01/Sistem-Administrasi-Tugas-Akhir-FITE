<?php

declare(strict_types=1);

// Batas modul (docs/ARCHITECTURE.md, aturan R1, R4, R11, R12; Panduan v4 §8.2).

$base = 'App\Modules\Modul1\Features';
$features = array_map('basename', glob(__DIR__.'/../../app/Modules/Modul1/Features/*', GLOB_ONLYDIR) ?: []);

// R1: satu fitur tidak memakai namespace fitur lain (hanya lewat kontrak).
foreach ($features as $a) {
    $others = array_map(fn (string $b) => "$base\$b", array_values(array_diff($features, [$a])));
    if ($others === []) {
        continue;
    }

    arch("R1: fitur $a hanya memakai fitur lain lewat kontrak")
        ->expect("$base\$a")
        ->not->toUse($others);
}

// R4: Modul 2 hanya memakai App\Contracts\Modul1, bukan fitur/kontrak internal Modul 1.
arch('R4: Modul2 tidak memakai internal Modul1')
    ->expect('App\Modules\Modul2')
    ->not->toUse('App\Modules\Modul1');

arch('kontrak publik tidak bergantung pada modul')
    ->expect('App\Contracts')
    ->not->toUse('App\Modules');

arch('kontrak internal Modul1 tidak memakai fitur')
    ->expect('App\Modules\Modul1\Contracts')
    ->not->toUse('App\Modules\Modul1\Features');

// R11
arch('R11: Shared tidak bergantung pada modul')
    ->expect('App\Shared')
    ->not->toUse('App\Modules');

// R12: setiap fitur punya bindings.php yang mengembalikan larik.
it('R12: setiap fitur Modul 1 punya bindings.php', function () use ($features) {
    expect(count($features))->toBeGreaterThanOrEqual(19); // 19 fitur rencana + fitur tambahan (mis. Prototypes)

    foreach ($features as $feature) {
        $file = __DIR__."/../../app/Modules/Modul1/Features/$feature/bindings.php";
        expect(is_file($file))->toBeTrue("$feature tidak punya bindings.php");
        expect(require $file)->toBeArray();
    }
});
