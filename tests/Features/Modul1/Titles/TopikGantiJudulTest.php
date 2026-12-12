<?php

declare(strict_types=1);

// Topik dosen (FR-M03-01) dan ganti judul (FR-M03-08).

use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Models\AccountType;
use App\Modules\Modul1\Contracts\Configuration\ConfigurationSnapshotBuilder;
use App\Modules\Modul1\Features\Titles\Livewire\CoordinatorTopics;
use App\Modules\Modul1\Features\Titles\Livewire\GroupTitle;
use App\Modules\Modul1\Features\Titles\Livewire\LecturerTopics;
use App\Modules\Modul1\Features\Titles\Models\Topic;
use App\Modules\Modul1\Features\Titles\Services\TitleChangeService;
use App\Modules\Modul1\Features\Titles\Services\TopicService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Features\Modul1\Support\Seed;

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
    DB::table('ta_groups')->where('id', $this->group)->update(['is_published' => true, 'published_at' => now(), 'room_stage' => 'c', 'current_title' => 'Sistem Monitoring Air']);
});

it('topik: dosen menawarkan → Koordinator verifikasi → terbuka untuk mahasiswa; tolak wajib alasan; ubah = verifikasi ulang', function () {
    $svc = app(TopicService::class);
    $t = $svc->save($this->p1, ['title' => 'Chatbot Perpustakaan', 'field' => 'NLP', 'description' => 'RAG koleksi']);
    expect($t->status)->toBe('pending')->and($svc->open($this->if))->toHaveCount(0);
    expect(fn () => $svc->save($this->mhs1, ['title' => 'x', 'field' => 'y', 'description' => 'z']))->toThrow(RuleViolationException::class);
    expect(fn () => $svc->verify($this->p2, $t))->toThrow(HttpException::class);

    $svc->verify($this->koor, $t);
    expect($svc->open($this->if)->pluck('id')->all())->toBe([$t->id])
        ->and(DB::table('notifications')->where('notifiable_id', $this->p1->id)->where('data', 'like', '%topic_verified%')->exists())->toBeTrue();

    $svc->save($this->p1, ['title' => 'Chatbot Perpustakaan v2', 'field' => 'NLP', 'description' => 'RAG'], $t->fresh());
    expect($t->fresh()->status)->toBe('pending');
    expect(fn () => $svc->reject($this->koor, $t->fresh(), ''))->toThrow(ValidationException::class);
    $svc->reject($this->koor, $t->fresh(), 'Terlalu luas');
    expect($t->fresh()->status)->toBe('rejected');
});

it('halaman topik: dosen & Koordinator lewat Livewire; mahasiswa tidak dapat membuka', function () {
    $this->actingAs($this->p1);
    Livewire::test(LecturerTopics::class)->call('baru')->set('title', 'Deteksi Hoaks')->set('field', 'NLP')->set('description', 'Bahasa Batak')
        ->call('simpan')->assertHasNoErrors()->assertSee('Deteksi Hoaks');
    $t = Topic::query()->where('title', 'Deteksi Hoaks')->sole();

    $this->actingAs($this->koor);
    Livewire::test(CoordinatorTopics::class)->assertSee('Deteksi Hoaks')->call('verifikasi', $t->id)->assertSee('Topik diverifikasi');
    expect($t->fresh()->status)->toBe('verified');

    $this->actingAs($this->mhs1)->get(route('m1.topik-dosen.index'))->assertForbidden();
    $this->actingAs($this->mhs1)->get(route('m1.topik.index'))->assertForbidden();
    $this->actingAs($this->p1)->get(route('m1.topik.index'))->assertOk()->assertSee('Deteksi Hoaks');
});

it('ganti judul: anggota mengajukan, satu pending, pembimbing menyetujui → judul kelompok berubah; judul lama di riwayat', function () {
    $svc = app(TitleChangeService::class);
    expect(fn () => $svc->request($this->group, $this->mhs1->id, ['new_title' => 'Sistem Monitoring Air', 'reason' => 'x']))->toThrow(ValidationException::class);
    expect(fn () => $svc->request($this->group, $this->mhs1->id, ['new_title' => 'Baru', 'reason' => '']))->toThrow(ValidationException::class);

    $r = $svc->request($this->group, $this->mhs1->id, ['new_title' => 'Monitoring Air Berbasis IoT', 'reason' => 'Fokus pada IoT']);
    expect(fn () => $svc->request($this->group, $this->mhs2->id, ['new_title' => 'Lain', 'reason' => 'x']))->toThrow(RuleViolationException::class);
    expect(fn () => $svc->approve($r, $this->mhs1->id))->toThrow(HttpException::class);

    $svc->approve($r, $this->p2->id);
    expect(app(GroupAccessGate::class)->summary($this->group)->currentTitle)->toBe('Monitoring Air Berbasis IoT')
        ->and($r->fresh()->old_title)->toBe('Sistem Monitoring Air')->and($r->fresh()->status)->toBe('approved');
});

it('ganti judul lewat halaman Judul: anggota mengajukan, Pembimbing Utama menolak dengan alasan', function () {
    $this->actingAs($this->mhs1);
    Livewire::test(GroupTitle::class, ['groupId' => $this->group])->set('newTitle', 'Judul Baru')->set('changeReason', 'Data tidak tersedia')
        ->call('requestChange')->assertHasNoErrors()->assertSee('Pengajuan ganti judul terkirim');
    $id = DB::table('title_change_requests')->where('ta_group_id', $this->group)->value('id');

    $this->actingAs($this->p1)->get(route('m1.groups.title', ['group' => $this->group]))->assertOk()->assertSee('Judul Baru');
    Livewire::test(GroupTitle::class, ['groupId' => $this->group])->call('startRejectChange', $id)->call('rejectChange')->assertHasErrors('rejectNote')
        ->set('rejectNote', 'Tetap pakai judul lama')->call('rejectChange')->assertHasNoErrors();
    expect(DB::table('title_change_requests')->where('id', $id)->value('status'))->toBe('rejected');
    $this->actingAs($this->luar)->get(route('m1.groups.title', ['group' => $this->group]))->assertForbidden();
});

it('menu Topik Dosen Koordinator memberi lencana jumlah topik yang menunggu verifikasi (12 Des 2026)', function () {
    $svc = app(TopicService::class);
    $a = $svc->save($this->p1, ['title' => 'Chatbot Perpustakaan', 'field' => 'NLP', 'description' => 'RAG koleksi']);
    $svc->save($this->p2, ['title' => 'Deteksi Hoaks', 'field' => 'NLP', 'description' => 'Bahasa Batak']);

    expect($this->actingAs($this->koor)->getJson(route('m1.menu.badges'))->assertOk()->json())->toMatchArray(['m1.topik-dosen.index' => 2, 'grup:Kelompok' => 2]);

    $svc->verify($this->koor, $a);
    expect($this->actingAs($this->koor)->getJson(route('m1.menu.badges'))->assertOk()->json())->toMatchArray(['m1.topik-dosen.index' => 1]);
});
