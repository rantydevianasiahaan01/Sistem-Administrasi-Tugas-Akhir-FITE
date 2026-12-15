<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Modul 1 · Files: bersihkan berkas yatim di disk privat (FR-M00-05).
Schedule::command('files:prune-orphans')->dailyAt('02:00')->withoutOverlapping();

// Keamanan (ANALISIS-KRIPTOGRAFI K-01): hapus token API yang sudah kedaluwarsa lebih dari 24 jam.
Schedule::command('sanctum:prune-expired --hours=24')->dailyAt('02:30')->withoutOverlapping();

// Keamanan (K-05): hapus daftar kata sandi awal impor (credentials.enc) yang tidak diunduh dalam 72 jam.
Schedule::command('users:purge-import-credentials')->hourly()->withoutOverlapping();

// Modul 1 · WeeklyReports: pengingat LA mingguan H-1 (FR-M04-15 AC1).
Schedule::command('la:send-reminders')->hourly()->withoutOverlapping();

// Modul 2 · Revisions: pengingat tenggat revisi dan eskalasi keterlambatan (F09.4).
Schedule::command('m2:revisions-check-deadlines')->dailyAt('07:00')->timezone('Asia/Jakarta')->withoutOverlapping();
