<?php

declare(strict_types=1);

// Fitur Titles (L4): title_proposals, title_change_requests, topics.
use App\Modules\Modul1\Contracts\Titles\TitleProposalReader;
use App\Modules\Modul1\Features\Titles\Models\TitleProposal;
use App\Modules\Modul1\Features\Titles\Policies\TitleProposalPolicy;
use App\Modules\Modul1\Features\Titles\Services\DatabaseTitleProposalReader;
use App\Modules\Modul1\Features\Titles\Services\TitleFileAccess;

return [
    'bind' => [
        TitleProposalReader::class => DatabaseTitleProposalReader::class, // internal → Workspace
    ],
    'policies' => [
        TitleProposal::class => TitleProposalPolicy::class,
    ],
    'file_access' => [TitleFileAccess::class],
];
