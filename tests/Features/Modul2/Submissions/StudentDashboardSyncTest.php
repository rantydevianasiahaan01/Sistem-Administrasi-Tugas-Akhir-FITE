<?php

declare(strict_types=1);

use App\Contracts\Modul1\Fakes\SampleData as S;
use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul2\Features\Progress\Services\StudentDashboardService;
use App\Modules\Modul2\Features\Submissions\Services\SubmissionService;
use App\Modules\Modul2\Features\Submissions\Services\SubmissionStore;
use App\Shared\Http\Middleware\EnsureStudentGrouped;
use App\Shared\Providers\Modul1ContractFallbackProvider;
use Spatie\Permission\Middleware\RoleMiddleware;
use Tests\Features\Modul2\Support\PengujiDitetapkan;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    config(['modul1.contracts' => 'fake']);
    (new Modul1ContractFallbackProvider(app()))->boot();
    app(SubmissionStore::class)->clear();
});

function mahasiswaDashboard(int $id): User
{
    return (new User)->forceFill([
        'id' => $id, 'name' => S::userName($id), 'username' => S::loginOf($id),
        'account_type' => AccountType::Student, 'study_program_id' => S::STUDY_PROGRAM_ID,
        'is_active' => true, 'must_change_password' => false,
    ]);
}

it('tidak menyatakan siap bila dosen penguji belum ditetapkan, sama dengan gate pengajuan', function () {
    $data = app(StudentDashboardService::class)->forUser(mahasiswaDashboard(S::M1));

    expect($data['nextStep']['state'])->toBe('blocked')
        ->and($data['nextStep']['title'])->toBe('Belum memenuhi syarat Seminar Proposal.')
        ->and($data['nextStep']['missing'])->toHaveCount(1)
        ->and($data['nextStep']['missing'][0])->toContain('Dosen penguji ditetapkan')
        ->and($data['stages'][0]['status'])->toBe('Belum memenuhi syarat')
        ->and(app(SubmissionService::class)->evaluateGate(1, S::STAGE_SEMPRO)->passed)->toBeFalse();
});

it('menyatakan siap dan tetap di Seminar Proposal setelah penguji ditetapkan', function () {
    PengujiDitetapkan::pasang();

    $data = app(StudentDashboardService::class)->forUser(mahasiswaDashboard(S::M1));

    expect($data['nextStep']['state'])->toBe('ready')
        ->and($data['nextStep']['action'])->toBe('Ajukan Seminar Proposal')
        ->and($data['nextStep']['body'])->toContain(S::userName(S::D3))
        ->and($data['stages'][0]['status'])->toBe('Siap diajukan');
});

it('menampilkan alasan yang kurang untuk kelompok yang bimbingannya belum cukup', function () {
    $data = app(StudentDashboardService::class)->forUser(mahasiswaDashboard(S::M4));

    expect($data['nextStep']['state'])->toBe('blocked')
        ->and(implode(' ', $data['nextStep']['missing']))->toContain('Bimbingan valid baru 6 dari minimal 8.');
});

it('mengganti ajakan mengajukan dengan status proses setelah pengajuan terkirim', function () {
    PengujiDitetapkan::pasang();
    app(SubmissionService::class)->submit(1, S::STAGE_SEMPRO, mahasiswaDashboard(S::M1), null);

    $data = app(StudentDashboardService::class)->forUser(mahasiswaDashboard(S::M1));

    expect($data['nextStep']['state'])->toBe('in_progress')
        ->and($data['nextStep']['action'])->toBe('Lihat Status Pengajuan');
});

it('merender banner /ringkasan-asesmen sesuai hasil gate', function () {
    $this->withoutVite();
    // User fake tidak tersimpan di DB sehingga tidak punya role; yang diuji di sini hanya isi banner.
    $this->withoutMiddleware([RoleMiddleware::class, EnsureStudentGrouped::class]);

    $this->actingAs(mahasiswaDashboard(S::M1))->get(route('m2.overview'))
        ->assertOk()
        ->assertSee('Belum memenuhi syarat Seminar Proposal.')
        ->assertDontSee('Sudah memenuhi syarat Seminar Proposal.')
        ->assertDontSee('Ajukan Seminar Proposal');

    PengujiDitetapkan::pasang();

    $this->actingAs(mahasiswaDashboard(S::M1))->get(route('m2.overview'))
        ->assertOk()
        ->assertSee('Sudah memenuhi syarat Seminar Proposal.')
        ->assertSee('Ajukan Seminar Proposal');
});
