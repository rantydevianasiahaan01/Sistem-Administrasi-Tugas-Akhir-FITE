<?php

declare(strict_types=1);

namespace App\Modules\Modul1;

use App\Shared\Http\Middleware\EnsureAccountIsActive;
use App\Shared\Http\Middleware\EnsurePasswordIsChanged;
use App\Shared\Support\ServerLokal;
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
        foreach ($this->features() as $dir => $ada) {
            if (! $ada['bindings']) {
                continue;
            }
            $b = require "$dir/bindings.php";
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

        foreach ($this->features() as $dir => $ada) {
            $slug = Str::kebab(basename($dir));

            if ($ada['views']) {
                $this->loadViewsFrom("$dir/Views", "modul1-$slug");
            }
            if ($ada['livewire']) {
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
            if ($ada['web']) {
                // Halaman yang butuh login menambahkan ->middleware('auth')
                Route::middleware(self::WEB)->name('m1.')->group("$dir/routes/web.php");
            }
            if ($ada['api_guest']) {
                Route::middleware(self::API_GUEST)->prefix('api/v1')->name('api.v1.m1.')
                    ->group("$dir/routes/api.guest.php");
            }
            if ($ada['api']) {
                Route::middleware(self::API)
                    ->prefix('api/v1')->name('api.v1.m1.')
                    ->group("$dir/routes/api.php");
            }
        }
    }

    /**
     * Folder fitur beserta berkas yang dimilikinya.
     *
     * Server lokal mode cepat (composer run serve) menyimpan peta ini di storage/framework/peta-fitur-modul1.php
     * (dibuat ulang setiap server dijalankan), sehingga ±170 pemeriksaan berkas/folder per klik tidak diulang;
     * di Windows setiap pemeriksaan ikut dipindai antivirus. Di produksi dan pengujian selalu dihitung langsung.
     *
     * @return array<string, array{bindings: bool, views: bool, livewire: bool, web: bool, api_guest: bool, api: bool}>
     */
    private function features(): array
    {
        $peta = storage_path('framework/peta-fitur-modul1.php');
        if (ServerLokal::modeCepat() && is_array($tersimpan = @include $peta)) {
            return $tersimpan;
        }

        $hasil = [];
        foreach (glob(__DIR__.'/Features/*', GLOB_ONLYDIR) ?: [] as $dir) {
            $hasil[$dir] = [
                'bindings' => is_file("$dir/bindings.php"),
                'views' => is_dir("$dir/Views"),
                'livewire' => is_dir("$dir/Livewire"),
                'web' => is_file("$dir/routes/web.php"),
                'api_guest' => is_file("$dir/routes/api.guest.php"),
                'api' => is_file("$dir/routes/api.php"),
            ];
        }
        if (ServerLokal::modeCepat()) {
            @file_put_contents($peta, '<?php return '.var_export($hasil, true).';'.PHP_EOL, LOCK_EX);
        }

        return $hasil;
    }
}
