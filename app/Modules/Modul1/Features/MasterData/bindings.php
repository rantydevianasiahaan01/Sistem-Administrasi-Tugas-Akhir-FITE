<?php

declare(strict_types=1);

use App\Contracts\Modul1\MasterData\PeriodReader;
use App\Contracts\Modul1\MasterData\RoomReader;
use App\Modules\Modul1\Features\MasterData\Models\AcademicPeriod;
use App\Modules\Modul1\Features\MasterData\Models\Room;
use App\Modules\Modul1\Features\MasterData\Policies\AcademicPeriodPolicy;
use App\Modules\Modul1\Features\MasterData\Policies\RoomPolicy;
use App\Modules\Modul1\Features\MasterData\Services\DatabasePeriodReader;
use App\Modules\Modul1\Features\MasterData\Services\DatabaseRoomReader;

// Implementasi kontrak yang disediakan fitur ini.
return [
    'bind' => [
        PeriodReader::class => DatabasePeriodReader::class, // kontrak publik
        RoomReader::class => DatabaseRoomReader::class,     // kontrak publik → Modul 2 (penjadwalan)
    ],
    'policies' => [
        AcademicPeriod::class => AcademicPeriodPolicy::class,
        Room::class => RoomPolicy::class,
    ],
    'file_access' => [],
];
