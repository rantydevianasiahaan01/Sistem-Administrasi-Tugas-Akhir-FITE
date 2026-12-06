<?php

declare(strict_types=1);

use Database\Seeders\EligibilityRequirementSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Features\Modul1\Support\Seed;
use Tests\TestCase;

uses(TestCase::class, DatabaseTransactions::class);

beforeEach(function () {
    $program = Seed::program('IF');
    $this->periodId = Seed::period($program);
});

// Seeder demo syarat kelayakan harus menulis alternatif dalam format [{name, min_value}] yang dibaca
// EligibilityRequirementService dan form Pendaftaran, serta memperbaiki data versi lama (teks).

it('memperbaiki alternatif lama berupa teks menjadi {name, min_value}', function () {
    $period = DB::table('academic_periods')->where('id', $this->periodId)->first(['id', 'study_program_id']);

    $id = DB::table('eligibility_requirements')->insertGetId([
        'study_program_id' => $period->study_program_id, 'academic_period_id' => $period->id,
        'name' => 'Sertifikat Bahasa Inggris', 'value_type' => 'number', 'min_value' => null,
        'alternatives' => json_encode(['TOEFL ITP ≥ 475', 'IELTS ≥ 5.5']),
        'requires_proof' => true, 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
    ]);

    $this->seed(EligibilityRequirementSeeder::class);

    expect(json_decode(DB::table('eligibility_requirements')->where('id', $id)->value('alternatives'), true))
        ->toBe([['name' => 'TOEFL ITP', 'min_value' => '475'], ['name' => 'IELTS', 'min_value' => '5.5']]);
});

it('menulis syarat bawaan dengan alternatif berformat {name, min_value}', function () {
    $period = DB::table('academic_periods')->where('id', $this->periodId)->first(['id']);

    $this->seed(EligibilityRequirementSeeder::class);

    $alts = json_decode(DB::table('eligibility_requirements')->where('academic_period_id', $period->id)
        ->whereNotNull('alternatives')->value('alternatives'), true);
    expect($alts)->each->toHaveKeys(['name', 'min_value']);
});
