<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Assessment\Services;

use App\Contracts\Modul1\Fakes\SampleData;
use App\Contracts\Modul1\Files\FileAccessService;
use App\Contracts\Modul1\Groups\GroupSummary;
use App\Modules\Modul2\Features\Assessment\Data\ExamDefenseFileRow;
use App\Modules\Modul2\Features\Submissions\Data\SubmissionStatus;
use App\Modules\Modul2\Features\Submissions\Services\SubmissionStore;
use App\Shared\Support\TanggalWib;
use App\Shared\Support\UkuranBerkas;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Layanan pemuatan, pratinjau, dan pencatatan audit trail berkas sidang
 * pada tab "Berkas sidang" di Ruang Ujian dosen (F08.1 / Tahap 2 F06).
 */
final readonly class ExamDefenseFilesService
{
    public function __construct(
        private SubmissionStore $store,
        private FileAccessService $fileAccess,
    ) {}

    /**
     * Menentukan apakah mahasiswa kelompok sudah mengirim pengajuan pada tahap ini.
     */
    public function hasSubmission(
        int $groupId,
        int $stageId,
        ?string $dbSubmissionStatus,
        string $simulasi = '',
    ): bool {
        if ($simulasi === 'kosong') {
            return false;
        }

        if ($simulasi === 'berkas') {
            return true;
        }

        if ($this->store->find($groupId, $stageId) !== null) {
            return true;
        }

        return $dbSubmissionStatus !== null && $dbSubmissionStatus !== 'gate_failed';
    }

    /**
     * Berkas sidang baru boleh dibuka setelah jadwal diterbitkan BAAF (AC-F08.1-03, BR-08).
     * Mode simulasi "berkas" meniru kondisi jadwal sudah terbit pada pengujian tampilan.
     */
    public function scheduleOpen(?string $scheduleStatus, string $simulasi = ''): bool
    {
        return $scheduleStatus === 'published' || $simulasi === 'berkas';
    }

    /**
     * Badge status kanan atas kartu Peran pada Ruang Ujian beserta penanda apakah jadwal sudah terbit.
     *
     * @return array{label: string, class: string, beforeSchedule: bool}
     */
    public function statusBadge(
        bool $closed,
        int $groupId,
        int $stageId,
        ?string $dbSubmissionStatus,
        string $simulasi = '',
    ): array {
        if ($closed || $dbSubmissionStatus === 'completed') {
            return [
                'label' => 'Selesai',
                'class' => 'bg-[#F0FDF4] text-[#166534]',
                'beforeSchedule' => false,
            ];
        }

        if ($simulasi === 'kosong') {
            return [
                'label' => 'Siap diajukan',
                'class' => 'bg-[#F1F5F9] text-[#334155]',
                'beforeSchedule' => true,
            ];
        }

        $storeRecord = $this->store->find($groupId, $stageId);
        if ($storeRecord !== null) {
            return match ($storeRecord->status) {
                SubmissionStatus::PendingSupervisor => [
                    'label' => 'Menunggu Pembimbing',
                    'class' => 'bg-[#FFFBEB] text-[#92400E]',
                    'beforeSchedule' => true,
                ],
                SubmissionStatus::PendingBaaf => [
                    'label' => 'Menunggu BAAF',
                    'class' => 'bg-[#FFFBEB] text-[#92400E]',
                    'beforeSchedule' => true,
                ],
                SubmissionStatus::PendingCoordinator => [
                    'label' => 'Menunggu Koordinator',
                    'class' => 'bg-[#FFFBEB] text-[#92400E]',
                    'beforeSchedule' => true,
                ],
                SubmissionStatus::Approved => $dbSubmissionStatus === 'scheduled'
                    ? [
                        'label' => 'Terjadwal',
                        'class' => 'bg-[#ECFEFF] text-[#155E75]',
                        'beforeSchedule' => false,
                    ]
                    : [
                        'label' => 'Siap Dijadwalkan',
                        'class' => 'bg-[#EFF6FF] text-[#1D4ED8]',
                        'beforeSchedule' => true,
                    ],
                SubmissionStatus::Rejected => [
                    'label' => 'Ditolak',
                    'class' => 'bg-[#FFF1F2] text-[#BE123C]',
                    'beforeSchedule' => true,
                ],
            };
        }

        if ($simulasi === 'berkas') {
            return [
                'label' => 'Menunggu Pembimbing',
                'class' => 'bg-[#FFFBEB] text-[#92400E]',
                'beforeSchedule' => true,
            ];
        }

        if ($dbSubmissionStatus !== null) {
            return match ($dbSubmissionStatus) {
                'submitted', 'gate_passed' => [
                    'label' => 'Menunggu Pembimbing',
                    'class' => 'bg-[#FFFBEB] text-[#92400E]',
                    'beforeSchedule' => true,
                ],
                'supervisor_approved' => [
                    'label' => 'Menunggu Koordinator',
                    'class' => 'bg-[#FFFBEB] text-[#92400E]',
                    'beforeSchedule' => true,
                ],
                'ready_to_schedule' => [
                    'label' => 'Siap Dijadwalkan',
                    'class' => 'bg-[#EFF6FF] text-[#1D4ED8]',
                    'beforeSchedule' => true,
                ],
                'rejected', 'gate_failed' => [
                    'label' => 'Ditolak',
                    'class' => 'bg-[#FFF1F2] text-[#BE123C]',
                    'beforeSchedule' => true,
                ],
                default => [
                    'label' => 'Terjadwal',
                    'class' => 'bg-[#ECFEFF] text-[#155E75]',
                    'beforeSchedule' => false,
                ],
            };
        }

        return [
            'label' => 'Siap diajukan',
            'class' => 'bg-[#F1F5F9] text-[#334155]',
            'beforeSchedule' => true,
        ];
    }

    /**
     * Daftar 7 berkas sidang beserta status pratinjau per dosen.
     *
     * @return list<ExamDefenseFileRow>
     */
    public function filesFor(
        GroupSummary $group,
        int $stageId,
        string $stageName,
        int $viewerId,
    ): array {
        $code = $group->officialCode;
        $isTa2 = $stageName === 'Seminar Hasil' || $stageName === 'Sidang TA-II' || $stageId === SampleData::STAGE_SIDANG;
        $formPhase = $isTa2 ? 'TA-II' : 'TA-I';
        $formCode = $isTa2 ? 'TA2' : 'TA1';
        $approvedInfo = 'disetujui pembimbing di Modul 1 · 25 Nov 2026 · 19.00 WIB';

        [$customMainName, $customMainSize, $customMainFileId] = $this->resolveCustomMainFile($group->id, $stageId);
        $previewedKeys = $this->store->previewedExamFileKeys($group->id, $stageId, $viewerId);
        $isSeen = static fn (string $key): bool => in_array($key, $previewedKeys, true);

        if ($isTa2) {
            return [
                new ExamDefenseFileRow(
                    key: 'naskah_ta',
                    label: 'Laporan Tugas Akhir',
                    fileName: $customMainName ?? "Laporan_TA_{$code}_v3.pdf",
                    sizeLabel: $customMainSize ?? '1 KB',
                    requirementLabel: 'Wajib',
                    validationLabel: $approvedInfo,
                    fileId: $customMainFileId ?? SampleData::documentFileId($group->id, 3),
                    previewed: $isSeen('naskah_ta'),
                ),
                new ExamDefenseFileRow(
                    key: 'la_mom',
                    label: $stageName === 'Seminar Hasil' ? 'LA MoM Semhas' : 'LA MoM Sidang TA-II',
                    fileName: "TA2_LA_MoM_Sidang_{$code}.pdf",
                    sizeLabel: '1 KB',
                    requirementLabel: 'Wajib',
                    validationLabel: $approvedInfo,
                    fileId: null,
                    previewed: $isSeen('la_mom'),
                ),
                new ExamDefenseFileRow(
                    key: 'surat_siap_maju',
                    label: 'Surat Pernyataan Siap Maju',
                    fileName: "TA2_Surat_Pernyataan_Siap_Maju_{$code}.pdf",
                    sizeLabel: '1 KB',
                    requirementLabel: 'Wajib',
                    validationLabel: $approvedInfo,
                    fileId: null,
                    previewed: $isSeen('surat_siap_maju'),
                ),
                new ExamDefenseFileRow(
                    key: 'slide_presentasi',
                    label: 'Slide Presentasi (EN)',
                    fileName: "TA2_Slide_Presentasi_{$code}.pdf",
                    sizeLabel: '1 KB',
                    requirementLabel: 'Opsional',
                    validationLabel: $approvedInfo,
                    fileId: null,
                    previewed: $isSeen('slide_presentasi'),
                ),
                new ExamDefenseFileRow(
                    key: 'turnitin',
                    label: 'Hasil Turnitin (similarity)',
                    fileName: "Turnitin_Laporan_TA_{$code}_v3.pdf",
                    sizeLabel: '1 KB',
                    requirementLabel: '',
                    validationLabel: 'Similarity 9% (batas 15%) · divalidasi Koordinator',
                    fileId: SampleData::proofFileId('turnitin', $group->id, 3),
                    previewed: $isSeen('turnitin'),
                ),
                new ExamDefenseFileRow(
                    key: 'genai',
                    label: 'Hasil deteksi GenAI',
                    fileName: "GenAI_Laporan_TA_{$code}_v3.pdf",
                    sizeLabel: '1 KB',
                    requirementLabel: '',
                    validationLabel: 'GenAI 5% (batas 10%) · divalidasi Koordinator',
                    fileId: SampleData::proofFileId('genai', $group->id, 3),
                    previewed: $isSeen('genai'),
                ),
                new ExamDefenseFileRow(
                    key: 'formulir_bimbingan',
                    label: "Formulir bimbingan {$formPhase}",
                    fileName: "Formulir_Bimbingan_{$code}_{$formCode}.pdf",
                    sizeLabel: '1 KB',
                    requirementLabel: '',
                    validationLabel: 'Disetujui Koordinator di Modul 1',
                    fileId: null,
                    previewed: $isSeen('formulir_bimbingan'),
                ),
            ];
        }

        return [
            new ExamDefenseFileRow(
                key: 'proposal_ta',
                label: 'Proposal TA',
                fileName: $customMainName ?? "Proposal_{$code}_v3.pdf",
                sizeLabel: $customMainSize ?? '1 KB',
                requirementLabel: 'Wajib',
                validationLabel: $approvedInfo,
                fileId: $customMainFileId ?? SampleData::documentFileId($group->id, 1),
                previewed: $isSeen('proposal_ta'),
            ),
            new ExamDefenseFileRow(
                key: 'la_mom',
                label: 'LA MoM Sempro',
                fileName: "Sempro_LA_MoM_Sempro_{$code}.pdf",
                sizeLabel: '1 KB',
                requirementLabel: 'Wajib',
                validationLabel: $approvedInfo,
                fileId: null,
                previewed: $isSeen('la_mom'),
            ),
            new ExamDefenseFileRow(
                key: 'surat_siap_maju',
                label: 'Surat Pernyataan Siap Maju',
                fileName: "Sempro_Surat_Pernyataan_Siap_Maju_{$code}.pdf",
                sizeLabel: '1 KB',
                requirementLabel: 'Wajib',
                validationLabel: $approvedInfo,
                fileId: null,
                previewed: $isSeen('surat_siap_maju'),
            ),
            new ExamDefenseFileRow(
                key: 'slide_presentasi',
                label: 'Slide Presentasi (EN)',
                fileName: "Sempro_Slide_Presentasi_{$code}.pdf",
                sizeLabel: '1 KB',
                requirementLabel: 'Opsional',
                validationLabel: $approvedInfo,
                fileId: null,
                previewed: $isSeen('slide_presentasi'),
            ),
            new ExamDefenseFileRow(
                key: 'turnitin',
                label: 'Hasil Turnitin (similarity)',
                fileName: "Turnitin_Proposal_{$code}_v3.pdf",
                sizeLabel: '1 KB',
                requirementLabel: '',
                validationLabel: 'Similarity 12% (batas 20%) · divalidasi Koordinator',
                fileId: SampleData::proofFileId('turnitin', $group->id, 1),
                previewed: $isSeen('turnitin'),
            ),
            new ExamDefenseFileRow(
                key: 'genai',
                label: 'Hasil deteksi GenAI',
                fileName: "GenAI_Proposal_{$code}_v3.pdf",
                sizeLabel: '1 KB',
                requirementLabel: '',
                validationLabel: 'GenAI 6% (batas 10%) · divalidasi Koordinator',
                fileId: SampleData::proofFileId('genai', $group->id, 1),
                previewed: $isSeen('genai'),
            ),
            new ExamDefenseFileRow(
                key: 'formulir_bimbingan',
                label: "Formulir bimbingan {$formPhase}",
                fileName: "Formulir_Bimbingan_{$code}_{$formCode}.pdf",
                sizeLabel: '1 KB',
                requirementLabel: '',
                validationLabel: 'Disetujui Koordinator di Modul 1',
                fileId: null,
                previewed: $isSeen('formulir_bimbingan'),
            ),
        ];
    }

    /**
     * Menandai berkas sebagai sudah dipratinjau dan mencatat aksi pratinjau ke audit trail.
     *
     * @return array{file: ExamDefenseFileRow, signedUrl: ?string, previewedAtWib: string}|null
     */
    public function recordPreview(
        GroupSummary $group,
        int $stageId,
        string $stageName,
        ?int $scheduleId,
        int $userId,
        string $userName,
        string $role,
        string $roleLabel,
        string $fileKey,
    ): ?array {
        $files = $this->filesFor($group, $stageId, $stageName, $userId);
        $selected = null;
        foreach ($files as $item) {
            if ($item->key === $fileKey) {
                $selected = $item;
                break;
            }
        }

        if ($selected === null) {
            return null;
        }

        $now = new DateTimeImmutable;
        $previewedAtWib = str_replace(', ', ' · ', TanggalWib::tanggalWaktu($now));

        $this->store->markExamFilePreviewed($group->id, $stageId, $userId, $fileKey);
        $auditEntry = [
            'action' => 'exam_defense_file_previewed',
            'groupId' => $group->id,
            'groupCode' => $group->officialCode,
            'stageId' => $stageId,
            'stageName' => $stageName,
            'scheduleId' => $scheduleId,
            'userId' => $userId,
            'userName' => $userName,
            'role' => $role,
            'roleLabel' => $roleLabel,
            'fileKey' => $selected->key,
            'fileLabel' => $selected->label,
            'fileName' => $selected->fileName,
            'previewedAt' => $now->format(DATE_ATOM),
            'previewedAtWib' => $previewedAtWib,
        ];
        $this->store->appendExamPreviewAuditLog($auditEntry);
        Log::info('Pratinjau berkas sidang tercatat pada audit trail.', $auditEntry);

        $signedUrl = null;
        if ($selected->fileId !== null) {
            try {
                $signedUrl = $this->fileAccess->previewUrl($selected->fileId, $userId)->url;
            } catch (Throwable) {
                $signedUrl = null;
            }
        }

        $updated = new ExamDefenseFileRow(
            key: $selected->key,
            label: $selected->label,
            fileName: $selected->fileName,
            sizeLabel: $selected->sizeLabel,
            requirementLabel: $selected->requirementLabel,
            validationLabel: $selected->validationLabel,
            fileId: $selected->fileId,
            previewed: true,
        );

        return [
            'file' => $updated,
            'signedUrl' => $signedUrl,
            'previewedAtWib' => $previewedAtWib,
        ];
    }

    public function resetPreviews(int $groupId, int $stageId, int $userId): void
    {
        $this->store->resetExamFilePreviews($groupId, $stageId, $userId);
    }

    /**
     * @return array{0: ?string, 1: ?string, 2: ?int}
     */
    private function resolveCustomMainFile(int $groupId, int $stageId): array
    {
        $storeRecord = $this->store->find($groupId, $stageId);
        if ($storeRecord !== null) {
            $cycleFiles = $storeRecord->currentCycleFiles();
            if ($cycleFiles !== []) {
                $first = $cycleFiles[0];

                return [$first->originalName, $first->formattedSize(), $first->fileId > 0 ? $first->fileId : null];
            }
        }

        if (config('modul1.contracts') === 'fake') {
            return [null, null, null];
        }

        try {
            $dbFile = DB::table('submission_files as sf')
                ->join('assessment_submissions as a', 'a.id', '=', 'sf.assessment_submission_id')
                ->join('files as f', 'f.id', '=', 'sf.file_id')
                ->where('a.ta_group_id', $groupId)
                ->where('a.stage_id', $stageId)
                ->orderByDesc('sf.cycle')
                ->orderBy('sf.id')
                ->first(['f.id', 'f.original_name', 'f.size']);

            if ($dbFile !== null) {
                return [
                    (string) $dbFile->original_name,
                    UkuranBerkas::format((int) $dbFile->size),
                    (int) $dbFile->id,
                ];
            }
        } catch (Throwable) {
            // Fallback ke berkas contoh bila tabel belum terisi atau mode pengujian tanpa DB.
        }

        return [null, null, null];
    }
}
