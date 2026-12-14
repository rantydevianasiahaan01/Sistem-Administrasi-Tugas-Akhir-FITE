<?php

declare(strict_types=1);

// Halaman Kelola Akun BAAF (Figma B02, FR-M00-02, -03). Dimuat dengan stack WEB dan prefiks nama m1.
use App\Models\User;
use App\Modules\Modul1\Features\UserManagement\Http\Controllers\UserImportController;
use App\Modules\Modul1\Features\UserManagement\Models\UserImport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('kelola-akun')->name('akun.')->group(function () {
    Route::view('/', 'modul1-user-management::pages.index')->can('viewAny', User::class)->name('index');
    Route::get('template-impor', [UserImportController::class, 'template'])->name('import-template');
    Route::get('impor/{userImport}/kata-sandi', function (Request $request, UserImport $userImport) {
        return app(UserImportController::class)->credentials($request, $userImport);
    })->whereNumber('userImport')->name('import-credentials');
});
