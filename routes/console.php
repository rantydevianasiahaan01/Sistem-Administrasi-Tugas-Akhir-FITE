<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Modul 1 · Files: bersihkan berkas yatim di disk privat (FR-M00-05).
Schedule::command('files:prune-orphans')->dailyAt('02:00')->withoutOverlapping();
Schedule::command('la:send-reminders')->hourly()->withoutOverlapping(); // FR-M04-15 AC1
