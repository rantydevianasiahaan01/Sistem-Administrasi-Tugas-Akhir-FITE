<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Modul 1 · Files: bersihkan berkas yatim di disk privat (FR-M00-05).
Schedule::command('files:prune-orphans')->dailyAt('02:00')->withoutOverlapping();

// Modul 2 · Revisions: pengingat tenggat revisi dan eskalasi keterlambatan (F09.4).
Schedule::command('m2:revisions-check-deadlines')->dailyAt('07:00')->timezone('Asia/Jakarta')->withoutOverlapping();
