<?php

declare(strict_types=1);

// Pengajuan perubahan kelompok (FR-M03-09) dan kuota dosen (FR-M03-06).

use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Models\AccountType;
use App\Modules\Modul1\Contracts\Configuration\ConfigurationSnapshotBuilder;
use App\Modules\Modul1\Features\Grouping\Livewire\ChangeRequests;
use App\Modules\Modul1\Features\Grouping\Livewire\GroupChangeForm;
use App\Modules\Modul1\Features\Grouping\Services\GroupChangeService;
use App\Modules\Modul1\Features\Grouping\Services\SupervisionLoad;
use App\Modules\Modul1\Features\Grouping\Services\SupervisorService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Features\Modul1\Support\Seed;
use Tests\TestCase;

uses(TestCase::class, DatabaseTransactions::class);

beforeEach(function () {
    Seed::bindRealReaders();

    $this->if = Seed::program('IF');
    $this->period = Seed::period($this->if);
    $this->koor = Seed::user(AccountType::Coordinator, $this->if);
    $this->p1 = Seed::user(AccountType::Lecturer, $this->if);
    $this->p2 = Seed::user(AccountType::Lecturer, $this->if);
    $this->luar = Seed::user(AccountType::Lecturer, $this->if);
    $this->mhs1 = Seed::user(AccountType::Student, $this->if);
    $this->mhs2 = Seed::user(AccountType::Student, $this->if);
    $this->mhsLain = Seed::user(AccountType::Student, $this->if);

    Seed::profile($this->if, $this->period);
    Seed::stage($this->if, $this->period, 'Seminar Proposal');
    $snapshot = app(ConfigurationSnapshotBuilder::class)->current($this->if, $this->period)->snapshot;
    $this->group = Seed::group($this->if, $this->period, $this->koor->id, $snapshot, 'TAIF-3');
    foreach ([$this->mhs1, $this->mhs2] as $s) {
        DB::table('group_members')->insert([
            'ta_group_id' => $this->group, 'student_id' => $s->id, 'is_active' => true, 'joined_at' => now(),
            'ta_registration_id' => Seed::registration($s->id, $this->period, [], 'eligible'),
        ]);
    }
    foreach (['supervisor_1' => $this->p1, 'supervisor_2' => $this->p2] as $role => $l) {
        DB::table('group_lecturers')->insert([
            'ta_group_id' => $this->group, 'lecturer_id' => $l->id, 'role' => $role, 'assigned_by' => $this->koor->id,
            'assigned_at' => now(), 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }
    DB::table('ta_groups')->where('id', $this->group)->update(['is_published' => true, 'published_at' => now(), 'room_stage' => 'c']);
});

it('ganti pembimbing: anggota mengajukan, Koordinator menyetujui → penugasan lama nonaktif, baru aktif', function () {
    $svc = app(GroupChangeService::class);
    expect(fn () => $svc->request($this->group, $this->mhs1->id, 'supervisor_change', ['role' => 'supervisor_1', 'lecturer_id' => $this->p2->id], 'x'))
        ->toThrow(ValidationException::class); // sudah pembimbing kelompok
    expect(fn () => $svc->request($this->group, $this->mhs1->id, 'supervisor_change', ['role' => 'supervisor_1', 'lecturer_id' => $this->luar->id], ''))
        ->toThrow(ValidationException::class);

    $r = $svc->request($this->group, $this->mhs1->id, 'supervisor_change', ['role' => 'supervisor_1', 'lecturer_id' => $this->luar->id], 'Pembimbing cuti');
    expect(fn () => $svc->request($this->group, $this->p1->id, 'supervisor_change', ['role' => 'supervisor_2', 'lecturer_id' => $this->luar->id], 'x'))
        ->toThrow(RuleViolationException::class);
    expect(fn () => $svc->decide($this->p1, $r, true, ''))->toThrow(HttpException::class);

    $svc->decide($this->koor, $r, true, '');
    $gate = app(GroupAccessGate::class);
    expect($gate->isPrimarySupervisor($this->group, $this->luar->id))->toBeTrue()
        ->and($gate->isPrimarySupervisor($this->group, $this->p1->id))->toBeFalse()
        ->and(DB::table('group_lecturers')->where('ta_group_id', $this->group)->where('lecturer_id', $this->p1->id)->where('is_active', false)->exists())->toBeTrue();
});

it('perubahan anggota: keluarkan & tambah mahasiswa layak; tolak wajib catatan', function () {
    $svc = app(GroupChangeService::class);
    $out = $svc->request($this->group, $this->mhs1->id, 'member_change', ['action' => 'remove', 'student_id' => $this->mhs2->id], 'Mengundurkan diri');
    expect(fn () => $svc->decide($this->koor, $out, false, ''))->toThrow(ValidationException::class);
    $svc->decide($this->koor, $out, true, 'OK');
    expect(app(GroupAccessGate::class)->isMember($this->group, $this->mhs2->id))->toBeFalse();

    expect(fn () => $svc->request($this->group, $this->mhs1->id, 'member_change', ['action' => 'add', 'student_id' => $this->mhsLain->id], 'Gabung'))
        ->toThrow(ValidationException::class); // belum layak
    Seed::registration($this->mhsLain->id, $this->period, [], 'eligible');
    $in = $svc->request($this->group, $this->mhs1->id, 'member_change', ['action' => 'add', 'student_id' => $this->mhsLain->id], 'Gabung');
    $svc->decide($this->koor, $in, true, '');
    expect(app(GroupAccessGate::class)->isMember($this->group, $this->mhsLain->id))->toBeTrue();
});

it('halaman: form di ruang kelompok dan keputusan di Pengajuan Perubahan (Koordinator saja)', function () {
    $this->actingAs($this->mhs1);
    Livewire::test(GroupChangeForm::class, ['groupId' => $this->group])->set('type', 'supervisor_change')->set('role', 'supervisor_2')
        ->set('lecturerId', (string) $this->luar->id)->set('reason', 'Bidang lebih sesuai')->call('ajukan')->assertHasNoErrors()->assertSee('Pengajuan terkirim');
    $id = DB::table('group_change_requests')->where('ta_group_id', $this->group)->value('id');

    $this->actingAs($this->mhs1)->get(route('m1.perubahan.index'))->assertForbidden();
    $this->actingAs($this->koor)->get(route('m1.perubahan.index'))->assertOk()->assertSee('Bidang lebih sesuai');
    Livewire::test(ChangeRequests::class)->call('buka', $id, false)->call('putuskan')->assertHasErrors('note')
        ->set('note', 'Pertahankan')->call('putuskan')->assertHasNoErrors();
    expect(DB::table('group_change_requests')->where('id', $id)->value('status'))->toBe('rejected');
});

it('kuota dosen: penetapan melebihi kuota ditolak tanpa alasan, diterima dengan alasan tercatat (M03-06)', function () {
    $snap = DB::table('ta_groups')->where('id', $this->group)->value('config_snapshot');
    $s = json_decode($snap, true);
    $s['parameters']['lecturer_quota'] = ['count' => 1, 'per' => 'group'];
    $g2 = Seed::group($this->if, $this->period, $this->koor->id, $s, 'TAIF-9');
    DB::table('ta_groups')->where('id', $this->group)->update(['config_snapshot' => json_encode($s)]);

    $load = app(SupervisionLoad::class);
    expect($load->load($this->p1->id, $this->period))->toBe(['groups' => 1, 'students' => 2])
        ->and($load->exceeds($this->p1->id, $g2))->toBeTrue()
        ->and($load->exceeds($this->luar->id, $g2))->toBeFalse();

    $svc = app(SupervisorService::class);
    expect(fn () => $svc->assign($g2, $this->p1->id, null, $this->koor->id))->toThrow(RuleViolationException::class);
    $svc->assign($g2, $this->p1->id, null, $this->koor->id, null, 'Keahlian khusus');
    expect(DB::table('group_lecturers')->where('ta_group_id', $g2)->value('quota_override_reason'))->toBe('Keahlian khusus');
});
