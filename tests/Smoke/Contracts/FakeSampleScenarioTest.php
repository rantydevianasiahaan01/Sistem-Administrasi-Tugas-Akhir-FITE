<?php

declare(strict_types=1);

use App\Contracts\Modul1\Announcements\AnnouncementDraft;
use App\Contracts\Modul1\Announcements\AnnouncementService;
use App\Contracts\Modul1\Common\NotAuthorizedException;
use App\Contracts\Modul1\Common\ResourceNotFoundException;
use App\Contracts\Modul1\Configuration\ConfigurationReader;
use App\Contracts\Modul1\Documents\DocumentReader;
use App\Contracts\Modul1\Documents\SubmissionStatus;
use App\Contracts\Modul1\Examiners\ExaminerAssignmentService;
use App\Contracts\Modul1\Examiners\ExaminerCandidateProvider;
use App\Contracts\Modul1\Examiners\ExaminerConflictException;
use App\Contracts\Modul1\Fakes;
use App\Contracts\Modul1\Fakes\SampleData as S;
use App\Contracts\Modul1\Files\FileAccessService;
use App\Contracts\Modul1\Files\FileRule;
use App\Contracts\Modul1\Files\FileStorageService;
use App\Contracts\Modul1\Files\FileStoreRequest;
use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Contracts\Modul1\Groups\GroupRole;
use App\Contracts\Modul1\MasterData\PeriodReader;
use App\Contracts\Modul1\MasterData\RoomReader;
use App\Contracts\Modul1\Notifications\NotificationData;
use App\Contracts\Modul1\Notifications\NotificationService;
use App\Contracts\Modul1\Progress\ProgressReader;
use App\Contracts\Modul1\Readiness\ReadinessService;
use App\Contracts\Modul1\Timeline\TimelineWindowService;
use App\Contracts\Modul1\Timeline\WindowClosedException;
use App\Contracts\Modul1\Timeline\WindowPhase;
use App\Shared\Providers\Modul1ContractFallbackProvider;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

// Sementara sampai tests/Pest.php (S-8.1) memasang TestCase untuk folder Smoke.
uses(TestCase::class);

// Skenario Spesifikasi Kontrak §5.3 terhadap Fake (S-7.3). Tanpa database.

beforeEach(function () {
    config(['modul1.contracts' => 'fake']);
    (new Modul1ContractFallbackProvider(app()))->boot();
});

it('mengikat ke-14 kontrak ke Fake pada mode fake', function (string $contract, string $fake) {
    expect(app($contract))->toBeInstanceOf($fake)
        ->and(app($contract))->toBe(app($contract)); // singleton
})->with([
    [GroupAccessGate::class, Fakes\FakeGroupAccessGate::class],
    [ExaminerCandidateProvider::class, Fakes\FakeExaminerCandidateProvider::class],
    [ExaminerAssignmentService::class, Fakes\FakeExaminerAssignmentService::class],
    [TimelineWindowService::class, Fakes\FakeTimelineWindowService::class],
    [ConfigurationReader::class, Fakes\FakeConfigurationReader::class],
    [FileStorageService::class, Fakes\FakeFileStorageService::class],
    [FileAccessService::class, Fakes\FakeFileAccessService::class],
    [NotificationService::class, Fakes\FakeNotificationService::class],
    [AnnouncementService::class, Fakes\FakeAnnouncementService::class],
    [PeriodReader::class, Fakes\FakePeriodReader::class],
    [RoomReader::class, Fakes\FakeRoomReader::class],
    [DocumentReader::class, Fakes\FakeDocumentReader::class],
    [ReadinessService::class, Fakes\FakeReadinessService::class],
    [ProgressReader::class, Fakes\FakeProgressReader::class],
]);

it('TAIF-1: jalur sukses, siap maju dan jendela Normal terbuka', function () {
    $gate = app(GroupAccessGate::class);
    $summary = $gate->summary(1);

    expect($summary->officialCode)->toBe('TAIF-1')
        ->and($summary->supervisorsPublished)->toBeTrue()
        ->and($summary->members)->toHaveCount(3)
        ->and($gate->isMember(1, S::M1))->toBeTrue()
        ->and($gate->isPrimarySupervisor(1, S::D1))->toBeTrue()
        ->and($gate->isSecondarySupervisor(1, S::D2))->toBeTrue()
        ->and($gate->isCoordinatorOf(1, S::K1))->toBeTrue()
        ->and(app(ReadinessService::class)->evaluate(1, S::STAGE_SEMPRO)->ready)->toBeTrue()
        ->and(app(TimelineWindowService::class)->windowForStage(1, S::STAGE_SEMPRO)->phase)->toBe(WindowPhase::Normal);

    $docs = app(DocumentReader::class)->forStage(1, S::STAGE_SEMPRO);
    expect(collect($docs)->every(fn ($d) => $d->status === SubmissionStatus::Approved))->toBeTrue()
        ->and($docs[0]->similarity?->validation)->toBe('pass');
});

it('TAIF-2: belum siap dengan tepat 2 alasan', function () {
    $readiness = app(ReadinessService::class)->evaluate(2, S::STAGE_SEMPRO);

    expect($readiness->ready)->toBeFalse()
        ->and($readiness->reasons)->toHaveCount(2)
        ->and(app(ProgressReader::class)->forStudent(S::M4)?->guidance->validCount)->toBe(6)
        ->and(app(DocumentReader::class)->forStage(2, S::STAGE_SEMPRO)[0]->similarity?->validation)->toBe('pending');
});

it('TAIF-3: pembimbing belum dipublikasikan, dosen tidak punya peran', function () {
    $gate = app(GroupAccessGate::class);

    expect($gate->summary(3)->supervisorsPublished)->toBeFalse()
        ->and($gate->summary(3)->lecturers)->toBe([])
        ->and($gate->rolesIn(3, S::D1))->toBe([])
        ->and($gate->rolesIn(3, S::M6))->toBe([GroupRole::Member])
        ->and(app(ExaminerAssignmentService::class)->current(3))->toBeNull();
});

it('TAIF-4: Sidang TA-II di jendela Extra, tutup setelah Extra berakhir, penguji sudah ada', function () {
    $timeline = app(TimelineWindowService::class);
    $now = new DateTimeImmutable;

    expect($timeline->windowForStage(4, S::STAGE_SIDANG, $now)->phase)->toBe(WindowPhase::Extra)
        ->and($timeline->isOpen(4, S::STAGE_SIDANG, $now))->toBeTrue()
        ->and(app(ExaminerAssignmentService::class)->current(4)?->examiner1Id)->toBe(S::D3);

    $afterExtra = $now->modify('+10 days');
    expect($timeline->windowForStage(4, S::STAGE_SIDANG, $afterExtra)->phase)->toBe(WindowPhase::Closed)
        ->and(fn () => $timeline->assertOpen(4, S::STAGE_SIDANG, $afterExtra))
        ->toThrow(WindowClosedException::class);
});

it('jendela berlaku per tahap untuk semua kelompok (sama dengan WindowService asli)', function () {
    $timeline = app(TimelineWindowService::class);

    foreach (array_keys(S::GROUPS) as $groupId) {
        expect($timeline->windowForStage($groupId, S::STAGE_SEMPRO)->phase)->toBe(WindowPhase::Normal)
            ->and($timeline->windowForStage($groupId, S::STAGE_SIDANG)->phase)->toBe(WindowPhase::Extra);
    }
    expect($timeline->activitiesForStage(1, S::STAGE_SEMPRO))->toHaveCount(1); // hanya ta_activity
});

it('menolak pembimbing kelompok sebagai penguji (BR-33)', function () {
    expect(fn () => app(ExaminerAssignmentService::class)->assign(1, S::D1, S::D3, S::K1))
        ->toThrow(ExaminerConflictException::class);
});

it('menyimpan dua penguji yang valid', function () {
    $service = app(ExaminerAssignmentService::class);
    $assignment = $service->assign(3, S::D3, S::D4, S::K1);

    expect($assignment->examiner1Id)->toBe(S::D3)
        ->and($assignment->examiner2Id)->toBe(S::D4)
        ->and($service->current(3))->toBe($assignment);
});

it('penetapan penguji: bukan Koordinator → 403, penguji sama → 422, kelompok tidak ada → 404', function () {
    $service = app(ExaminerAssignmentService::class);

    expect(fn () => $service->assign(3, S::D3, S::D4, S::D1))->toThrow(NotAuthorizedException::class)
        ->and(fn () => $service->assign(3, S::D3, S::D3, S::K1))->toThrow(ValidationException::class)
        ->and(fn () => $service->assign(99, S::D3, S::D4, S::K1))->toThrow(ResourceNotFoundException::class);
});

it('calon penguji tidak memuat pembimbing kelompok', function () {
    $ids = array_map(fn ($c) => $c->lecturerId, app(ExaminerCandidateProvider::class)->candidatesFor(1));

    expect($ids)->toEqualCanonicalizing([S::D3, S::D4]);
});

it('notifikasi: notifyGroup ke anggota dan dedupeKey tidak ganda', function () {
    $notifications = app(NotificationService::class);
    $data = new NotificationData('m2.schedule.published', 'Jadwal terbit', 'Sidang dijadwalkan.', 'm2.schedule.show', dedupeKey: 'jadwal-1');

    $notifications->notifyGroup(1, [GroupRole::Member], $data);
    $notifications->notifyGroup(1, [GroupRole::Member], $data);

    expect($notifications->sent())->toHaveCount(3)
        ->and($notifications->sentTo(S::M1))->toHaveCount(1);
});

it('file: akses hanya untuk pihak kelompok, URL berlaku 5 menit', function () {
    $files = app(FileAccessService::class);
    $fileId = S::documentFileId(1, 1);

    expect($files->canDownload($fileId, S::M1))->toBeTrue()
        ->and($files->canDownload($fileId, S::M4))->toBeFalse()
        ->and(fn () => $files->downloadUrl($fileId, S::M4))->toThrow(NotAuthorizedException::class)
        ->and(fn () => $files->metadata(123456, S::M1))->toThrow(ResourceNotFoundException::class);

    $url = $files->downloadUrl($fileId, S::M1);
    expect($url->expiresAt->getTimestamp() - time())->toBeGreaterThan(240)->toBeLessThanOrEqual(300);
});

it('file: store memvalidasi format dan mencatat metadata', function () {
    $storage = app(FileStorageService::class);
    $request = new FileStoreRequest(S::M1, 'revisi', FileRule::pdfOnly(), groupId: 1, stageId: S::STAGE_SEMPRO);

    $meta = $storage->store(UploadedFile::fake()->create('revisi.pdf', 100, 'application/pdf'), $request);

    expect($meta->id)->toBe(9001)
        ->and($meta->version)->toBe(1)
        ->and(fn () => $storage->store(UploadedFile::fake()->create('revisi.docx', 10), $request))
        ->toThrow(ValidationException::class);
});

it('pengumuman: hanya Koordinator/BAAF', function () {
    $announcements = app(AnnouncementService::class);
    $draft = new AnnouncementDraft('coordinator', 'SK Penguji', 'Isi', new DateTimeImmutable('+30 days'));

    expect($announcements->publish($draft, null, S::K1)->id)->toBe(7001)
        ->and(fn () => $announcements->publish($draft, null, S::M1))->toThrow(NotAuthorizedException::class);
});

it('master data dan konfigurasi sesuai skenario', function () {
    $snapshot = app(ConfigurationReader::class)->snapshotForGroup(1);

    expect(app(PeriodReader::class)->activePeriod(S::STUDY_PROGRAM_ID)?->id)->toBe(S::PERIOD_ID)
        ->and(app(PeriodReader::class)->studyProgram(1)->code)->toBe('S1IF')
        ->and(app(RoomReader::class)->all())->toHaveCount(3)
        ->and($snapshot->stage(S::STAGE_SIDANG)->phase)->toBe('ta_2')
        ->and($snapshot->gradeFor(78.0)?->letter)->toBe('AB')
        ->and(app(ConfigurationReader::class)->requiredDocumentsForStage(1, S::STAGE_SEMPRO))->toHaveCount(2);
});

it('mode auto: implementasi asli tetap menang', function () {
    // Aplikasi baru dengan konfigurasi dari .env.testing (MODUL1_CONTRACTS=auto).
    $this->refreshApplication();

    expect(config('modul1.contracts'))->toBe('auto')
        ->and(app(PeriodReader::class))->not->toBeInstanceOf(Fakes\FakePeriodReader::class)
        ->and(app(GroupAccessGate::class))->not->toBeInstanceOf(Fakes\FakeGroupAccessGate::class)
        // Sejak Grouping S5 kontrak penguji punya implementasi asli.
        ->and(app(ExaminerCandidateProvider::class))->not->toBeInstanceOf(Fakes\FakeExaminerCandidateProvider::class);
});
