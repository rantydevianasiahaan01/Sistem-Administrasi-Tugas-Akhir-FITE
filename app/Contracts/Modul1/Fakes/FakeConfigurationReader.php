<?php

declare(strict_types=1);

namespace App\Contracts\Modul1\Fakes;

use App\Contracts\Modul1\Common\ResourceNotFoundException;
use App\Contracts\Modul1\Configuration\ApprovalStep;
use App\Contracts\Modul1\Configuration\AssessmentComponent;
use App\Contracts\Modul1\Configuration\AssessorShare;
use App\Contracts\Modul1\Configuration\ConfigurationReader;
use App\Contracts\Modul1\Configuration\GradeBand;
use App\Contracts\Modul1\Configuration\GroupConfigSnapshot;
use App\Contracts\Modul1\Configuration\RequiredDocument;
use App\Contracts\Modul1\Configuration\ResultClassification;
use App\Contracts\Modul1\Configuration\RubricCriterion;
use App\Contracts\Modul1\Configuration\StageConfig;

/** Snapshot konfigurasi yang sama untuk keempat kelompok contoh (versi 1). */
final class FakeConfigurationReader implements ConfigurationReader
{
    public function snapshotForGroup(int $groupId): GroupConfigSnapshot
    {
        $this->assertGroup($groupId);

        return new GroupConfigSnapshot(
            groupId: $groupId,
            version: 1,
            parameters: ['min_guidance' => SampleData::GUIDANCE_MINIMUM, 'max_members' => 3],
            stages: [
                $this->stage(SampleData::STAGE_SEMPRO, 'Seminar Proposal', 1, 'ta_1', 1),
                $this->stage(SampleData::STAGE_SIDANG, 'Sidang TA-II', 2, 'ta_2', 3),
            ],
            gradeScale: [
                new GradeBand('A', 4.0, 81.0, 100.0, false, false),
                new GradeBand('AB', 3.5, 76.0, 80.99, false, false),
                new GradeBand('B', 3.0, 71.0, 75.99, false, false),
                new GradeBand('BC', 2.5, 66.0, 70.99, false, false),
                new GradeBand('C', 2.0, 56.0, 65.99, true, true),
                new GradeBand('D', 1.0, 41.0, 55.99, false, false),
                new GradeBand('E', 0.0, 0.0, 40.99, false, false),
            ],
            classifications: [
                new ResultClassification(1, 'Lulus tanpa revisi', null, 1),
                new ResultClassification(2, 'Lulus dengan revisi', 'Revisi diselesaikan sebelum tenggat.', 2),
                new ResultClassification(3, 'Tidak lulus', 'Mengulang tahap pada periode berikutnya.', 3),
            ],
        );
    }

    public function requiredDocumentsForStage(int $groupId, int $stageId): array
    {
        $this->assertGroup($groupId);

        if (! isset(SampleData::REQUIRED_DOCUMENTS[$stageId])) {
            throw ResourceNotFoundException::for('Tahap', $stageId);
        }

        return array_map(
            static fn (array $d): RequiredDocument => new RequiredDocument(
                id: $d[0],
                stageId: $stageId,
                name: $d[1],
                allowedFormats: $d[2],
                maxSizeMb: $d[3],
                scope: $d[4],
                isRequired: true,
                turnitinLimit: $d[5],
                genaiLimit: $d[6],
            ),
            SampleData::REQUIRED_DOCUMENTS[$stageId],
        );
    }

    private function stage(int $id, string $name, int $order, string $phase, int $componentBase): StageConfig
    {
        return new StageConfig(
            id: $id,
            name: $name,
            order: $order,
            phase: $phase,
            mode: 'approval_chain',
            isActive: true,
            approvalSteps: [
                new ApprovalStep(1, 'supervisor'),
                new ApprovalStep(2, 'coordinator'),
            ],
            components: [
                new AssessmentComponent(
                    id: $componentBase,
                    parentId: null,
                    phase: $phase,
                    name: 'Nilai Pembimbing',
                    weightPercent: 40.0,
                    responsibleRole: 'supervisor',
                    shares: [new AssessorShare('supervisor', 100.0)],
                    rubric: [
                        new RubricCriterion('Proses bimbingan', null, 50.0),
                        new RubricCriterion('Kualitas dokumen', null, 50.0),
                    ],
                ),
                new AssessmentComponent(
                    id: $componentBase + 1,
                    parentId: null,
                    phase: $phase,
                    name: 'Nilai Penguji',
                    weightPercent: 60.0,
                    responsibleRole: 'examiner_1',
                    shares: [new AssessorShare('examiner_1', 50.0), new AssessorShare('examiner_2', 50.0)],
                    rubric: [
                        new RubricCriterion('Presentasi', null, 40.0),
                        new RubricCriterion('Penguasaan materi', null, 60.0),
                    ],
                ),
            ],
        );
    }

    private function assertGroup(int $groupId): void
    {
        if (SampleData::group($groupId) === null) {
            throw ResourceNotFoundException::for('Kelompok', $groupId);
        }
    }
}
