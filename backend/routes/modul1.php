<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Routes Modul 1 (Kelompok 4 / Tim A)
|--------------------------------------------------------------------------
|
| Di-require dari routes/web.php di dalam grup middleware ['auth', 'verified'],
| prefix 'modul1' dan nama 'modul1.'.
|
*/

// T4-25: katalog komponen UI, untuk review desain dan acuan anggota tim.
Route::view('komponen', 'modul1.komponen')->name('komponen');
