<?php

declare(strict_types=1);

namespace App\Shared\Providers;

use App\Contracts\Modul1\Announcements\AnnouncementService;
use App\Contracts\Modul1\Configuration\ConfigurationReader;
use App\Contracts\Modul1\Documents\DocumentReader;
use App\Contracts\Modul1\Examiners\ExaminerAssignmentService;
use App\Contracts\Modul1\Examiners\ExaminerCandidateProvider;
use App\Contracts\Modul1\Fakes;
use App\Contracts\Modul1\Files\FileAccessService;
use App\Contracts\Modul1\Files\FileStorageService;
use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Contracts\Modul1\MasterData\PeriodReader;
use App\Contracts\Modul1\MasterData\RoomReader;
use App\Contracts\Modul1\Notifications\NotificationService;
use App\Contracts\Modul1\Progress\ProgressReader;
use App\Contracts\Modul1\Readiness\ReadinessService;
use App\Contracts\Modul1\Timeline\TimelineWindowService;
use App\Contracts\Modul2\Assessment\AssessmentStatusProvider;
use App\Shared\Fallbacks\NullAssessmentStatusProvider;
use Illuminate\Support\ServiceProvider;

/**
 * Mengisi kontrak publik yang belum terikat dengan Fake/fallback.
 * Berjalan di boot(), jadi setelah semua bindings.php fitur terdaftar.
 * Harus didaftarkan PALING AKHIR di bootstrap/providers.php.
 */
final class Modul1ContractFallbackProvider extends ServiceProvider
{
    /**
     * Kontrak => Fake (Spesifikasi Kontrak §5.2). Implementasi asli selalu menang,
     * kecuali MODUL1_CONTRACTS=fake. Fake didaftarkan sebagai singleton supaya
     * Fake yang mencatat (notifikasi, file, penguji, pengumuman) bisa diperiksa tes.
     *
     * @var array<class-string, class-string>
     */
    private const FAKES = [
        GroupAccessGate::class => Fakes\FakeGroupAccessGate::class,
        ExaminerCandidateProvider::class => Fakes\FakeExaminerCandidateProvider::class,
        ExaminerAssignmentService::class => Fakes\FakeExaminerAssignmentService::class,
        TimelineWindowService::class => Fakes\FakeTimelineWindowService::class,
        ConfigurationReader::class => Fakes\FakeConfigurationReader::class,
        FileStorageService::class => Fakes\FakeFileStorageService::class,
        FileAccessService::class => Fakes\FakeFileAccessService::class,
        NotificationService::class => Fakes\FakeNotificationService::class,
        AnnouncementService::class => Fakes\FakeAnnouncementService::class,
        PeriodReader::class => Fakes\FakePeriodReader::class,
        RoomReader::class => Fakes\FakeRoomReader::class,
        DocumentReader::class => Fakes\FakeDocumentReader::class,
        ReadinessService::class => Fakes\FakeReadinessService::class,
        ProgressReader::class => Fakes\FakeProgressReader::class,
    ];

    /**
     * Kontrak milik Modul 2 yang dibaca Modul 1. Selalu hanya mengisi
     * bila belum terikat, terlepas dari mode.
     *
     * @var array<class-string, class-string>
     */
    private const MODUL2_FALLBACKS = [
        AssessmentStatusProvider::class => NullAssessmentStatusProvider::class,
    ];

    public function boot(): void
    {
        $forceFake = config('modul1.contracts') === 'fake';

        foreach (self::FAKES as $contract => $fake) {
            if ($forceFake || ! $this->app->bound($contract)) {
                $this->app->singleton($contract, $fake);
            }
        }

        foreach (self::MODUL2_FALLBACKS as $contract => $fallback) {
            if (! $this->app->bound($contract)) {
                $this->app->bind($contract, $fallback);
            }
        }
    }
}
