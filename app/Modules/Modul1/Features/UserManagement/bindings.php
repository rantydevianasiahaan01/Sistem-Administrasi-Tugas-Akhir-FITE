<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Modul1\Features\UserManagement\Console\PurgeImportCredentials;
use App\Modules\Modul1\Features\UserManagement\Policies\UserManagementPolicy;

// Fitur UserManagement (L1): users, user_imports, coordinator_account_holders.
return [
    'bind' => [],
    'file_access' => [],
    'policies' => [
        User::class => UserManagementPolicy::class,
    ],
    'commands' => [PurgeImportCredentials::class],
];
