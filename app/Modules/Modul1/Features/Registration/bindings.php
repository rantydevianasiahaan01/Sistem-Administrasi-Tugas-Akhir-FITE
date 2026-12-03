<?php

declare(strict_types=1);

use App\Modules\Modul1\Contracts\Registration\EligibilityStatusReader;
use App\Modules\Modul1\Features\Registration\Models\TaRegistration;
use App\Modules\Modul1\Features\Registration\Policies\RegistrationPolicy;
use App\Modules\Modul1\Features\Registration\Services\EligibilityStatusService;
use App\Modules\Modul1\Features\Registration\Services\ProofFileAccess;

// Fitur Registration (L2): ta_registrations, registration_requirement_items, eligibility_requirements.
return [
    'bind' => [
        EligibilityStatusReader::class => EligibilityStatusService::class, // internal → Grouping
    ],
    'file_access' => [ProofFileAccess::class],
    'policies' => [
        TaRegistration::class => RegistrationPolicy::class,
    ],
];
