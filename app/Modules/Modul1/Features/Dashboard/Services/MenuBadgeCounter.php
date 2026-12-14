<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Dashboard\Services;

use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Contracts\Modul1\MasterData\PeriodReader;
use App\Models\User;
use App\Modules\Modul1\Contracts\Documents\CoordinatorDocumentQueue;
use App\Modules\Modul1\Contracts\Grouping\GroupReader;
use App\Modules\Modul1\Contracts\Guidance\GuidanceProgressReader;
use App\Modules\Modul1\Contracts\Registration\RegistrationQueueReader;
use App\Modules\Modul1\Contracts\Titles\TitleProposalReader;
use App\Modules\Modul1\Contracts\WeeklyReports\WeeklyReportReader;
use App\Modules\Modul1\Contracts\Workspace\RoomActor;
use App\Modules\Modul2\Features\Graduation\Services\ArtifactWorkspace;
use App\Modules\Modul2\Features\Graduation\Services\BaafArtifactVerification;
use App\Modules\Modul2\Features\Graduation\Services\GraduationOverview;
use App\Modules\Modul2\Features\Graduation\Services\LetterIssuance;
use App\Modules\Modul2\Features\Graduation\Services\SupervisorArtifactReview;
use App\Modules\Modul2\Features\Revisions\Services\RevisionWorkspace;
use App\Modules\Modul2\Features\Scheduling\Services\BaafScheduleService;
use App\Modules\Modul2\Features\Scheduling\Services\CoordinatorScheduleService;
use App\Modules\Modul2\Features\Submissions\Data\SubmissionStatus;
use App\Modules\Modul2\Features\Submissions\Services\CoordinatorApprovalService;
use App\Modules\Modul2\Features\Submissions\Services\SubmissionService;
use App\Shared\Navigation\MenuBadgeSource;
use App\Shared\Support\DataVersion;
use App\Shared\Support\RequestMemo;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Angka lencana menu per peran (HTML v6 sidebar). Hanya angka yang datanya sudah ada di Modul 1;
 * fitur yang belum dibangun tidak diberi lencana (bukan angka palsu).
 *
 * - koordinator.pendaftaran : pendaftaran Menunggu Verifikasi periode aktif
 * - koordinator.topik       : topik usulan dosen prodi yang menunggu verifikasi Koordinator TA
 * - koordinator.pembimbing  : usulan dipilih dosen (perlu validasi) + kelompok siap publikasi pembimbing
 * - koordinator.validasi_mom : MoM yang disetujui Pembimbing Utama dan menunggu validasi Koordinator TA
 * - koordinator.validasi_la : LA yang disetujui Pembimbing 1 dan menunggu validasi Koordinator TA
 * - koordinator.validasi_dokumen : hasil Turnitin & GenAI dan dokumen asesmen yang menunggu Koordinator TA
 * - koordinator.penjadwalan : pengajuan seminar/sidang prodi yang menunggu jadwal Koordinator (Modul 2 M07,
 *                             CoordinatorScheduleService::pendingCount)
 * - baaf.ruang_zoom         : jadwal dari Koordinator yang menunggu ruang & tautan Zoom BAAF, seluruh prodi
 *                             (Modul 2 M07 F07.2, BaafScheduleService::pendingCount)
 * - baaf.verifikasi_artefak : kelompok yang artefak akhirnya disetujui Pembimbing 1 dan menunggu verifikasi BAAF
 *                             (Modul 2 M11, BaafArtifactVerification::pendingCount)
 * - baaf.penerbitan_surat   : jenis surat (STMS/SKL) per kelompok yang masih punya surat belum terkirim, kelompok
 *                             yang sudah menyelesaikan Sidang TA-II (Modul 2 M11, LetterIssuance::pendingCount)
 * - dosen.usulan            : usulan judul prodi yang menunggu dosen
 * - mahasiswa.pendaftaran   : 1 bila pendaftaran berstatus Perlu Perbaikan
 * - mahasiswa.ajuan         : 1 bila kelompok siap mengajukan seminar/sidang atau pengajuannya ditolak
 *                             (layanan Modul 2 F06.1, Kelompok 5; dihitung hanya bila layanannya tersedia)
 * - mahasiswa.revisi        : 1 bila kelompok masih harus mengunggah revisi (Modul 2 F09.2, PR #71)
 * - mahasiswa.artefak       : 1 bila checklist artefak akhir prodi masih harus diunggah/dikirim (Modul 2 F11.1,
 *                             ArtifactWorkspace::needsActionFor)
 * - mahasiswa.kelulusan_terkunci : 1 selama belum ada STMS/SKL terbit; dipakai kunci 'lock' menu Kelulusan & Surat (F11.3/F11.4)
 * - dosen.persetujuan       : pengajuan seminar/sidang yang menunggu persetujuan pembimbing (Modul 2 F06.3, PR #69)
 *                             ditambah kelompok yang artefak akhirnya menunggu Pembimbing 1 (Modul 2 F11.2,
 *                             SupervisorArtifactReview::pendingCountFor)
 * - dosen.revisi_dosen      : revisi yang menunggu keputusan dosen (Modul 2 F09.3, RevisionWorkspace::pendingCountFor)
 */
final class MenuBadgeCounter implements MenuBadgeSource
{
    public function __construct(
        private readonly PeriodReader $periods,
        private readonly RegistrationQueueReader $registrations,
        private readonly GroupReader $groups,
        private readonly GroupAccessGate $gate,
        private readonly TitleProposalReader $titles,
    ) {}

    public function counts(User $user, string $role): array
    {
        // Sidebar desktop dan laci mobile meminta lencana yang sama: hitung sekali per request.
        // Lintas permintaan disimpan di cache dengan kunci versi data: pindah halaman tanpa perubahan data
        // tidak menghitung ulang ±10 kueri lencana; begitu ada data berubah, versinya naik dan dihitung ulang.
        return app(RequestMemo::class)->remember("menu.badges.{$user->id}.$role", function () use ($user, $role) {
            $key = "menu-badges:{$user->id}:$role:v".app(DataVersion::class)->current();
            try {
                return Cache::remember($key, now()->addMinutes(5), fn () => $this->compute($user, $role));
            } catch (Throwable) {
                return $this->compute($user, $role);
            }
        });
    }

    /**
     * Menu Kelompok Bimbingan (13 Des 2026): yang menunggu tindakan dosen di kelompok bimbingannya, yaitu dokumen
     * menunggu review pembimbing, serta MoM dan LA mingguan menunggu persetujuan (sama dengan lencana tab ruang kelompok).
     */
    private function kelompokBimbingan(User $user): int
    {
        if ($user->study_program_id === null) {
            return 0;
        }
        $n = 0;
        foreach ($this->groups->groupIdsInProgram((int) $user->study_program_id) as $id) {
            if (! $this->gate->isPrimarySupervisor($id, $user->id) && ! $this->gate->isSecondarySupervisor($id, $user->id)) {
                continue;
            }
            $group = $this->gate->summary($id);
            if (! $group->supervisorsPublished) {
                continue;
            }
            $actor = RoomActor::of($this->gate, $group, $user);
            $n += app(GuidanceProgressReader::class)->pendingFor($actor) + app(WeeklyReportReader::class)->pendingFor($actor)
                + DB::table('document_submissions')->where('ta_group_id', $id)->where('status', 'pending_review')->count();
        }

        return $n;
    }

    /** @return array<string, int> */
    private function compute(User $user, string $role): array
    {
        try {
            return match ($role) {
                'koordinator' => $this->coordinator($user) + ($user->study_program_id === null ? [] : ['topik' => $this->titles->countPendingTopics($user->study_program_id)])
                + ['approval' => $this->approval($user), 'penjadwalan' => $this->penjadwalan($user)],
                'dosen' => ($user->study_program_id === null ? [] : [
                    'usulan' => $this->titles->countPendingForLecturer($this->groups->groupIdsInProgram($user->study_program_id), $user->id),
                ]) + ['persetujuan' => $this->persetujuan($user), 'revisi_dosen' => $this->revisiDosen($user), 'bimbingan' => $this->kelompokBimbingan($user)],
                'mahasiswa' => $this->student($user),
                'baaf' => ['ruang_zoom' => $this->ruangZoom($user)] + $this->kelulusanBaaf(),
                default => [],
            };
        } catch (Throwable) {
            return []; // lencana tidak boleh menggagalkan halaman
        }
    }

    /** @return array<string, int> */
    private function coordinator(User $user): array
    {
        $period = $user->study_program_id === null ? null : $this->periods->activePeriod($user->study_program_id);
        if ($period === null) {
            return [];
        }
        $ids = $this->groups->groupIdsInProgram($user->study_program_id, $period->id);
        $ready = $this->groups->countAwaitingSupervisors($user->study_program_id, $period->id);

        return [
            'pendaftaran' => $this->registrations->pendingCount($period->id),
            'pembimbing' => $this->titles->countByStatus($ids, 'selected') + $ready,
            'validasi_mom' => $this->validasiMom($ids),
            'validasi_la' => $this->validasiLa($ids),
            'validasi_dokumen' => $this->validasiDokumen($ids),
        ];
    }

    /**
     * MoM yang menunggu validasi Koordinator TA, hanya kelompok yang pembimbingnya sudah dipublikasikan
     * (sama dengan antrean halaman Validasi MoM).
     *
     * @param  list<int>  $ids
     */
    private function validasiMom(array $ids): int
    {
        $ids = array_values(array_filter($ids, fn ($id) => $this->gate->summary($id)->supervisorsPublished));
        if ($ids === []) {
            return 0;
        }

        return (int) array_sum(array_column(app(GuidanceProgressReader::class)->coordinatorQueue($ids), 'moms_waiting'));
    }

    /**
     * LA yang menunggu validasi Koordinator TA (sama dengan antrean halaman Validasi LA Mingguan).
     *
     * @param  list<int>  $ids
     */
    private function validasiLa(array $ids): int
    {
        $ids = array_values(array_filter($ids, fn ($id) => $this->gate->summary($id)->supervisorsPublished));
        if ($ids === [] || ! app()->bound(WeeklyReportReader::class)) {
            return 0;
        }

        return (int) array_sum(array_column(app(WeeklyReportReader::class)->coordinatorQueue($ids), 'waiting'));
    }

    /**
     * Hasil Turnitin & GenAI dan dokumen asesmen bertanda "divalidasi Koordinator TA" yang menunggu
     * (jumlah tab halaman Validasi Dokumen).
     *
     * @param  list<int>  $ids
     */
    private function validasiDokumen(array $ids): int
    {
        $ids = array_values(array_filter($ids, fn ($id) => $this->gate->summary($id)->supervisorsPublished));
        if ($ids === []) {
            return 0;
        }

        return app(CoordinatorDocumentQueue::class)->similarityWaitingCount($ids)
            + (int) array_sum(app(CoordinatorDocumentQueue::class)->waitingCounts($ids));
    }

    /** @return array<string, int> */
    private function student(User $user): array
    {
        $period = $user->study_program_id === null ? null : $this->periods->activePeriod($user->study_program_id);

        return ($period === null ? [] : ['pendaftaran' => $this->registrations->statusOf($user->id, $period->id) === 'needs_fix' ? 1 : 0])
            + ['ajuan' => $this->ajuan($user), 'revisi' => $this->revisi($user)]
            + $this->kelulusan($user);
    }

    /**
     * Sama dengan lencana tab halaman Persetujuan Kelompok 5: SubmissionService::supervisorPendingCount (PR #69)
     * ditambah antrean artefak akhir Pembimbing 1 (F11.2) dan revisi yang menunggu keputusan dosen (temuan demo 26).
     */
    private function persetujuan(User $user): int
    {
        $count = $this->revisiDosen($user);
        foreach ([SubmissionService::class => 'supervisorPendingCount', SupervisorArtifactReview::class => 'pendingCountFor'] as $svc => $method) {
            try {
                $count += class_exists($svc) ? (int) app($svc)->{$method}($user) : 0;
            } catch (Throwable) {
                // lencana tidak boleh menggagalkan halaman
            }
        }

        return $count;
    }

    /** Sama dengan tab halaman Penjadwalan Kelompok 5 (M07): total antrean "Perlu dijadwalkan". */
    /** Pengajuan seminar/sidang yang menunggu approval Koordinator TA (menu Approval Pengajuan, Kelompok 5 F06). */
    private function approval(User $user): int
    {
        $svc = CoordinatorApprovalService::class;
        try {
            return class_exists($svc) ? count(app($svc)->pendingItems($user)) : 0;
        } catch (Throwable) {
            return 0;
        }
    }

    private function penjadwalan(User $user): int
    {
        $svc = CoordinatorScheduleService::class;
        try {
            return class_exists($svc) ? (int) app($svc)->pendingCount($user) : 0;
        } catch (Throwable) {
            return 0;
        }
    }

    /** Sama dengan tab halaman Ruang & Tautan Zoom Kelompok 5 (M07): total antrean "Perlu ruang & tautan Zoom". */
    private function ruangZoom(User $user): int
    {
        $svc = BaafScheduleService::class;
        try {
            return class_exists($svc) ? (int) app($svc)->pendingCount($user) : 0;
        } catch (Throwable) {
            return 0;
        }
    }

    /** Sama dengan sidebar Kelompok 5: RevisionWorkspace::needsUploadForGroup (revisi tersimpan di PostgreSQL). */
    private function revisi(User $user): int
    {
        $svc = SubmissionService::class;
        $store = RevisionWorkspace::class;
        if (! class_exists($svc) || ! class_exists($store)) {
            return 0;
        }
        try {
            $group = app($svc)->resolveStudentGroup($user);

            return $group !== null && app($store)->needsUploadForGroup($group->id) ? 1 : 0;
        } catch (Throwable) {
            return 0;
        }
    }

    /** Logika lencana "Pengajuan Seminar/Sidang" sama dengan sidebar Kelompok 5 (PR #56). */
    private function ajuan(User $user): int
    {
        $svc = SubmissionService::class;
        if (! class_exists($svc)) {
            return 0;
        }
        try {
            $s = app($svc);
            $group = $s->resolveStudentGroup($user);
            if ($group === null) {
                return 0;
            }
            $stage = $s->activeStageForGroup($group);
            $existing = $stage->isBackedByContract ? $s->findSubmission($group->id, $stage->id) : null;
            $gate = ($stage->isActive() && $stage->isBackedByContract) ? $s->evaluateGate($group->id, $stage->id) : null;

            return (($existing === null && $gate !== null && $gate->passed)
                || $existing?->status === SubmissionStatus::Rejected) ? 1 : 0;
        } catch (Throwable) {
            return 0;
        }
    }

    /**
     * Lencana Artefak Akhir dan gembok Kelulusan & Surat (Modul 2 M11, Kelompok 5).
     *
     * @return array<string, int>
     */
    private function kelulusan(User $user): array
    {
        if (! class_exists(ArtifactWorkspace::class) || ! class_exists(GraduationOverview::class)) {
            return [];
        }
        try {
            return [
                'artefak' => app(ArtifactWorkspace::class)->needsActionFor($user),
                'kelulusan_terkunci' => app(GraduationOverview::class)->hasLetter($user->id) ? 0 : 1,
            ];
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * Lencana Verifikasi Artefak dan Penerbitan Surat BAAF (Modul 2 M11, Kelompok 5): sama dengan lencana tab
     * halaman masing-masing, berkurang begitu artefak diverifikasi atau surat dikirim.
     *
     * @return array<string, int>
     */
    private function kelulusanBaaf(): array
    {
        $counts = [];
        foreach (['verifikasi_artefak' => BaafArtifactVerification::class, 'penerbitan_surat' => LetterIssuance::class] as $key => $svc) {
            try {
                $counts[$key] = class_exists($svc) ? (int) app($svc)->pendingCount() : 0;
            } catch (Throwable) {
                $counts[$key] = 0; // lencana tidak boleh menggagalkan halaman
            }
        }

        return $counts;
    }

    /** Sama dengan sidebar Kelompok 5 (F09.3): revisi menunggu keputusan dosen yang login. */
    private function revisiDosen(User $user): int
    {
        $store = RevisionWorkspace::class;
        try {
            return class_exists($store) ? (int) app($store)->pendingCountFor($user->id) : 0;
        } catch (Throwable) {
            return 0;
        }
    }
}
