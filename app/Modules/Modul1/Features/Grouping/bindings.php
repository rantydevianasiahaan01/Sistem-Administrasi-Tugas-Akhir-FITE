<?php

declare(strict_types=1);

// Fitur Grouping (L3): ta_groups, group_members, group_lecturers, group_change_requests.
// 'route_bindings' => ['param' => Kelas] (Kelas::bind($value, $route), dipasang di boot provider)
use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Modules\Modul1\Contracts\Grouping\GroupConfigSource;
use App\Modules\Modul1\Contracts\Grouping\GroupReader;
use App\Modules\Modul1\Contracts\Grouping\GroupTitleWriter;
use App\Modules\Modul1\Contracts\Grouping\SupervisorAssignmentService;
use App\Modules\Modul1\Features\Grouping\Models\Group;
use App\Modules\Modul1\Features\Grouping\Policies\GroupPolicy;
use App\Modules\Modul1\Features\Grouping\Services\DatabaseGroupAccessGate;
use App\Modules\Modul1\Features\Grouping\Services\DatabaseGroupReader;
use App\Modules\Modul1\Features\Grouping\Services\GroupConfigSourceService;
use App\Modules\Modul1\Features\Grouping\Services\GroupRouteBinding;
use App\Modules\Modul1\Features\Grouping\Services\SupervisorService;

return [
    'bind' => [
        GroupAccessGate::class => DatabaseGroupAccessGate::class,     // kontrak publik → semua fitur + Modul 2
        GroupConfigSource::class => GroupConfigSourceService::class, // internal → Configuration, Timeline
        SupervisorAssignmentService::class => SupervisorService::class, // internal → Titles (M03-04)
        GroupTitleWriter::class => SupervisorService::class,            // internal → Titles
        GroupReader::class => DatabaseGroupReader::class,               // internal → Titles, Workspace, Dashboard, …
    ],
    'policies' => [
        Group::class => GroupPolicy::class,
    ],
    'route_bindings' => [
        'group' => GroupRouteBinding::class,
    ],
    'file_access' => [],
];
