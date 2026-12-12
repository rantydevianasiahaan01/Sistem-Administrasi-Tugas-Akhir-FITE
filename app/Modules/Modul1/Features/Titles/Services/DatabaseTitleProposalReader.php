<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Titles\Services;

use App\Modules\Modul1\Contracts\Titles\TitleProposalReader;
use App\Modules\Modul1\Contracts\Titles\TitleProposalSummary;
use App\Modules\Modul1\Features\Titles\Data\ProposalStatus;
use App\Modules\Modul1\Features\Titles\Models\TitleProposal;
use App\Modules\Modul1\Features\Titles\Models\Topic;
use App\Shared\Support\RequestMemo;

/** Implementasi TitleProposalReader (kontrak internal → Workspace). */
final class DatabaseTitleProposalReader implements TitleProposalReader
{
    public function activeForGroup(int $groupId): ?TitleProposalSummary
    {
        $p = app(RequestMemo::class)->perGroup('title.active', $groupId, fn (array $ids) => TitleProposal::query()->with('selector:id,name')
            ->whereIn('ta_group_id', $ids)->whereIn('status', ProposalStatus::activeValues())->orderBy('id')
            ->get()->unique('ta_group_id')->keyBy('ta_group_id')->all());

        return $p === null ? null : $this->toSummary($p);
    }

    public function latestForGroup(int $groupId): ?TitleProposalSummary
    {
        $p = TitleProposal::query()->with('selector:id,name')
            ->where('ta_group_id', $groupId)
            ->orderByDesc('submitted_at')->orderByDesc('id')
            ->first();

        return $p === null ? null : $this->toSummary($p);
    }

    public function countByStatus(array $groupIds, string $status): int
    {
        if ($groupIds === []) {
            return 0;
        }

        return TitleProposal::query()->whereIn('ta_group_id', $groupIds)->where('status', $status)->count();
    }

    public function countPendingForLecturer(array $groupIds, int $lecturerId): int
    {
        if ($groupIds === []) {
            return 0;
        }

        return TitleProposal::query()->whereIn('ta_group_id', $groupIds)
            ->where('status', ProposalStatus::PendingLecturer->value)
            ->where(fn ($q) => $q->whereNull('topic_id')
                ->orWhereIn('topic_id', Topic::query()->select('id')->where('lecturer_id', $lecturerId)))
            ->count();
    }

    private function toSummary(TitleProposal $p): TitleProposalSummary
    {
        return new TitleProposalSummary(
            id: $p->id,
            groupId: $p->ta_group_id,
            title: $p->title,
            status: $p->status->value,
            statusLabel: $p->status->label(),
            submittedAt: $p->submitted_at->toDateTimeImmutable(),
            selectedByName: $p->selector?->name,
            note: $p->rejection_reason ?? $p->validation_note,
        );
    }

    public function countPendingTopics(int $studyProgramId): int
    {
        return Topic::query()->where('study_program_id', $studyProgramId)->where('status', 'pending')->count();
    }
}
