<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Titles\Http\Resources;

use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Models\AccountType;
use App\Modules\Modul1\Features\Titles\Models\TitleProposal;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Usulan judul. Field mengikuti peran (FR-M03-03 AC5): dosen hanya melihat judul,
 * deskripsi, bidang, dan status (tanpa identitas kelompok/pengusul) agar pemilihan netral.
 *
 * @mixin TitleProposal
 */
final class TitleProposalResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var TitleProposal $p */
        $p = $this->resource;
        $base = [
            'id' => $p->id,
            'title' => $p->title,
            'description' => $p->description,
            'field' => $p->field,
            'status' => $p->status->value,
            'status_label' => $p->status->label(),
            'submitted_at' => $p->submitted_at?->toIso8601String(),
            'proposal_file_id' => $p->short_proposal_file_id,
            'topic' => $p->topic_id !== null ? ['id' => $p->topic_id, 'title' => $p->topic?->title] : null,
        ];

        if ($request->user()?->account_type === AccountType::Lecturer) {
            // Dosen hanya melihat kode kelompok, bukan identitas pengusul (masukan 7 Des 2026).
            return $base + [
                'group_code' => app(GroupAccessGate::class)->summary($p->ta_group_id)->officialCode,
                'claimed_by_me' => $p->selected_by === $request->user()->id,
            ];
        }

        return $base + [
            'group_id' => $p->ta_group_id,
            'submitted_by' => $p->submitter ? ['id' => $p->submitter->id, 'name' => $p->submitter->name, 'username' => $p->submitter->username] : null,
            'selected_by' => $p->selector ? ['id' => $p->selector->id, 'name' => $p->selector->name] : null,
            'selected_at' => $p->selected_at?->toIso8601String(),
            'rejection_reason' => $p->rejection_reason,
            'validated_at' => $p->validated_at?->toIso8601String(),
            'validation_note' => $p->validation_note,
        ];
    }
}
