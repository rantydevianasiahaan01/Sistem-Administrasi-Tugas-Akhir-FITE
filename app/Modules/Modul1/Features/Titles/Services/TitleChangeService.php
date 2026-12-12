<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Titles\Services;

use App\Contracts\Modul1\Common\Reason;
use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Contracts\Modul1\Groups\GroupRole;
use App\Contracts\Modul1\Notifications\NotificationData;
use App\Contracts\Modul1\Notifications\NotificationService;
use App\Modules\Modul1\Contracts\Grouping\GroupTitleWriter;
use App\Modules\Modul1\Features\Titles\Models\TitleChangeRequest;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Ganti judul (FR-M03-08): anggota mengajukan judul baru + alasan; Pembimbing kelompok menyetujui atau menolak.
 * Disetujui → judul kelompok diperbarui lewat GroupTitleWriter; judul lama tetap di riwayat pengajuan.
 */
final class TitleChangeService
{
    public function __construct(
        private readonly GroupAccessGate $gate,
        private readonly GroupTitleWriter $titles,
        private readonly NotificationService $notifications,
    ) {}

    /** @param array{new_title:string, reason:string, new_scope?:string|null} $data */
    public function request(int $groupId, int $userId, array $data): TitleChangeRequest
    {
        abort_unless($this->gate->isMember($groupId, $userId), 403);
        $g = $this->gate->summary($groupId);
        if ($g->currentTitle === null || ! $g->supervisorsPublished) {
            throw RuleViolationException::because([new Reason('no_title', 'Ganti judul tersedia setelah judul disetujui dan pembimbing dipublikasikan.')]);
        }
        $new = trim((string) ($data['new_title'] ?? ''));
        $errors = [];
        if ($new === '' || mb_strlen($new) > 255) {
            $errors['new_title'] = 'Judul baru wajib diisi (maks. 255 karakter).';
        } elseif (mb_strtolower($new) === mb_strtolower($g->currentTitle)) {
            $errors['new_title'] = 'Judul baru sama dengan judul aktif.';
        }
        if (trim((string) ($data['reason'] ?? '')) === '') {
            $errors['reason'] = 'Alasan wajib diisi.';
        }
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
        if (TitleChangeRequest::query()->where('ta_group_id', $groupId)->where('status', 'pending')->exists()) {
            throw RuleViolationException::because([new Reason('change_pending', 'Masih ada pengajuan ganti judul yang menunggu keputusan.')]);
        }
        $r = TitleChangeRequest::query()->create(['ta_group_id' => $groupId, 'requested_by' => $userId, 'old_title' => $g->currentTitle,
            'new_title' => $new, 'new_scope' => trim((string) ($data['new_scope'] ?? '')) ?: null, 'reason' => trim($data['reason']), 'status' => 'pending']);
        $this->notifications->notifyGroup($groupId, [GroupRole::PrimarySupervisor, GroupRole::SecondarySupervisor], $this->note($groupId,
            'title_change_requested', "Pengajuan ganti judul · {$g->name}", $new));

        return $r;
    }

    public function approve(TitleChangeRequest $r, int $userId): void
    {
        $this->assertDecider($r, $userId);
        DB::transaction(function () use ($r, $userId) {
            $r->forceFill(['status' => 'approved', 'decided_by' => $userId, 'decided_at' => now()])->save();
            $this->titles->setTitle($r->ta_group_id, $r->new_title);
        });
        $this->notifications->notifyGroup($r->ta_group_id, [GroupRole::Member, GroupRole::Coordinator], $this->note($r->ta_group_id,
            'title_change_approved', 'Ganti judul disetujui', $r->new_title));
    }

    public function reject(TitleChangeRequest $r, int $userId, string $note): void
    {
        if (trim($note) === '') {
            throw ValidationException::withMessages(['note' => 'Alasan penolakan wajib diisi.']);
        }
        $this->assertDecider($r, $userId);
        $r->forceFill(['status' => 'rejected', 'decided_by' => $userId, 'decided_at' => now(), 'note' => trim($note)])->save();
        $this->notifications->notifyGroup($r->ta_group_id, [GroupRole::Member], $this->note($r->ta_group_id, 'title_change_rejected', 'Ganti judul ditolak', trim($note)));
    }

    /** @return Collection<int, TitleChangeRequest> */
    public function forGroup(int $groupId): Collection
    {
        return TitleChangeRequest::query()->with(['requester', 'decider'])->where('ta_group_id', $groupId)->latest('id')->get();
    }

    public function canDecide(int $groupId, int $userId): bool
    {
        return $this->gate->isPrimarySupervisor($groupId, $userId) || $this->gate->isSecondarySupervisor($groupId, $userId);
    }

    private function assertDecider(TitleChangeRequest $r, int $userId): void
    {
        abort_unless($this->canDecide($r->ta_group_id, $userId), 403);
        if ($r->status !== 'pending') {
            throw RuleViolationException::because([new Reason('not_pending', 'Pengajuan ini sudah diputuskan.')]);
        }
    }

    private function note(int $groupId, string $type, string $title, string $body): NotificationData
    {
        return new NotificationData(type: $type, title: $title, body: mb_substr($body, 0, 200), routeName: 'm1.groups.title',
            routeParams: ['group' => $groupId], groupId: $groupId, dedupeKey: "$type:$groupId:".now()->timestamp);
    }
}
