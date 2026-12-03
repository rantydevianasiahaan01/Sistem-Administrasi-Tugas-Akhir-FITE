<?php

declare(strict_types=1);

namespace App\Modules\Modul1;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Livewire\Livewire;

/**
 * Memuat 19 fitur Modul 1 dari app/Modules/Modul1/Features/<Fitur>:
 * bindings.php (kontrak + resolver file), Views (namespace modul1-<slug>),
 * dan routes (web: m1., API: api.v1.m1.).
 */
final class Modul1ServiceProvider extends ServiceProvider
{
    /**
     * Stack middleware FR-M00-12 (Route API §3.3, urutan §18.1).
     * ForceHttps dan CORS sudah global (bootstrap/app.php).
     * role:*, can:, dan throttle khusus dipasang per route di fitur.
     * Pemeriksaan akun aktif (§18.1 langkah 2) menyusul bersama fitur Auth.
     */
    public const WEB = ['web', 'throttle:web'];

    public const API_GUEST = ['api', 'throttle:api'];

    public const API = ['api', 'auth:sanctum', 'abilities:modul1:*', 'throttle:api'];

    public function register(): void
    {
        foreach ($this->featureDirs() as $dir) {
            $file = "$dir/bindings.php";
            if (! is_file($file)) {
                continue;
            }
            $b = require $file;
            foreach ($b['bind'] ?? [] as $abstract => $concrete) {
                $this->app->bind($abstract, $concrete);
            }
            if (! empty($b['file_access'])) {
                $this->app->tag($b['file_access'], 'modul1.file_access');
            }
        }
    }

    public function boot(): void
    {
        foreach ($this->featureDirs() as $dir) {
            $slug = Str::kebab(basename($dir));

            if (is_dir("$dir/Views")) {
                $this->loadViewsFrom("$dir/Views", "modul1-$slug");
            }
            if (is_dir("$dir/Livewire")) {
                // <livewire:modul1-<slug>::nama-komponen /> → Features\<Fitur>\Livewire\NamaKomponen
                Livewire::addNamespace(
                    "modul1-$slug",
                    classNamespace: __NAMESPACE__.'\\Features\\'.basename($dir).'\\Livewire',
                    classPath: "$dir/Livewire",
                    classViewPath: "$dir/Views/livewire",
                );
            }
            if ($this->app->routesAreCached()) {
                continue;
            }
            if (is_file("$dir/routes/web.php")) {
                // Halaman yang butuh login menambahkan ->middleware('auth')
                Route::middleware(self::WEB)->name('m1.')->group("$dir/routes/web.php");
            }
            if (is_file("$dir/routes/api.guest.php")) {
                Route::middleware(self::API_GUEST)->prefix('api/v1')->name('api.v1.m1.')
                    ->group("$dir/routes/api.guest.php");
            }
            if (is_file("$dir/routes/api.php")) {
                Route::middleware(self::API)
                    ->prefix('api/v1')->name('api.v1.m1.')
                    ->group("$dir/routes/api.php");
            }
        }
    }

    /** @return list<string> */
    private function featureDirs(): array
    {
        return glob(__DIR__.'/Features/*', GLOB_ONLYDIR) ?: [];
    }
}
