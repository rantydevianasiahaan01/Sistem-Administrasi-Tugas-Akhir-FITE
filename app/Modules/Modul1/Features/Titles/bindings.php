<?php

declare(strict_types=1);

// Fitur Titles (L4): title_proposals, title_change_requests, topics.
// Tidak menyediakan kontrak (TitleProposalReader untuk Workspace menyusul).
use App\Modules\Modul1\Features\Titles\Models\TitleProposal;
use App\Modules\Modul1\Features\Titles\Policies\TitleProposalPolicy;

return [
    'bind' => [],
    'policies' => [
        TitleProposal::class => TitleProposalPolicy::class,
    ],
    'file_access' => [],
];
