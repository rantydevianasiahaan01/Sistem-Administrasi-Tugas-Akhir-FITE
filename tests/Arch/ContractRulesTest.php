<?php

declare(strict_types=1);

// Aturan kontrak publik (R3; Spesifikasi Kontrak v1.0 §6.4; Panduan v4 §8.3).

arch('kontrak publik tidak memakai Eloquent')
    ->expect('App\Contracts')
    ->not->toUse('Illuminate\Database\Eloquent');

arch('kontrak publik tidak memakai Collection')
    ->expect('App\Contracts')
    ->not->toUse(['Illuminate\Support\Collection', 'Illuminate\Database\Eloquent\Collection']);

arch('Fake tidak memakai modul')
    ->expect('App\Contracts\Modul1\Fakes')
    ->not->toUse('App\Modules');

arch('DTO kontrak bersifat readonly')
    ->expect('App\Contracts\Modul1')
    ->classes()
    ->toBeReadonly()
    ->ignoring([
        'App\Contracts\Modul1\Common\ContractException',
        'App\Contracts\Modul1\Common\ResourceNotFoundException',
        'App\Contracts\Modul1\Common\NotAuthorizedException',
        'App\Contracts\Modul1\Common\RuleViolationException',
        'App\Contracts\Modul1\Examiners\ExaminerConflictException',
        'App\Contracts\Modul1\Timeline\WindowClosedException',
        'App\Contracts\Modul1\Fakes',
    ]);

arch('kontrak publik memakai strict types')
    ->expect('App\Contracts')
    ->toUseStrictTypes();
