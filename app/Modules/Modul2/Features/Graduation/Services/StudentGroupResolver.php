<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Graduation\Services;

use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Contracts\Modul1\Groups\GroupSummary;
use App\Models\AccountType;
use App\Models\User;

/** Kelompok TA aktif tempat mahasiswa menjadi anggota (periode terbaru lebih dulu). */
final class StudentGroupResolver
{
    public function __construct(private readonly GroupAccessGate $gate) {}

    public function for(?User $user): ?GroupSummary
    {
        if ($user === null || $user->account_type !== AccountType::Student) {
            return null;
        }

        $summaries = $this->gate->summariesFor($user->id);
        usort($summaries, static fn (GroupSummary $a, GroupSummary $b): int => $b->periodId <=> $a->periodId);

        foreach ($summaries as $summary) {
            if ($this->gate->isMember($summary->id, $user->id)) {
                return $summary;
            }
        }

        return null;
    }
}
