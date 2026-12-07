<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Titles\Services;

use App\Contracts\Modul1\Common\Reason;
use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\Notifications\NotificationData;
use App\Contracts\Modul1\Notifications\NotificationService;
use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul1\Features\Titles\Data\ProposalStatus;
use App\Modules\Modul1\Features\Titles\Models\TitleProposal;
use App\Modules\Modul1\Features\Titles\Models\Topic;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/** Topik dosen (FR-M03-01): dosen menawarkan, Koordinator memverifikasi/menolak, dosen atau Koordinator menutup. */
final class TopicService
{
    public function __construct(private readonly NotificationService $notifications) {}

    /** @param array{title:string, description:string, field:string} $data */
    public function save(User $lecturer, array $data, ?Topic $topic = null): Topic
    {
        if ($lecturer->account_type !== AccountType::Lecturer || $lecturer->study_program_id === null) {
            throw RuleViolationException::because([new Reason('not_lecturer', 'Hanya dosen prodi yang menawarkan topik.')]);
        }
        $errors = [];
        foreach (['title' => 'Judul topik', 'description' => 'Deskripsi', 'field' => 'Bidang'] as $k => $label) {
            if (trim((string) ($data[$k] ?? '')) === '') {
                $errors[$k] = "$label wajib diisi.";
            }
        }
        if (mb_strlen(trim((string) ($data['title'] ?? ''))) > 255) {
            $errors['title'] = 'Judul topik maksimal 255 karakter.';
        }
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
        if ($topic !== null && $topic->lecturer_id !== $lecturer->id) {
            abort(403);
        }
        if ($topic?->status === 'closed') {
            throw RuleViolationException::because([new Reason('topic_closed', 'Topik sudah ditutup.')]);
        }
        $topic ??= new Topic(['lecturer_id' => $lecturer->id, 'study_program_id' => $lecturer->study_program_id]);
        // Perubahan isi memerlukan verifikasi ulang.
        $topic->fill(['title' => trim($data['title']), 'description' => trim($data['description']), 'field' => trim($data['field']),
            'status' => 'pending', 'verified_by' => null, 'verified_at' => null, 'note' => null])->save();

        return $topic;
    }

    public function verify(User $coordinator, Topic $topic): void
    {
        $this->assertCoordinator($coordinator, $topic);
        $this->assertStatus($topic, ['pending']);
        $topic->forceFill(['status' => 'verified', 'verified_by' => $coordinator->id, 'verified_at' => now(), 'note' => null])->save();
        $this->tell($topic, 'topic_verified', 'Topik diverifikasi', "“{$topic->title}” kini tampil ke mahasiswa.");
    }

    public function reject(User $coordinator, Topic $topic, string $note): void
    {
        $this->assertCoordinator($coordinator, $topic);
        if (trim($note) === '') {
            throw ValidationException::withMessages(['note' => 'Alasan penolakan wajib diisi.']);
        }
        $this->assertStatus($topic, ['pending']);
        $topic->forceFill(['status' => 'rejected', 'verified_by' => $coordinator->id, 'verified_at' => now(), 'note' => trim($note)])->save();
        $this->tell($topic, 'topic_rejected', 'Topik ditolak', trim($note));
    }

    public function close(User $actor, Topic $topic): void
    {
        abort_unless($topic->lecturer_id === $actor->id || $actor->isCoordinatorOf($topic->study_program_id), 403);
        $this->assertStatus($topic, ['pending', 'verified']);
        $topic->forceFill(['status' => 'closed'])->save();
    }

    /** @return Collection<int, Topic> */
    public function forLecturer(int $lecturerId): Collection
    {
        return Topic::query()->where('lecturer_id', $lecturerId)->latest('id')->get();
    }

    /** @return Collection<int, Topic> */
    public function forProgram(int $programId, string $status = ''): Collection
    {
        return Topic::query()->with('lecturer')->where('study_program_id', $programId)
            ->when($status !== '', fn ($q) => $q->where('status', $status))->latest('id')->get();
    }

    /** Topik terverifikasi dan terbuka untuk mahasiswa (Route API GET /topics). @return Collection<int, Topic> */
    /**
     * Topik terverifikasi yang belum sedang diajukan kelompok lain (satu topik untuk satu kelompok).
     *
     * @return Collection<int, Topic>
     */
    public function available(int $programId, ?int $exceptGroupId = null): Collection
    {
        $taken = TitleProposal::query()->whereNotNull('topic_id')->whereIn('status', ProposalStatus::activeValues())
            ->when($exceptGroupId !== null, fn ($q) => $q->where('ta_group_id', '!=', $exceptGroupId))
            ->pluck('topic_id')->all();

        return $this->open($programId)->reject(fn (Topic $t) => in_array($t->id, $taken, true))->values();
    }

    public function open(int $programId): Collection
    {
        return Topic::query()->with('lecturer')->where('study_program_id', $programId)->where('status', 'verified')->orderBy('title')->get();
    }

    private function assertCoordinator(User $u, Topic $t): void
    {
        abort_unless($u->isCoordinatorOf($t->study_program_id), 403);
    }

    /** @param list<string> $allowed */
    private function assertStatus(Topic $t, array $allowed): void
    {
        if (! in_array($t->status, $allowed, true)) {
            throw RuleViolationException::because([new Reason('topic_status', 'Status topik tidak memungkinkan tindakan ini.')]);
        }
    }

    private function tell(Topic $t, string $type, string $title, string $body): void
    {
        $this->notifications->notify($t->lecturer_id, new NotificationData(type: $type, title: $title, body: $body,
            routeName: 'm1.topik.index', routeParams: [], dedupeKey: "$type:{$t->id}:".now()->timestamp));
    }
}
