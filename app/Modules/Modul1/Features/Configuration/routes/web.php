<?php

declare(strict_types=1);

// Dimuat Modul1ServiceProvider dengan stack WEB dan prefiks nama m1. (Route API §5 "Halaman web M01",
// §8 "Halaman web M04"). Hak akses diperiksa ConfigurationPageController.

use App\Modules\Modul1\Features\Configuration\Http\Controllers\ConfigurationPageController;
use App\Modules\Modul1\Features\Configuration\Http\Controllers\FormTemplateDownloadController;
use Illuminate\Support\Facades\Route;

// Konfigurasi Prodi (Figma K19, FR-M01-01, -02): parameter, tahapan, tautan ke syarat/dokumen/template.
Route::middleware(['auth', 'role:koordinator'])->group(function () {
    Route::view('konfigurasi', 'modul1-configuration::pages.index')->name('konfigurasi.index');
});

Route::middleware('auth')->controller(ConfigurationPageController::class)->group(function () {
    Route::prefix('konfigurasi')->name('config.')->group(function () {
        Route::get('dokumen-wajib', 'requiredDocumentsHome')->name('required-documents.home');
        Route::get('template-form', 'formTemplatesHome')->name('form-templates.home');
        Route::get('{studyProgram}/{period}/dokumen-wajib', 'requiredDocuments')
            ->whereNumber(['studyProgram', 'period'])->name('required-documents');
        Route::get('{studyProgram}/{period}/template-form', 'formTemplates')
            ->whereNumber(['studyProgram', 'period'])->name('form-templates');
    });

    Route::get('kelompok/{group}/template', 'groupTemplates')->whereNumber('group')->name('groups.templates');
});

// Unduh template form untuk diisi di komputer sendiri (template prodi, atau bawaan sistem bila belum ada).
Route::middleware('auth')->get('template-form/{jenis}/unduh', FormTemplateDownloadController::class)
    ->where('jenis', '[a-z_]+')->name('form-templates.unduh');
