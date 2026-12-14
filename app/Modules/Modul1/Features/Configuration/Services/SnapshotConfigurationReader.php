<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Configuration\Services;

use App\Contracts\Modul1\Common\ResourceNotFoundException;
use App\Contracts\Modul1\Configuration\ApprovalStep;
use App\Contracts\Modul1\Configuration\AssessmentComponent;
use App\Contracts\Modul1\Configuration\AssessorShare;
use App\Contracts\Modul1\Configuration\ConfigurationReader;
use App\Contracts\Modul1\Configuration\GradeBand;
use App\Contracts\Modul1\Configuration\GroupConfigSnapshot;
use App\Contracts\Modul1\Configuration\RequiredDocument as RequiredDocumentDto;
use App\Contracts\Modul1\Configuration\ResultClassification;
use App\Contracts\Modul1\Configuration\RubricCriterion;
use App\Contracts\Modul1\Configuration\StageConfig;
use App\Modules\Modul1\Contracts\Grouping\GroupConfigSource;
use App\Modules\Modul1\Features\Configuration\Models\RequiredDocument;
use App\Modules\Modul1\Features\Configuration\Models\Stage;
use App\Shared\Support\RequestMemo;

/**
 * Implementasi asli kontrak publik ConfigurationReader (Spesifikasi Kontrak v1.0 §3.5).
 *
 * snapshotForGroup membaca snapshot kelompok, BUKAN konfigurasi terbaru (BR-36).
 * Komponen penilaian diikat per fase, jadi components sebuah tahap = komponen dengan fase
 * yang sama dengan stage.phase (Rancangan Skema Konfigurasi v2.0 butir terbuka 9.1 no. 2).
 *
 * requiredDocumentsForStage mengikuti teks kontrak v1.0: konfigurasi periode kelompok saat ini
 * (bukan snapshot). Lihat butir terbuka 9.1 no. 1 bila tim memutuskan membaca dari snapshot.
 */
final class SnapshotConfigurationReader implements ConfigurationReader
{
    public function __construct(
        private readonly GroupConfigSource $groups,
        private readonly RequestMemo $memo,
    ) {}

    public function snapshotForGroup(int $groupId): GroupConfigSnapshot
    {
        return $this->memo->remember("config.snapshot.$groupId", fn () => $this->build($groupId));
    }

    private function build(int $groupId): GroupConfigSnapshot
    {
        $snap = $this->groups->configSnapshotOf($groupId);
        if ($snap === null) {
            throw new ResourceNotFoundException("Kelompok $groupId tidak ditemukan.");
        }

        $components = array_map(fn (array $c) => $this->component($c), $snap['assessment_components'] ?? []);

        // Sub-tahap (12 Des 2026) bukan kegiatan asesmen: kontrak publik hanya memuat tahap utama (Seminar Proposal,
        // Sidang TA-I, Seminar Hasil, Sidang TA-II), juga untuk snapshot yang dibuat sebelum aturan ini.
        $ids = array_map(fn (array $s) => (int) $s['id'], $snap['stages'] ?? []);
        $sub = $ids === [] ? [] : Stage::query()->whereIn('id', $ids)->whereNotNull('parent_stage_id')->pluck('id')->map(fn ($v) => (int) $v)->all();
        $snapStages = array_values(array_filter($snap['stages'] ?? [], fn (array $s) => ! in_array((int) $s['id'], $sub, true)));

        $stages = array_map(function (array $s) use ($components): StageConfig {
            $steps = [];
            foreach (array_values($s['approval_steps'] ?? []) as $i => $role) {
                $steps[] = new ApprovalStep($i + 1, (string) $role);
            }

            return new StageConfig(
                id: (int) $s['id'],
                name: (string) $s['name'],
                order: (int) $s['order'],
                phase: (string) $s['phase'],
                mode: (string) $s['mode'],
                isActive: true, // snapshot hanya berisi tahap aktif saat kelompok dibentuk
                approvalSteps: $steps,
                components: array_values(array_filter($components, fn (AssessmentComponent $c) => $c->phase === $s['phase'])),
            );
        }, $snapStages);

        $bands = array_map(fn (array $g) => new GradeBand(
            letter: (string) $g['letter'],
            gradePoint: (float) $g['grade_point'],
            minScore: (float) $g['min_score'],
            maxScore: (float) $g['max_score'],
            isMinPass: (bool) ($g['is_min_pass'] ?? false),
            isMaxExtraWindow: (bool) ($g['is_max_extra_window'] ?? false),
        ), $snap['grade_scales'] ?? []);

        $classifications = array_map(fn (array $r) => new ResultClassification(
            id: (int) $r['id'],
            name: (string) $r['name'],
            description: isset($r['description']) ? (string) $r['description'] : null,
            order: (int) $r['order'],
        ), $snap['result_classifications'] ?? []);

        return new GroupConfigSnapshot(
            groupId: $groupId,
            version: (int) ($snap['version'] ?? 1),
            parameters: (array) ($snap['parameters'] ?? []),
            stages: array_values($stages),
            gradeScale: array_values($bands),
            classifications: array_values($classifications),
        );
    }

    public function requiredDocumentsForStage(int $groupId, int $stageId): array
    {
        return $this->memo->remember("config.docs.$groupId.$stageId", fn () => $this->loadRequiredDocuments($groupId, $stageId));
    }

    /** @return list<RequiredDocumentDto> */
    private function loadRequiredDocuments(int $groupId, int $stageId): array
    {
        $ref = $this->groups->periodOf($groupId);
        if ($ref === null) {
            throw new ResourceNotFoundException("Kelompok $groupId tidak ditemukan.");
        }

        $stageBelongs = Stage::query()
            ->whereKey($stageId)
            ->where('academic_period_id', $ref->periodId)
            ->where('study_program_id', $ref->studyProgramId)
            ->exists();
        if (! $stageBelongs) {
            throw new ResourceNotFoundException("Tahap $stageId bukan tahap periode kelompok $groupId.");
        }

        return RequiredDocument::query()
            ->where('stage_id', $stageId)
            ->where('is_active', true)
            ->orderBy('id')
            ->get()
            ->map(fn (RequiredDocument $d) => new RequiredDocumentDto(
                id: $d->id,
                stageId: $d->stage_id,
                name: $d->name,
                allowedFormats: array_values(array_filter(array_map(
                    fn ($f) => strtolower(trim($f, " .\t")),
                    explode(',', $d->allowed_formats),
                ))),
                maxSizeMb: $d->max_size_mb,
                scope: $d->scope,
                isRequired: $d->is_required,
                turnitinLimit: $d->turnitin_limit,
                genaiLimit: $d->genai_limit,
            ))->values()->all();
    }

    /** @param array<string, mixed> $c */
    private function component(array $c): AssessmentComponent
    {
        $shares = array_map(fn (array $s) => new AssessorShare((string) $s['assessor_role'], (float) $s['share']), $c['assessor_shares'] ?? []);
        $rubric = array_map(fn (array $r) => new RubricCriterion(
            (string) $r['label'],
            isset($r['description']) ? (string) $r['description'] : null,
            (float) $r['max_score'],
        ), $c['rubric'] ?? []);

        return new AssessmentComponent(
            id: (int) $c['id'],
            parentId: isset($c['parent_id']) ? (int) $c['parent_id'] : null,
            phase: (string) $c['phase'],
            name: (string) $c['name'],
            weightPercent: (float) $c['weight'],
            responsibleRole: (string) $c['responsible_role'],
            shares: array_values($shares),
            rubric: array_values($rubric),
        );
    }
}
