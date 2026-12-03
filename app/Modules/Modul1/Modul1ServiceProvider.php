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
                Route::middleware('web')->name('m1.')->group("$dir/routes/web.php");
            }
            if (is_file("$dir/routes/api.guest.php")) {
                Route::middleware(['api'])->prefix('api/v1')->name('api.v1.m1.')
                    ->group("$dir/routes/api.guest.php");
            }
            if (is_file("$dir/routes/api.php")) {
                Route::middleware(['api', 'auth:sanctum', 'abilities:modul1:*', 'throttle:api'])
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
