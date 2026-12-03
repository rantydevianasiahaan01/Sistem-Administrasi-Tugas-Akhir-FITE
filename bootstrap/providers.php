<?php

use App\Modules\Modul1\Modul1ServiceProvider;
use App\Providers\AppServiceProvider;
use App\Providers\FortifyServiceProvider;
use App\Shared\Providers\Modul1ContractFallbackProvider;
use App\Shared\Providers\SharedServiceProvider;

// Urutan disengaja: fallback kontrak paling akhir.
return [
    AppServiceProvider::class,
    FortifyServiceProvider::class,
    SharedServiceProvider::class,
    Modul1ServiceProvider::class,
    // App\Modules\Modul2\Modul2ServiceProvider::class,   // ditambahkan Kelompok 5
    Modul1ContractFallbackProvider::class,
];
