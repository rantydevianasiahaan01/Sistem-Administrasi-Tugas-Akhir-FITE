<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Assessment\Services;

use App\Contracts\Modul1\Documents\SubmissionStatus as DocumentStatus;
use App\Contracts\Modul1\Files\FileAccessService;
use App\Contracts\Modul1\Groups\GroupSummary;
use App\Modules\Modul2\Features\Assessment\Data\ExamDefenseFileRow;
use App\Modules\Modul2\Features\Submissions\Data\SubmissionStatus;
use App\Modules\Modul2\Features\Submissions\Services\SubmissionService;
use App\Modules\Modul2\Features\Submissions\Services\SubmissionStore;
use App\Shared\Support\TanggalWib;
use DateTimeImmutable;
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
        private SubmissionService $submissions,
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
     * Daftar berkas sidang beserta status pratinjau per dosen (AC-F08.1-01): dokumen tahap dan bukti similarity
     * dari Modul 1 (DocumentReader), ditambah berkas yang diunggah mahasiswa saat pengajuan di Modul 2.
     * Berkas yang belum diunggah ikut tampil tetapi tidak dapat dipratinjau.
     *
     * @return list<ExamDefenseFileRow>
     */
    public function filesFor(
        GroupSummary $group,
        int $stageId,
        string $stageName,
        int $viewerId,
    ): array {
        $previewedKeys = $this->store->previewedExamFileKeys($group->id, $stageId, $viewerId);
        $isSeen = static fn (string $key): bool => in_array($key, $previewedKeys, true);

        $rows = [];
        foreach ($this->submissions->documentRows($group, $stageId, $viewerId) as $doc) {
            $rows[] = new ExamDefenseFileRow(
                key: $doc->key,
                label: $doc->documentName,
                fileName: $doc->isUploaded() ? $doc->fileName : '',
                sizeLabel: $doc->sizeLabel,
                requirementLabel: '',
                validationLabel: match ($doc->status) {
                    DocumentStatus::Approved => 'Disetujui di Modul 1',
                    DocumentStatus::PendingReview => 'Menunggu review di Modul 1',
                    DocumentStatus::RevisionNeeded => 'Perlu revisi di Modul 1',
                    DocumentStatus::NotUploaded => '',
                },
                fileId: $doc->fileId,
                previewed: $doc->isUploaded() && $isSeen($doc->key),
            );
        }

        // Saat mengajukan tanpa unggahan baru, berkas tahap dari Modul 1 dilampirkan; jangan tampilkan dua kali.
        $listedFileIds = array_filter(array_map(static fn (ExamDefenseFileRow $row): ?int => $row->fileId, $rows));

        $record = $this->store->find($group->id, $stageId);
        foreach ($record?->currentCycleFiles() ?? [] as $file) {
            if (in_array($file->fileId, $listedFileIds, true)) {
                continue;
            }

            $key = "pengajuan-{$file->id}";
            $rows[] = new ExamDefenseFileRow(
                key: $key,
                label: $file->label,
                fileName: $file->originalName,
                sizeLabel: $file->formattedSize(),
                requirementLabel: '',
                validationLabel: 'Diunggah mahasiswa saat pengajuan',
                fileId: $file->fileId > 0 ? $file->fileId : null,
                previewed: $file->fileId > 0 && $isSeen($key),
            );
        }

        return $rows;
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

        if ($selected === null || ! $selected->isAvailable()) {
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
}
