<?php

declare(strict_types=1);

// Server pengembangan lokal cepat (masukan 8 Des 2026: pindah halaman terasa berat di laptop Windows).

use App\Shared\Console\ServeCommand;
use App\Shared\Support\ServerLokal;
use Illuminate\Support\Facades\Artisan;
use Symfony\Component\Console\Input\ArrayInput;

it('php artisan serve memakai versi proyek yang menyalakan OPcache', function () {
    $perintah = Artisan::all()['serve'];
    expect($perintah)->toBeInstanceOf(ServeCommand::class);

    $perintah->setInput(new ArrayInput(['--host' => '127.0.0.1', '--port' => '8000'], $perintah->getDefinition()));
    $argumen = (fn () => $this->serverCommand())->call($perintah);
    expect($argumen)->toContain('opcache.enable_cli=1', 'opcache.revalidate_freq=1', 'xdebug.mode=off', '-S')
        ->and(array_search('-S', $argumen, true))->toBeGreaterThan(array_search('opcache.enable_cli=1', $argumen, true));
});

it('flag server lokal sama untuk composer run serve dan php artisan serve', function () {
    expect(ServerLokal::flagPhp())->toContain('opcache.enable=1', 'realpath_cache_size=4096K');
});

it('pencatat waktu permintaan tidak aktif di luar server lokal (produksi dan tes)', function () {
    $this->get('/login')->assertOk()->assertHeaderMissing('Server-Timing');
});

it('koneksi basis data persisten hanya untuk php -S', function () {
    expect(config('database.connections.pgsql.options')[PDO::ATTR_PERSISTENT])->toBeFalse();
});
