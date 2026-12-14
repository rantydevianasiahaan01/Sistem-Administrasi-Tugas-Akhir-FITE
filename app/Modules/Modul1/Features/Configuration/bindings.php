<?php

declare(strict_types=1);

use App\Contracts\Modul1\Configuration\ConfigurationReader;
use App\Modules\Modul1\Contracts\Configuration\ConfigurationSnapshotBuilder;
use App\Modules\Modul1\Contracts\Configuration\CoordinatorValidationPolicy;
use App\Modules\Modul1\Contracts\Configuration\GradingConfigChanged;
use App\Modules\Modul1\Contracts\Configuration\RequiredDocumentTemplates;
use App\Modules\Modul1\Contracts\Configuration\StageDirectory;
use App\Modules\Modul1\Features\Configuration\Listeners\BumpVersionOnGradingChange;
use App\Modules\Modul1\Features\Configuration\Services\DatabaseCoordinatorValidationPolicy;
use App\Modules\Modul1\Features\Configuration\Services\FormTemplateFileAccess;
use App\Modules\Modul1\Features\Configuration\Services\RequiredDocumentTemplateFileAccess;
use App\Modules\Modul1\Features\Configuration\Services\RequiredDocumentTemplateService;
use App\Modules\Modul1\Features\Configuration\Services\SnapshotBuilder;
use App\Modules\Modul1\Features\Configuration\Services\SnapshotConfigurationReader;
use App\Modules\Modul1\Features\Configuration\Services\StageDirectoryService;

// Fitur Configuration (L2): program_configurations, stages, stage_approval_steps,
// required_documents, form_templates.
return [
    'bind' => [
        ConfigurationReader::class => SnapshotConfigurationReader::class,       // kontrak publik
        ConfigurationSnapshotBuilder::class => SnapshotBuilder::class,           // internal → Grouping
        StageDirectory::class => StageDirectoryService::class,                   // internal → Timeline
        CoordinatorValidationPolicy::class => DatabaseCoordinatorValidationPolicy::class, // internal → Documents
        RequiredDocumentTemplates::class => RequiredDocumentTemplateService::class,          // internal → Documents
    ],
    'file_access' => [
        FormTemplateFileAccess::class, // berkas template form (FR-M04-10)
        RequiredDocumentTemplateFileAccess::class, // template dokumen wajib (13 Des 2026)
    ],
    'listeners' => [
        GradingConfigChanged::class => [BumpVersionOnGradingChange::class],
    ],
];
