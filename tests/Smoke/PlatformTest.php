<?php

declare(strict_types=1);

// Platform (S-8.5; Panduan v4 §8.5, Gerbang 5 dan 10). Tanpa database.

use App\Contracts\Modul1\Announcements\AnnouncementService;
use App\Contracts\Modul1\Configuration\ConfigurationReader;
use App\Contracts\Modul1\Documents\DocumentReader;
use App\Contracts\Modul1\Examiners\ExaminerAssignmentService;
use App\Contracts\Modul1\Examiners\ExaminerCandidateProvider;
use App\Contracts\Modul1\Files\FileAccessService;
use App\Contracts\Modul1\Files\FileStorageService;
use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Contracts\Modul1\MasterData\PeriodReader;
use App\Contracts\Modul1\MasterData\RoomReader;
use App\Contracts\Modul1\Notifications\NotificationService;
use App\Contracts\Modul1\Progress\ProgressReader;
use App\Contracts\Modul1\Readiness\ReadinessService;
use App\Contracts\Modul1\Timeline\TimelineWindowService;
use Illuminate\Support\Facades\Artisan;

it('aplikasi hidup', function () {
    $this->get('/up')->assertOk();
});

it('tidak ada migrasi Laravel (skema hanya di schema/)', function () {
    expect(glob(database_path('migrations/*.php')) ?: [])->toBeEmpty();
});

// Lewat Artisan::call (juga jalur yang dipakai tes dan RefreshDatabase). Perintah perusak dipanggil dengan
// koneksi palsu: bila pemblokir rusak, perintah gagal koneksi alih-alih mengosongkan ta_paperless_test.
it('perintah yang mengubah skema diblokir', function (string $command, array $options) {
    expect(fn () => Artisan::call($command, $options))
        ->toThrow(RuntimeException::class, "Perintah '$command' diblokir");
})->with([
    'migrate' => ['migrate', []],
    'migrate:fresh' => ['migrate:fresh', ['--database' => 'koneksi_palsu']],
    'migrate:refresh' => ['migrate:refresh', ['--database' => 'koneksi_palsu']],
    'migrate:reset' => ['migrate:reset', ['--database' => 'koneksi_palsu']],
    'migrate:rollback' => ['migrate:rollback', ['--database' => 'koneksi_palsu']],
    'db:wipe' => ['db:wipe', ['--database' => 'koneksi_palsu']],
    'schema:dump' => ['schema:dump', ['--database' => 'koneksi_palsu']],
]);

it('kontrak Modul 1 memakai implementasi asli dalam mode auto (bukan Fake)', function (string $contract) {
    expect(config('modul1.contracts'))->toBe('auto')
        ->and(get_class(app($contract)))->not->toStartWith('App\Contracts\Modul1\Fakes\\');
})->with([
    GroupAccessGate::class,
    ExaminerCandidateProvider::class,
    ExaminerAssignmentService::class,
    TimelineWindowService::class,
    ConfigurationReader::class,
    FileStorageService::class,
    FileAccessService::class,
    NotificationService::class,
    AnnouncementService::class,
    PeriodReader::class,
    RoomReader::class,
    DocumentReader::class,
    ReadinessService::class,
    ProgressReader::class,
]);
