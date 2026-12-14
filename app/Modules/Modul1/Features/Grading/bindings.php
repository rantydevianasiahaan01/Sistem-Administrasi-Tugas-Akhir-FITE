<?php

declare(strict_types=1);

use App\Modules\Modul1\Contracts\Grading\GradingConfigReader;
use App\Modules\Modul1\Features\Grading\Services\DatabaseGradingConfigReader;

// Fitur Grading (L1): assessment_components, component_assessor_shares, grade_scales,
// result_classifications. FR-M01-06 (komponen, bobot, porsi penilai, rubrik), FR-M01-07 (skala nilai,
// klasifikasi hasil).
// Tahap dibaca lewat StageDirectory (Configuration) dan kelompok lewat GroupConfigSource (Grouping),
// keduanya kontrak internal. Perubahan memicu GradingConfigChanged → Configuration menaikkan versi.
return [
    'bind' => [
        GradingConfigReader::class => DatabaseGradingConfigReader::class, // internal → Configuration (snapshot)
    ],
    'file_access' => [],
];
