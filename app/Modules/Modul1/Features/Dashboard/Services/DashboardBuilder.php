<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Dashboard\Services;

use App\Contracts\Modul1\Common\ResourceNotFoundException;
use App\Contracts\Modul1\Configuration\ConfigurationReader;
use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Contracts\Modul1\Groups\GroupLecturer;
use App\Contracts\Modul1\Groups\GroupMember;
use App\Contracts\Modul1\Groups\GroupRole;
use App\Contracts\Modul1\Groups\GroupSummary;
use App\Contracts\Modul1\MasterData\PeriodData;
use App\Contracts\Modul1\MasterData\PeriodReader;
use App\Contracts\Modul1\MasterData\RoomReader;
use App\Contracts\Modul1\Timeline\ActivityWindow;
use App\Contracts\Modul1\Timeline\TimelineWindowService;
use App\Contracts\Modul2\Assessment\AssessmentStatusProvider;
use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul1\Contracts\Announcements\AnnouncementFeed;
use App\Modules\Modul1\Contracts\Announcements\AnnouncementSummary;
use App\Modules\Modul1\Contracts\Documents\CoordinatorDocumentQueue;
use App\Modules\Modul1\Contracts\Grouping\GroupReader;
use App\Modules\Modul1\Contracts\Guidance\GuidanceProgressReader;
use App\Modules\Modul1\Contracts\Monitoring\GroupActivityReader;
use App\Modules\Modul1\Contracts\Registration\RegistrationQueueReader;
use App\Modules\Modul1\Contracts\Titles\TitleProposalReader;
use App\Modules\Modul1\Contracts\WeeklyReports\WeeklyReportReader;
use DateTimeImmutable;
use Illuminate\Routing\Router;
use Illuminate\Support\Carbon;

/**
 * Isi Beranda per peran akun (FR-M00-14; Route API v3 §4.5). Fitur komposisi (L5):
 * hanya membaca kontrak, tidak punya tabel, tidak dipakai fitur lain.
 *
 * - Semua: periode aktif prodi, timeline prodi (TimelineWindowService::between),
 *   pengumuman (AnnouncementFeed, maks. 5, disematkan di atas), pengingat ganti kata sandi.
 * - MHS: kartu kelompok (GroupAccessGate) + kemajuan penilaian Modul 2 (AssessmentStatusProvider).
 * - DSN: jumlah kelompok bimbingan / uji + daftar kelompok, usulan judul menunggu dosen.
 * - KOOR: antrean (pendaftaran menunggu verifikasi, usulan menunggu validasi, kelompok siap
 *   dipublikasikan, mahasiswa Layak belum berkelompok).
 * - BAAF: ringkasan lintas prodi (periode aktif + jumlah kelompok per prodi, akun nonaktif, ruangan aktif).
 */
final class DashboardBuilder
{
    private const TIMELINE_LIMIT = 4;

    public function __construct(
        private readonly PeriodReader $periods,
        private readonly RoomReader $rooms,
        private readonly GroupAccessGate $gate,
        private readonly GroupReader $groups,
        private readonly TitleProposalReader $titles,
        private readonly RegistrationQueueReader $registrations,
        private readonly TimelineWindowService $timeline,
        private readonly ConfigurationReader $configuration,
        private readonly AssessmentStatusProvider $assessments,
        private readonly Router $router,
        private readonly AnnouncementFeed $announcements,
        private readonly GuidanceProgressReader $guidance,
        private readonly WeeklyReportReader $reports,
        private readonly GroupActivityReader $activity,
        private readonly CoordinatorDocumentQueue $documentQueue,
    ) {}

    /** @return array<string, mixed> */
    public function build(User $user, ?DateTimeImmutable $now = null): array
    {
        $now ??= new DateTimeImmutable;
        $role = $user->account_type?->roleName();
        $period = $user->study_program_id !== null ? $this->periods->activePeriod($user->study_program_id) : null;

        $data = [
            'role' => $role,
            'role_label' => $user->account_type?->label(),
            'name' => $user->name,
            'period' => $this->period($period, $user),
            'password_reminder' => (bool) $user->must_change_password,
            'cards' => [],
            'group' => null,
            'groups' => [],
            'programs' => [],
            'assessments' => [],
            'announcements' => $this->announcements($user),
            'announcements_available' => true,
            'timeline' => $period !== null ? $this->timeline($period, $now) : [],
        ];

        return match ($user->account_type) {
            AccountType::Student => $this->forStudent($data, $user),
            AccountType::Lecturer => $this->forLecturer($data, $user),
            AccountType::Coordinator => $this->forCoordinator($data, $user, $period),
            AccountType::Baaf => $this->forBaaf($data),
            default => $data,
        };
    }

    /** @return list<array<string, mixed>> pengumuman Beranda (FR-M00-13, lewat kontrak internal AnnouncementFeed) */
    private function announcements(User $user): array
    {
        return array_map(static fn (AnnouncementSummary $a) => [
            'id' => $a->id,
            'category' => $a->category,
            'category_label' => $a->categoryLabel,
            'title' => $a->title,
            'excerpt' => $a->excerpt,
            'pinned' => $a->pinned,
            'published_at' => $a->publishedAt->format(DATE_ATOM),
            'expires_at' => $a->expiresAt->format('Y-m-d'),
            'attachment' => $a->attachmentFileId !== null
                ? ['file_id' => $a->attachmentFileId, 'name' => $a->attachmentName, 'size' => $a->attachmentSize]
                : null,
            'url' => $a->url,
        ], $this->announcements->latestFor($user->id));
    }

    /** @param array<string, mixed> $data */
    private function forStudent(array $data, User $user): array
    {
        // HTML v6 M01: sebelum berkelompok, kartu mengikuti status pendaftaran (belum daftar / menunggu / perbaikan / Layak).
        $period = $user->study_program_id !== null ? $this->periods->activePeriod($user->study_program_id) : null;
        $data['registration'] = $period !== null ? $this->registrations->summaryOf($user->id, $period->id) : null;

        foreach ($this->gate->summariesFor($user->id) as $g) {
            if ($this->gate->isMember($g->id, $user->id)) {
                $data['group'] = $this->groupCard($g);
                $data['assessments'] = $this->assessmentProgress($g->id);
                break;
            }
        }

        return $data;
    }

    /** @param array<string, mixed> $data */
    private function forLecturer(array $data, User $user): array
    {
        $supervised = 0;
        $examined = 0;
        $summaries = $this->gate->summariesFor($user->id);
        $ids = array_map(fn (GroupSummary $g) => $g->id, $summaries);
        $moms = $ids === [] ? [] : $this->guidance->coordinatorQueue($ids);
        $las = $ids === [] ? [] : $this->reports->coordinatorQueue($ids);
        foreach ($summaries as $g) {
            $roles = $this->gate->rolesIn($g->id, $user->id);
            $isPrimary = in_array(GroupRole::PrimarySupervisor, $roles, true);
            $isSupervisor = $isPrimary || in_array(GroupRole::SecondarySupervisor, $roles, true);
            $isExaminer = in_array(GroupRole::Examiner1, $roles, true) || in_array(GroupRole::Examiner2, $roles, true);
            $supervised += $isSupervisor ? 1 : 0;
            $examined += $isExaminer ? 1 : 0;
            $last = $isSupervisor ? $this->guidance->lastApprovedMeeting($g->id) : null;
            $data['groups'][] = [
                'id' => $g->id,
                'name' => $g->name,
                'title' => $g->currentTitle,
                'role_label' => implode(', ', array_map(fn (GroupRole $r) => $this->roleLabel($r), array_values(array_filter(
                    $roles, fn (GroupRole $r) => $r !== GroupRole::Member && $r !== GroupRole::Coordinator,
                )))),
                'url' => $this->url('m1.groups.workspace', ['group' => $g->id]),
                // Beranda Dosen (9 Des 2026): keadaan bimbingan dan persetujuan yang menunggu Pembimbing Utama.
                'members' => count($g->members),
                'supervisor' => $isSupervisor,
                'primary' => $isPrimary,
                'activity' => $isSupervisor && $g->supervisorsPublished ? $this->activity->activity($g)['status'] : null,
                'week' => $isSupervisor && $g->supervisorsPublished ? $this->reports->currentWeek($g) : null,
                'last_meeting' => $last ? Carbon::instance($last)->timezone(config('app.timezone'))->locale('id')->translatedFormat('j M Y') : null,
                'moms_pending' => $isPrimary ? ($moms[$g->id]['moms_pending'] ?? 0) : 0,
                'las_pending' => $isPrimary ? ($las[$g->id]['pending'] ?? 0) : 0,
                'moms_url' => $this->url('m1.groups.moms', ['group' => $g->id]),
                'las_url' => $this->url('m1.groups.weekly-reports', ['group' => $g->id]),
            ];
        }

        $pendingTitles = $user->study_program_id === null ? 0
            : $this->titles->countPendingForLecturer($this->groups->groupIdsInProgram($user->study_program_id), $user->id);

        $data['cards'] = [
            $this->card('supervised_groups', $supervised, "$supervised kelompok bimbingan", 'Pantau kemajuan dan dokumen kelompok yang Anda bimbing.', 'm1.lecturer.supervised'),
            $this->card('examined_groups', $examined, "$examined kelompok uji", 'Kelompok yang Anda uji pada seminar dan sidang.', 'm1.lecturer.examined'),
            $this->card('pending_title_proposals', $pendingTitles, "$pendingTitles usulan judul menunggu dosen", 'Ambil usulan judul di prodi Anda untuk menjadi calon Pembimbing 1.', 'm1.title-proposals.index'),
        ];

        return $data;
    }

    /** @param array<string, mixed> $data */
    private function forCoordinator(array $data, User $user, ?PeriodData $period): array
    {
        if ($user->study_program_id === null || $period === null) {
            $data['cards'] = [$this->card('no_active_period', 0, 'Belum ada periode aktif', 'Aktifkan periode akademik prodi di Master Data.', 'm1.master.periods')];

            return $data;
        }

        $groupIds = $this->groups->groupIdsInProgram($user->study_program_id, $period->id);
        $readyToPublish = 0;
        $grouped = 0;
        $readyNames = [];
        $selectedNotes = []; // HTML v6: "TAIF-4 dipilih Samuel Pardede, S.T., M.Kom."
        $published = [];
        foreach ($groupIds as $id) {
            $g = $this->gate->summary($id);
            $grouped += count($g->members);
            if ($g->supervisorsPublished) {
                $published[] = $g;
            }
            if ($g->currentTitle !== null && ! $g->supervisorsPublished) {
                $readyToPublish++;
                $readyNames[] = $g->name;
            }
            $p = $this->titles->activeForGroup($id);
            if ($p !== null && $p->status === 'selected') {
                $selectedNotes[] = $g->name.' dipilih '.($p->selectedByName ?? 'dosen');
            }
        }
        $pendingRegistrations = $this->registrations->pendingCount($period->id);
        $eligible = $this->registrations->eligibleCount($period->id);
        $ungrouped = max(0, $eligible - $grouped);
        $awaitingValidation = $this->titles->countByStatus($groupIds, 'selected');
        $publishedIds = array_map(fn (GroupSummary $g) => $g->id, $published);
        $momQueue = $this->guidance->coordinatorQueue($publishedIds);
        $laQueue = $this->reports->coordinatorQueue($publishedIds);
        $formsPending = array_sum(array_column($momQueue, 'forms_pending'));
        $momWaiting = array_sum(array_column($momQueue, 'moms_waiting'));
        $laWaiting = array_sum(array_column($laQueue, 'waiting'));
        $docWaiting = array_sum($this->documentQueue->waitingCounts($publishedIds));
        $noExaminers = count(array_filter($published, fn (GroupSummary $g) => ! in_array(GroupRole::Examiner1, array_map(fn ($l) => $l->role, $g->lecturers), true)));

        $data['cards'] = [
            $this->card('pending_registrations', $pendingRegistrations, "$pendingRegistrations pendaftaran menunggu verifikasi", 'Tinjau kelayakan pendaftaran TA mahasiswa.', 'm1.registrations.queue'),
            $this->card('ungrouped_students', $ungrouped, "$ungrouped mahasiswa Layak belum berkelompok", 'Bentuk kelompok dari mahasiswa yang sudah berstatus Layak.', 'm1.groups.create'),
            $this->card('awaiting_supervisor_validation', $awaitingValidation, "$awaitingValidation usulan menunggu validasi pembimbing", 'Setujui atau tolak dosen yang mengambil usulan judul.', 'm1.supervisors.validation'),
            $this->card('ready_to_publish', $readyToPublish, "$readyToPublish kelompok siap dipublikasikan", 'Judul sudah disetujui; publikasikan pembimbingnya.', 'm1.groups.index'),
        ];

        // Figma K01 "Perlu tindakan Anda" + "Seminar & Sidang · perlu tindakan". Angka fitur yang belum ada = 0.
        $names = $pendingRegistrations > 0 ? $this->registrations->pendingStudentNames($period->id) : [];
        $act = fn (string $label, int $n, string $desc, string $button, string $route) => [
            'label' => $label, 'count' => $n, 'description' => $desc, 'button' => $button, 'url' => $this->url($route),
        ];
        $data['actions'] = [
            $act('Verifikasi kelayakan pendaftaran', $pendingRegistrations,
                $names !== [] ? implode(', ', $names).($pendingRegistrations > count($names) ? ', dan lainnya' : '') : 'Tidak ada pendaftaran yang menunggu.', 'Buka Verifikasi', 'm1.registrations.queue'),
            $act('Validasi usulan judul & tetapkan pembimbing', $awaitingValidation,
                $selectedNotes !== [] ? implode(' · ', array_slice($selectedNotes, 0, 3)).(count($selectedNotes) > 3 ? ' · dan lainnya' : '') : ($awaitingValidation > 0 ? "$awaitingValidation usulan sudah dipilih dosen." : 'Belum ada usulan yang dipilih dosen.'), 'Validasi Judul', 'm1.supervisors.validation'),
            $act('Publikasikan pemetaan kelompok–judul–pembimbing', $readyToPublish,
                $readyToPublish > 0 ? implode(', ', array_slice($readyNames, 0, 4)).($readyToPublish > 4 ? ', dan lainnya' : '').' siap dipublikasikan' : 'Belum ada penetapan yang siap.', 'Buka Publikasi', 'm1.groups.index'),
            $act('Bentuk kelompok', $ungrouped, $ungrouped > 0 ? "$ungrouped mahasiswa Layak belum masuk kelompok" : 'Semua peserta Layak sudah berkelompok.', 'Buka Pemetaan', 'm1.groups.index'),
            $act('Validasi formulir bimbingan', $formsPending, $formsPending > 0 ? "$formsPending formulir/rekap bimbingan menunggu keputusan Anda." : 'Formulir/rekap bimbingan per fase dari kelompok.', 'Buka Formulir', 'm1.validasi-dokumen.index'),
            $act('Tetapkan dosen penguji', $noExaminers, 'Kelompok dengan pembimbing terpublikasi yang pengujinya belum dipublikasikan.', 'Buka Penetapan Penguji', 'm1.examiners.index'),
            $act('Validasi Turnitin & GenAI', 0, 'Belum ada hasil masuk.', 'Buka Turnitin', 'm1.validasi-dokumen.index'),
            $act('Validasi MoM, LA & LA MoM', $momWaiting + $laWaiting + $docWaiting, $momWaiting + $laWaiting + $docWaiting > 0
                ? "$momWaiting MoM, $laWaiting LA mingguan, dan $docWaiting LA MoM sudah disetujui pembimbing dan menunggu validasi Anda."
                : 'MoM dan LA yang disetujui Pembimbing 1 menunggu validasi Anda di sini. MoM dapat diberi feedback.', 'Buka Validasi', 'm1.validasi-mom.index'),
        ];

        // Ringkasan formal Beranda Koordinator (revisi 9 Des 2026): angka periode dan status bimbingan kelompok.
        $status = ['aktif' => 0, 'peringatan' => 0, 'tidak_aktif' => 0];
        foreach ($published as $g) {
            $a = $this->activity->activity($g)['status'];
            if (isset($status[$a])) {
                $status[$a]++;
            }
        }
        $data['overview'] = [
            'eligible' => $eligible,
            'grouped' => $grouped,
            'groups' => count($groupIds),
            'published' => count($published),
            'status' => $status,
            'monitoring_url' => $this->url('m1.monitoring.index'),
        ];

        $data['m2_actions'] = [
            $act('Penetapan dosen penguji (Kelompok › Penguji)', 0, '', 'Buka', 'm1.examiners.index'),
            $act('Approval pengajuan seminar/sidang', 0, '', 'Buka', 'm2.submissions.queue'),
            $act('Penjadwalan seminar/sidang (hari & sesi)', 0, '', 'Buka', 'm2.schedules.index'),
            $act('Nilai akhir', 0, '', 'Buka', 'm2.final-grades.index'),
        ];

        return $data;
    }

    /** @param array<string, mixed> $data */
    private function forBaaf(array $data): array
    {
        foreach ($this->periods->studyPrograms() as $p) {
            $active = $this->periods->activePeriod($p->id);
            $data['programs'][] = [
                'id' => $p->id,
                'code' => $p->code,
                'name' => $p->name,
                'active_period' => $active === null ? null : $active->name.' '.$this->semesterLabel($active->semester),
                'group_count' => $active === null ? 0 : count($this->groups->groupIdsInProgram($p->id, $active->id)),
            ];
        }

        // users adalah satu-satunya model lintas fitur (R2), boleh dibaca langsung.
        $inactive = User::query()->where('is_active', false)->count();
        $rooms = count($this->rooms->all());

        $data['cards'] = [
            $this->card('inactive_accounts', $inactive, "$inactive akun nonaktif", 'Tinjau dan aktifkan akun pengguna bila perlu.', 'm1.akun.index'),
            $this->card('active_rooms', $rooms, "$rooms ruangan aktif", 'Kelola ruangan untuk seminar dan sidang TA.', 'm1.master.rooms'),
        ];

        // Figma B01 (revisi HTML v6): empat angka + "Seminar, Sidang & Kelulusan · perlu tindakan".
        $submitted = 0;
        foreach ($data['programs'] as $p) {
            $active = $this->periods->activePeriod($p['id']);
            $submitted += $active === null ? 0 : $this->registrations->submittedCount($active->id);
        }
        $akun = $this->url('m1.akun.index');
        $data['stats'] = [
            ['key' => 'student_accounts', 'label' => 'Akun mahasiswa', 'value' => User::query()->where('account_type', AccountType::Student->value)->count(), 'note' => 'Kelola akun', 'url' => $akun],
            ['key' => 'lecturer_accounts', 'label' => 'Akun dosen', 'value' => User::query()->where('account_type', AccountType::Lecturer->value)->count(), 'note' => 'Kelola akun', 'url' => $akun],
            ['key' => 'inactive_accounts', 'label' => 'Akun nonaktif', 'value' => $inactive, 'note' => 'Tinjau akun nonaktif', 'url' => $akun],
            ['key' => 'registrations_submitted', 'label' => 'Pendaftaran masuk (FITE)', 'value' => $submitted, 'note' => 'Buka pendaftaran', 'url' => $this->url('m1.registrations.queue')],
        ];
        // Angka Modul 2 belum tersedia (Kelompok 5); tautan ke halaman BAAF Modul 2.
        $data['actions'] = [
            ['label' => 'Ruang & tautan Zoom', 'value' => 0, 'url' => $this->url('m2.schedules.index')],
            ['label' => 'Artefak menunggu verifikasi', 'value' => 0, 'url' => $this->url('m2.graduation.index')],
            ['label' => 'Surat siap diterbitkan', 'value' => 0, 'url' => $this->url('m2.graduation.letters')],
        ];
        $data['program_codes'] = array_column($data['programs'], 'code');

        return $data;
    }

    /** @return array<string, mixed> */
    private function groupCard(GroupSummary $g): array
    {
        $stageLabels = ['a' => 'Ruang a · Kelompok dibentuk', 'b' => 'Ruang b · Judul disetujui', 'c' => 'Ruang c · Pembimbing aktif'];

        return [
            'id' => $g->id,
            'name' => $g->name,
            'official_code' => $g->officialCode,
            'current_title' => $g->currentTitle,
            'room_stage' => $g->roomStage,
            'room_stage_label' => $stageLabels[$g->roomStage] ?? $g->roomStage,
            'supervisors_published' => $g->supervisorsPublished,
            'members' => array_map(fn (GroupMember $m) => ['student_id' => $m->studentId, 'name' => $m->name, 'username' => $m->username], $g->members),
            'lecturers' => array_map(fn (GroupLecturer $l) => [
                'lecturer_id' => $l->lecturerId, 'name' => $l->name, 'role' => $l->role->value, 'role_label' => $this->roleLabel($l->role),
            ], $g->lecturers),
            'url' => $this->url('m1.groups.workspace', ['group' => $g->id]),
        ];
    }

    /**
     * Kartu progres Modul 2 (Route API §4.5). NullAssessmentStatusProvider → semua tahap belum dimulai.
     *
     * @return list<array<string, mixed>>
     */
    private function assessmentProgress(int $groupId): array
    {
        try {
            $stages = $this->configuration->snapshotForGroup($groupId)->stages;
        } catch (ResourceNotFoundException) {
            return [];
        }
        $statuses = [];
        foreach ($this->assessments->forGroup($groupId) as $s) {
            $statuses[$s->stageId] = $s;
        }

        $result = [];
        foreach ($stages as $stage) {
            if (! $stage->isActive) {
                continue;
            }
            $s = $statuses[$stage->id] ?? null;
            $result[] = [
                'stage_id' => $stage->id,
                'name' => $stage->name,
                'order' => $stage->order,
                'phase' => $s?->phase->value ?? 'not_started',
                'scheduled_at' => $s?->scheduledAt?->format(DATE_ATOM),
                'result_label' => $s?->resultLabel,
            ];
        }
        usort($result, fn ($a, $b) => $a['order'] <=> $b['order']);

        return $result;
    }

    /**
     * Kegiatan timeline periode aktif: yang sedang berlangsung dan yang akan datang dulu
     * (maks. 4, sesuai desain Beranda); bila semua sudah lewat, empat terakhir.
     *
     * @return list<array<string, mixed>>
     */
    private function timeline(PeriodData $period, DateTimeImmutable $now): array
    {
        $items = array_map(fn (ActivityWindow $a) => [
            'activity_id' => $a->activityId,
            'name' => $a->name,
            'week_number' => $a->weekNumber,
            'starts_at' => $a->normalOpenAt?->format(DATE_ATOM),
            'ends_at' => ($a->extraCloseAt ?? $a->normalCloseAt)?->format(DATE_ATOM),
            'date_label' => $this->dateRange($a->normalOpenAt, $a->extraCloseAt ?? $a->normalCloseAt),
            'status' => $this->activityStatus($a, $now),
        ], $this->timeline->between($period->id, $period->startDate, $period->endDate->setTime(23, 59, 59)));

        $upcoming = array_values(array_filter($items, fn ($i) => $i['status'] !== 'done'));

        return array_slice($upcoming !== [] ? $upcoming : array_slice($items, -self::TIMELINE_LIMIT), 0, self::TIMELINE_LIMIT);
    }

    private function activityStatus(ActivityWindow $a, DateTimeImmutable $now): string
    {
        $in = fn (?DateTimeImmutable $o, ?DateTimeImmutable $c) => $o !== null && $c !== null && $now >= $o && $now <= $c;
        if ($in($a->normalOpenAt, $a->normalCloseAt) || $in($a->extraOpenAt, $a->extraCloseAt)) {
            return 'ongoing';
        }
        $end = $a->extraCloseAt ?? $a->normalCloseAt;

        return $end !== null && $now > $end ? 'done' : 'upcoming';
    }

    /** @return array<string, mixed>|null */
    private function period(?PeriodData $period, User $user): ?array
    {
        if ($user->study_program_id === null) {
            return null;
        }

        return $period === null
            ? ['id' => null, 'name' => null, 'semester_label' => null, 'status_label' => 'Belum ada periode aktif']
            : ['id' => $period->id, 'name' => $period->name, 'semester_label' => $this->semesterLabel($period->semester), 'status_label' => 'Periode aktif'];
    }

    /** @return array{key: string, count: int, title: string, description: string, route: string, url: ?string} */
    private function card(string $key, int $count, string $title, string $description, string $route): array
    {
        return ['key' => $key, 'count' => $count, 'title' => $title, 'description' => $description, 'route' => $route, 'url' => $this->url($route)];
    }

    /** URL bila route sudah didaftarkan fiturnya; null bila belum (kartu tampil tanpa tautan). */
    private function url(string $route, array $params = []): ?string
    {
        return $this->router->has($route) ? route($route, $params) : null;
    }

    private function dateRange(?DateTimeImmutable $from, ?DateTimeImmutable $to): string
    {
        $fmt = fn (DateTimeImmutable $d) => Carbon::instance($d)->timezone(config('app.timezone'))->locale('id')->translatedFormat('j M Y');

        return match (true) {
            $from !== null && $to !== null => $fmt($from).' – '.$fmt($to),
            $from !== null => $fmt($from),
            default => '-',
        };
    }

    private function semesterLabel(string $semester): string
    {
        return $semester === 'odd' ? 'Ganjil' : 'Genap';
    }

    private function roleLabel(GroupRole $role): string
    {
        return match ($role) {
            GroupRole::PrimarySupervisor => 'Pembimbing 1',
            GroupRole::SecondarySupervisor => 'Pembimbing 2',
            GroupRole::Examiner1 => 'Penguji 1',
            GroupRole::Examiner2 => 'Penguji 2',
            default => $role->value,
        };
    }
}
