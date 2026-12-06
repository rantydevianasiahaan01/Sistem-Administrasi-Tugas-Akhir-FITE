<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Revisions\Services;

use App\Contracts\Modul1\Common\Reason;
use App\Contracts\Modul1\Common\RuleViolationException;
use App\Modules\Modul2\Features\Assessment\Data\AssessmentDecision;
use App\Modules\Modul2\Features\Assessment\Data\FeedbackSheet;
use App\Modules\Modul2\Features\Assessment\Services\FeedbackSheetService;
use App\Modules\Modul2\Features\Revisions\Data\RevisionRecord;
use App\Modules\Modul2\Features\Revisions\Data\RevisionStatus;
use DateTimeImmutable;
use DateTimeZone;

/**
 * F09.1 (v2.1): pembentukan daftar revisi wajib otomatis dari keputusan sidang dan file feedback.
 *
 * Daftar revisi hanya dibuka setelah berita acara dikonfirmasi lengkap dengan keputusan
 * Lulus Dengan Perbaikan (passed_with_revision). Tenggat dibiarkan kosong sampai ditetapkan
 * Ketua Sidang (F09.4).
 */
final class RevisionListService
{
    public function __construct(
        private readonly FeedbackSheetService $feedbackSheets = new FeedbackSheetService,
    ) {}

    /**
     * Buka daftar revisi wajib otomatis untuk satu keputusan hasil sidang.
     *
     * @param  list<FeedbackSheet>  $feedbackSheets  seluruh lembar masukan pada jadwal terkait
     *
     * @throws RuleViolationException 409 bila revisi sudah ada atau keputusan tidak membuka revisi
     */
    public function openFromDecision(
        int $assessmentResultId,
        int $taGroupId,
        AssessmentDecision $decision,
        array $feedbackSheets,
        ?RevisionRecord $existing = null,
        ?DateTimeImmutable $at = null,
    ): RevisionRecord {
        if ($existing !== null) {
            throw RuleViolationException::because([
                new Reason('revision_already_opened', 'Daftar revisi untuk keputusan sidang ini sudah dibuka.'),
            ]);
        }

        if (! $decision->opensRevision()) {
            throw RuleViolationException::because([
                new Reason('revision_not_required', "Keputusan {$decision->outcome->label()} tidak membuka tahap revisi."),
            ]);
        }

        return new RevisionRecord(
            assessmentResultId: $assessmentResultId,
            taGroupId: $taGroupId,
            status: RevisionStatus::InProgress,
            feedbackSheets: $this->activeFeedbackSheets($feedbackSheets),
            dueDate: null,
            dueSetBy: null,
            dueSetAt: null,
            openedAt: $at ?? new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')),
        );
    }

    /**
     * Ambil versi lembar masukan terkirim terbaru per dosen sebagai daftar revisi aktif.
     *
     * @param  list<FeedbackSheet>  $feedbackSheets
     * @return list<FeedbackSheet>
     */
    public function activeFeedbackSheets(array $feedbackSheets): array
    {
        return array_values($this->feedbackSheets->latestSubmittedPerLecturer($feedbackSheets));
    }
}
