<?php

declare(strict_types=1);

use App\Contracts\Modul1\Fakes\SampleData as S;
use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul2\Features\Progress\Services\StudentDashboardService;
use App\Modules\Modul2\Features\Submissions\Services\SubmissionService;
use App\Modules\Modul2\Features\Submissions\Services\SubmissionStore;
use App\Shared\Providers\Modul1ContractFallbackProvider;
use Tests\Features\Modul2\Support\PengujiDitetapkan;
use Tests\TestCase;

// F12.1 Dashboard Mahasiswa: timeline pribadi, ditolak, data Modul 1 tidak tersedia, dan banner lulus (kontrak palsu Modul 1).
uses(TestCase::class);

beforeEach(function () {
    config(['modul1.contracts' => 'fake']);
    (new Modul1ContractFallbackProvider(app()))->boot();
    app(SubmissionStore::class)->clear();
    $this->withoutVite();
    $this->actingAs(mahasiswaDasbor(S::M1));
});

function mahasiswaDasbor(int $id): User
{
    return (new User)->forceFill([
        'id' => $id, 'name' => S::userName($id), 'username' => S::loginOf($id),
        'account_type' => AccountType::Student, 'study_program_id' => S::STUDY_PROGRAM_ID,
        'is_active' => true, 'must_change_password' => false,
    ]);
}

it('menampilkan timeline pribadi dan status tiap tahap dari data asli, bukan data contoh (AC-F12.1-01)', function () {
    $data = app(StudentDashboardService::class)->forUser(mahasiswaDasbor(S::M1));

    expect($data['timeline'])->not->toBeEmpty()
        ->and(array_column($data['timeline'], 'name'))->toBe(array_column($data['stages'], 'name'))
        ->and($data['timeline'][0]['status'])->toBe('Sedang berjalan')
        ->and($data['timeline'][1]['status'])->toBe('Akan datang')
        ->and($data['timeline'][0]['dates'])->not->toBe('4 – 22 Jan 2027');

    $html = view('modul2-progress::pages.student-dashboard', $data)->render();
    expect($html)->toContain('Timeline pribadi')->toContain($data['timeline'][0]['dates'])->toContain('Status tiap tahap asesmen');
});

it('mengarahkan ke perbaikan dan pengajuan ulang bila pengajuan ditolak (AC-F12.1-02)', function () {
    PengujiDitetapkan::pasang();
    app(SubmissionService::class)->submit(1, S::STAGE_SEMPRO, mahasiswaDasbor(S::M1), null);
    app(SubmissionService::class)->reject(1, S::STAGE_SEMPRO, 'Koordinator', 'Lengkapi lembar bimbingan.');

    $data = app(StudentDashboardService::class)->forUser(mahasiswaDasbor(S::M1));

    expect($data['nextStep']['state'])->toBe('rejected')
        ->and($data['nextStep']['body'])->toContain('Lengkapi lembar bimbingan.')
        ->and($data['nextStep']['action'])->toBe('Ajukan Ulang Seminar Proposal')
        ->and($data['stages'][0]['status'])->toBe('Ditolak · Perlu Perbaikan');
});

it('tidak menampilkan nilai di dashboard (AC-F12.1-03)', function () {
    $data = app(StudentDashboardService::class)->forUser(mahasiswaDasbor(S::M1));
    $html = view('modul2-progress::pages.student-dashboard', $data)->render();

    expect($data)->not->toHaveKey('grades')
        ->and($html)->not->toContain('Nilai akhir')->not->toContain('Grade');
});

it('menampilkan pesan bila data Modul 1 tidak tersedia (AC-F12.1-04)', function () {
    $gateAsli = app(GroupAccessGate::class);
    $gate = Mockery::mock(GroupAccessGate::class);
    $gate->shouldReceive('summariesFor')->andThrow(new RuntimeException('API Modul 1 tidak merespons'));
    $gate->shouldIgnoreMissing();
    app()->instance(GroupAccessGate::class, $gate);
    app()->forgetInstance(SubmissionService::class);
    app()->forgetInstance(StudentDashboardService::class);

    $data = app(StudentDashboardService::class)->forUser(mahasiswaDasbor(S::M1));
    expect($data['unavailable'])->toBeTrue();

    // Sidebar layout juga membaca gate; pulihkan agar yang diuji hanya isi halaman.
    app()->instance(GroupAccessGate::class, $gateAsli);

    $html = view('modul2-progress::pages.student-dashboard', $data)->render();
    expect($html)->toContain('sedang tidak tersedia')->not->toContain('Belum tergabung dalam kelompok TA');
});

it('menampilkan banner lulus dan tautan Kelulusan & Surat bila SKL sudah terbit', function () {
    $data = app(StudentDashboardService::class)->forUser(mahasiswaDasbor(S::M1));
    $data['graduated'] = true;
    $data['nextStep'] = null;

    $html = view('modul2-progress::pages.student-dashboard', $data)->render();
    expect($html)->toContain('Selamat, Anda dinyatakan lulus TA dan siap yudisium.')->toContain(route('m2.graduation.mine'));
});
