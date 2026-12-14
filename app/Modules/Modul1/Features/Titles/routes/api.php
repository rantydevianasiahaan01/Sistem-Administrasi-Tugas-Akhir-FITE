<?php

declare(strict_types=1);

// Dimuat Modul1ServiceProvider dengan stack API, prefix api/v1, nama api.v1.m1.
// Route API v3 §7.2–7.3 (FR-M03-03, FR-M03-04). Hak akses lewat TitleProposalPolicy.
// {group} → GroupSummary (binding Grouping), {titleProposal} → model TitleProposal.

use App\Modules\Modul1\Features\Titles\Http\Controllers\SupervisorValidationController;
use App\Modules\Modul1\Features\Titles\Http\Controllers\TitleProposalController;
use App\Modules\Modul1\Features\Titles\Models\TitleProposal;
use Illuminate\Support\Facades\Route;

Route::bind('titleProposal', fn (string $value) => TitleProposal::query()->findOrFail((int) $value));

Route::controller(TitleProposalController::class)->group(function () {
    Route::get('groups/{group}/title-proposals', 'groupIndex')->whereNumber('group')->name('groups.title-proposals.index');
    Route::post('groups/{group}/title-proposals', 'store')->whereNumber('group')->name('groups.title-proposals.store');
    Route::get('title-proposals', 'index')->name('title-proposals.index');
    Route::get('title-proposals/{titleProposal}', 'show')->whereNumber('titleProposal')->name('title-proposals.show');
    Route::post('title-proposals/{titleProposal}/claim', 'claim')->whereNumber('titleProposal')->name('title-proposals.claim');
    Route::post('title-proposals/{titleProposal}/decline', 'decline')->whereNumber('titleProposal')->name('title-proposals.decline');
});

Route::controller(SupervisorValidationController::class)->group(function () {
    Route::get('supervisor-validations', 'index')->name('supervisor-validations.index');
    Route::post('title-proposals/{titleProposal}/approve-supervisor', 'approve')->whereNumber('titleProposal')->name('title-proposals.approve-supervisor');
    Route::post('title-proposals/{titleProposal}/reject-supervisor', 'reject')->whereNumber('titleProposal')->name('title-proposals.reject-supervisor');
});
