<?php

declare(strict_types=1);

namespace App\Modules\Modul1;

use App\Shared\Http\Middleware\EnsureAccountIsActive;
use App\Shared\Http\Middleware\EnsurePasswordIsChanged;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Livewire\Livewire;

/**
 * Memuat 19 fitur Modul 1 dari app/Modules/Modul1/Features/<Fitur>:
 * bindings.php (kontrak + resolver file), Views (namespace modul1-<slug>),
 * dan routes (web: m1., API: api.v1.m1.).
 *
 * Kunci bindings.php:
 *  - 'bind'        => [Kontrak::class => Implementasi::class]
 *  - 'file_access' => [ResolverHakUnduh::class]           (tag modul1.file_access)
 *  - 'policies'    => [Model::class => Policy::class]      (Gate::policy)
 *  - 'listeners'   => [Event::class => [Listener::class]]  (Event::listen)
 *  - 'route_bindings' => ['param' => Binder::class]        (Route::bind, Binder::bind($value, $route))
 *  - 'commands'    => [Command::class]                     (perintah Artisan fitur)
 */
final class Modul1ServiceProvider extends ServiceProvider
{
    /**
     * Stack middleware FR-M00-12 (Route API §3.3, urutan §18.1).
     * ForceHttps dan CORS sudah global (bootstrap/app.php).
     * role:*, can:, dan throttle khusus dipasang per route di fitur.
     * EnsureAccountIsActive = §18.1 langkah 2 (akun aktif); EnsurePasswordIsChanged
     * memaksa ganti kata sandi sementara (FR-M00-01 AC4–AC5). Keduanya hanya bekerja
     * bila pengguna sudah login, jadi aman untuk halaman tamu.
     */
    public const WEB = ['web', 'throttle:web', EnsureAccountIsActive::class, EnsurePasswordIsChanged::class];

    public const API_GUEST = ['api', 'throttle:api'];

    public const API = [
        'api', 'auth:sanctum', EnsureAccountIsActive::class, 'abilities:modul1:*',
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
            if (! empty($b['file_access'])) {
                $this->app->tag($b['file_access'], 'modul1.file_access');
            }
            if (! empty($b['commands'])) {
                $this->commands($b['commands']);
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
            foreach ($b['route_bindings'] ?? [] as $parameter => $binder) {
                Route::bind($parameter, $binder); // memanggil $binder::bind($value, $route)
            }
        }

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
