<?php

declare(strict_types=1);

use App\Contracts\Modul1\Fakes\SampleData as S;
use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul2\Features\Assessment\Livewire\SupervisedGroupsPage;
use App\Modules\Modul2\Features\Submissions\Services\SubmissionStore;
use App\Shared\Providers\Modul1ContractFallbackProvider;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

// Temuan demo 17: halaman Anak Bimbingan asli (menggantikan prototipe m2-dsn-bimbingan).
uses(TestCase::class);

beforeEach(function (): void {
    config(['modul1.contracts' => 'fake']);
    app(PermissionRegistrar::class)->forgetCachedPermissions();
    cache()->forever(config('permission.cache.key', 'spatie.permission.cache'), ['alias' => [], 'roles' => [], 'permissions' => []]);
    Gate::before(static fn ($user, string $ability): ?bool => $ability === 'viewExaminedGroups' ? false : null);
    (new Modul1ContractFallbackProvider(app()))->boot();
    app(SubmissionStore::class)->clear();
});

function akunUjiAnakBimbingan(int $id, AccountType $type = AccountType::Lecturer): User
{
    return (new User)->forceFill([
        'id' => $id, 'name' => S::userName($id), 'username' => S::loginOf($id), 'account_type' => $type,
        'study_program_id' => $type === AccountType::Baaf ? null : S::STUDY_PROGRAM_ID,
        'class' => $type === AccountType::Student ? 'IF-22' : null, 'is_active' => true, 'must_change_password' => false,
    ]);
}

it('memakai halaman asli, bukan prototipe', function (): void {
    $this->withoutVite();

    $this->actingAs(akunUjiAnakBimbingan(S::D1))
        ->get(route('m2.supervision.index'))
        ->assertOk()
        ->assertSeeLivewire(SupervisedGroupsPage::class)
        ->assertDontSee('Data contoh')
        ->assertDontSee('Sistem Rekomendasi Topik Tugas Akhir Berbasis Kemiripan Semantik pada Repositori FITE');
});

it('menampilkan peran pembimbing yang benar per kelompok dan tombol Buka ruang yang berfungsi', function (): void {
    $this->withoutVite();
    // S::D1: Pembimbing 1 TAIF-1..3, Pembimbing 2 TAIF-4.
    $halaman = Livewire::actingAs(akunUjiAnakBimbingan(S::D1))->test(SupervisedGroupsPage::class)
        ->assertSee('Anak Bimbingan')
        ->assertSee('TAIF-1')
        ->assertSee('Pembimbing 1 (Utama)')
        ->assertSee('TAIF-4')
        ->assertSee('Pembimbing 2 (Pendamping)')
        ->assertSee(route('m2.exam-room.group', ['group' => 1]), false)
        ->assertSee('Buka ruang');

    $rows = $halaman->viewData('rows');
    $peran = collect($rows)->mapWithKeys(fn ($r) => [$r->groupCode => $r->roleKey])->all();
    expect($peran['TAIF-1'])->toBe('supervisor_1')
        ->and($peran['TAIF-4'])->toBe('supervisor_2')
        ->and(collect($rows)->every(fn ($r) => $r->roomUrl !== null && ! $r->isSample))->toBeTrue();

    // Tombol Buka ruang benar-benar membuka Ruang Ujian kelompok untuk pembimbing tersebut.
    $this->actingAs(akunUjiAnakBimbingan(S::D1))
        ->get(route('m2.exam-room.group', ['group' => 1]))
        ->assertOk()
        ->assertSee('Ruang Ujian TAIF-1');
});

it('dosen yang hanya menguji melihat Empty State', function (): void {
    $this->withoutVite();

    Livewire::actingAs(akunUjiAnakBimbingan(S::D3))->test(SupervisedGroupsPage::class)
        ->assertSee('Belum ada kelompok yang Anda bimbing')
        ->assertDontSee('Penguji 1');
});

it('menolak selain dosen', function (): void {
    $this->withoutVite();

    $this->actingAs(akunUjiAnakBimbingan(S::M1, AccountType::Student))->get(route('m2.supervision.index'))->assertForbidden();
    $this->actingAs(akunUjiAnakBimbingan(S::B1, AccountType::Baaf))->get(route('m2.supervision.index'))->assertForbidden();
});
