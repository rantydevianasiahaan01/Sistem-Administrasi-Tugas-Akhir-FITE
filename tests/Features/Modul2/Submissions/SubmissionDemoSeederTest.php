<?php

declare(strict_types=1);

use App\Contracts\Modul1\Fakes\SampleData as S;
use App\Models\User;
use App\Modules\Modul2\Features\Submissions\Data\SubmissionStatus;
use App\Modules\Modul2\Features\Submissions\Services\SubmissionService;
use Database\Seeders\ContractSampleSeeder;
use Database\Seeders\Modul2SubmissionDemoSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\StudyProgramSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

uses(TestCase::class, DatabaseTransactions::class);

it('menyiapkan TAIF-1 yang lolos gate, belum mengajukan, dan bisa langsung diajukan', function () {
    $this->seed([RoleSeeder::class, StudyProgramSeeder::class, ContractSampleSeeder::class]);
    $this->seed(Modul2SubmissionDemoSeeder::class);
    $this->seed(Modul2SubmissionDemoSeeder::class); // aman diulang

    $service = app(SubmissionService::class);
    $gate = $service->evaluateGate(1, S::STAGE_SEMPRO);

    expect($gate->missingRequirements)->toBe([])
        ->and($gate->passed)->toBeTrue()
        ->and($service->findSubmission(1, S::STAGE_SEMPRO))->toBeNull();

    $record = $service->submit(1, S::STAGE_SEMPRO, User::findOrFail(S::M1), null);

    expect($record->status)->toBe(SubmissionStatus::PendingSupervisor)
        ->and($service->supervisorQueueForStage(User::findOrFail(S::D1), S::STAGE_SEMPRO))->toHaveCount(1);
});
