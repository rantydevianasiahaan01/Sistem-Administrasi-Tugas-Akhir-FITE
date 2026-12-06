<?php

declare(strict_types=1);

use App\Modules\Modul1\Contracts\Grading\GradingConfigReader;
use App\Modules\Modul1\Features\Grading\Services\DatabaseGradingConfigReader;

// Fitur Grading (L1): assessment_components, component_assessor_shares, grade_scales, result_classifications.
return [
    'bind' => [
        GradingConfigReader::class => DatabaseGradingConfigReader::class, // internal → Configuration (snapshot)
    ],
    'file_access' => [],
];
