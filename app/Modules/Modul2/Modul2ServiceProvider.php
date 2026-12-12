<?php

declare(strict_types=1);

namespace App\Modules\Modul2;

use App\Shared\Http\Middleware\EnsureAccountIsActive;
use App\Shared\Http\Middleware\EnsurePasswordIsChanged;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Livewire\Livewire;

/**
 * Memuat 8 fitur Modul 2 dari app/Modules/Modul2/Features/<Fitur>:
 * bindings.php (kontrak + resolver file), Views (namespace modul2-<slug>),
 * dan routes (web: m2., API: api.v1.m2.).
 *
 * Modul 2 hanya boleh memakai App\Contracts\Modul1, bukan App\Modules\Modul1.
 *
 * Kunci bindings.php:
 *  - 'bind'        => [Kontrak::class => Implementasi::class]
 *  - 'commands'    => [Perintah::class]                    (artisan, dijadwalkan di routes/console.php)
 *  - 'file_access' => [ResolverHakUnduh::class]           (tag modul1.file_access)
 *  - 'policies'    => [Model::class => Policy::class]      (Gate::policy)
 *  - 'listeners'   => [Event::class => [Listener::class]]  (Event::listen)
 */
final class Modul2ServiceProvider extends ServiceProvider
{
    /**
     * Stack middleware sama dengan Modul 1 (Route API §3.3, urutan §18.1),
     * kecuali ability token API memakai modul2:*.
     */
    public const WEB = ['web', 'throttle:web', EnsureAccountIsActive::class, EnsurePasswordIsChanged::class];

    public const API_GUEST = ['api', 'throttle:api'];

    public const API = [
        'api', 'auth:sanctum', EnsureAccountIsActive::class, 'abilities:modul2:*',
        EnsurePasswordIsChanged::class, 'throttle:api',
    ];

    /** @var list<array<string, mixed>> */
    private array $featureBindings = [];

    public function register(): void
    {
        foreach ($this->featureDirs() as $dir) {
            $file = "$dir/bindings.php";
            if (! is_file($file)) {
                continue;
            }
            $b = require $file;
            $this->featureBindings[] = $b;
            foreach ($b['bind'] ?? [] as $abstract => $concrete) {
                $this->app->bind($abstract, $concrete);
            }
            if (! empty($b['commands'])) {
                $this->commands($b['commands']);
            }
            if (! empty($b['file_access'])) {
                // Tag yang sama dengan Modul 1 supaya Files Modul 1 ikut memeriksa resolver Modul 2.
                $this->app->tag($b['file_access'], 'modul1.file_access');
            }
        }
    }

    public function boot(): void
    {
        foreach ($this->featureBindings as $b) {
            foreach ($b['policies'] ?? [] as $model => $policy) {
                Gate::policy($model, $policy);
            }
            foreach ($b['listeners'] ?? [] as $event => $listeners) {
                foreach ((array) $listeners as $listener) {
                    Event::listen($event, $listener);
                }
            }
        }

        foreach ($this->featureDirs() as $dir) {
            $slug = Str::kebab(basename($dir));

            if (is_dir("$dir/Views")) {
                $this->loadViewsFrom("$dir/Views", "modul2-$slug");
            }
            if (is_dir("$dir/Livewire")) {
                // <livewire:modul2-<slug>::nama-komponen /> → Features\<Fitur>\Livewire\NamaKomponen
                Livewire::addNamespace(
                    "modul2-$slug",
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
                Route::middleware(self::WEB)->name('m2.')->group("$dir/routes/web.php");
            }
            if (is_file("$dir/routes/api.guest.php")) {
                // Mis. GET /verify/{code} (F00.9) dengan throttle:verify di route-nya
                Route::middleware(self::API_GUEST)->prefix('api/v1')->name('api.v1.m2.')
                    ->group("$dir/routes/api.guest.php");
            }
            if (is_file("$dir/routes/api.php")) {
                Route::middleware(self::API)
                    ->prefix('api/v1')->name('api.v1.m2.')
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
