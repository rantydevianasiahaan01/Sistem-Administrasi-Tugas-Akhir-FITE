<?php

declare(strict_types=1);

// Guidance M04-01..05, -07 (Route API §8.1, §8.2, §8.5): jadwal bimbingan, MoM, persetujuan Pembimbing Utama,
// pembatalan Koordinator, bimbingan valid per mahasiswa, formulir bimbingan, halaman ruang kelompok.

use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\Files\FileAction;
use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul1\Contracts\Configuration\ConfigurationSnapshotBuilder;
use App\Modules\Modul1\Contracts\Workspace\RoomActor;
use App\Modules\Modul1\Features\Guidance\Livewire\FormValidationQueue;
use App\Modules\Modul1\Features\Guidance\Livewire\GuidanceRoom;
use App\Modules\Modul1\Features\Guidance\Livewire\MomValidationQueue;
use App\Modules\Modul1\Features\Guidance\Models\GuidanceSchedule;
use App\Modules\Modul1\Features\Guidance\Models\MeetingMinute;
use App\Modules\Modul1\Features\Guidance\Services\GuidanceFileAccess;
use App\Modules\Modul1\Features\Guidance\Services\GuidanceFormService;
use App\Modules\Modul1\Features\Guidance\Services\GuidanceProgressService;
use App\Modules\Modul1\Features\Guidance\Services\MeetingMinuteService;
use App\Modules\Modul1\Features\Guidance\Services\ScheduleService;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Features\Modul1\Support\Seed;

const BIM_PDF = "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF\n";

function bimPdf(string $name = 'MoM.pdf'): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, BIM_PDF.$name);
}

function bimActor($test, User $user): RoomActor
{
    $gate = app(GroupAccessGate::class);

    return RoomActor::of($gate, $gate->summary($test->group), $user);
}

/** Jadwal terkonfirmasi (dibuat langsung) untuk sesi MoM. */
function bimSesi($test, ?CarbonImmutable $at = null): GuidanceSchedule
{
    return GuidanceSchedule::query()->create([
        'ta_group_id' => $test->group, 'requested_by' => $test->mhs1->id, 'lecturer_id' => $test->p1->id,
        'scheduled_at' => $at ?? now()->subDay(), 'mode' => 'offline', 'location_or_link' => 'GD 5', 'agenda' => 'Bab 1',
        'status' => 'confirmed', 'confirmed_at' => now(),
    ]);
}

function bimMomData($test, GuidanceSchedule $s, array $over = []): array
{
    return $over + [
        'guidance_schedule_id' => $s->id, 'meeting_date' => CarbonImmutable::now('Asia/Jakarta')->toDateString(),
        'start_time' => '09:00', 'end_time' => '10:00', 'place_mode' => 'Luring · GD 5',
        'attendances' => [$test->mhs1->id => 'present', $test->mhs2->id => 'excused'],
        'lecturers' => [$test->p1->id], 'actions' => ['Kumpulkan 10 paper'],
    ];
}

beforeEach(function () {
    Seed::bindRealReaders();
    Storage::fake('local');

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

it('jadwal: anggota mengajukan ke pembimbing; waktu lampau dan dosen bukan pembimbing ditolak (M04-01 AC1–AC2)', function () {
    $svc = app(ScheduleService::class);
    $data = ['lecturer_id' => $this->p1->id, 'scheduled_at' => now('Asia/Jakarta')->addDay()->format('Y-m-d\TH:i'), 'mode' => 'offline', 'location_or_link' => 'GD 5', 'agenda' => 'Bab 1'];

    $s = $svc->propose(bimActor($this, $this->mhs1), $data);
    expect($s->status)->toBe('pending')
        ->and(DB::table('notifications')->where('notifiable_id', $this->p1->id)->exists())->toBeTrue();

    expect(fn () => $svc->propose(bimActor($this, $this->mhs1), ['scheduled_at' => now('Asia/Jakarta')->subHour()->format('Y-m-d\TH:i')] + $data))
        ->toThrow(ValidationException::class);
    expect(fn () => $svc->propose(bimActor($this, $this->mhs1), ['lecturer_id' => $this->luar->id] + $data))
        ->toThrow(ValidationException::class);
    expect(fn () => $svc->propose(bimActor($this, $this->p1), $data))->toThrow(RuleViolationException::class);
});

it('jadwal: waktu WIB dari form disimpan dengan benar (bukan bergeser 7 jam)', function () {
    $wib = CarbonImmutable::now('Asia/Jakarta')->addDay()->setTime(10, 0);
    $s = app(ScheduleService::class)->propose(bimActor($this, $this->mhs1), ['lecturer_id' => $this->p1->id,
        'scheduled_at' => $wib->format('Y-m-d\TH:i'), 'mode' => 'online', 'location_or_link' => 'https://meet', 'agenda' => 'A']);

    expect($s->fresh()->scheduled_at->setTimezone('Asia/Jakarta')->format('Y-m-d H:i'))->toBe($wib->format('Y-m-d H:i'));
});

it('jadwal: hanya pembimbing tujuan yang menanggapi; usul waktu lain diterima anggota; pengaju membatalkan sebelum dikonfirmasi', function () {
    $svc = app(ScheduleService::class);
    $mk = fn () => $svc->propose(bimActor($this, $this->mhs1), ['lecturer_id' => $this->p1->id,
        'scheduled_at' => now('Asia/Jakarta')->addDays(2)->format('Y-m-d\TH:i'), 'mode' => 'offline', 'location_or_link' => 'GD 5', 'agenda' => 'A']);

    $a = $mk();
    expect(fn () => $svc->confirm(bimActor($this, $this->p2), $a))->toThrow(RuleViolationException::class);
    $svc->confirm(bimActor($this, $this->p1), $a);
    expect($a->fresh()->status)->toBe('confirmed');

    $b = $mk();
    expect(fn () => $svc->reject(bimActor($this, $this->p1), $b, ''))->toThrow(ValidationException::class);
    $svc->reject(bimActor($this, $this->p1), $b, 'Bentrok rapat');
    expect($b->fresh()->status)->toBe('rejected')->and($b->fresh()->reject_reason)->toBe('Bentrok rapat');

    $c = $mk();
    $baru = now('Asia/Jakarta')->addDays(3)->setTime(13, 0);
    $svc->reschedule(bimActor($this, $this->p1), $c, $baru->format('Y-m-d\TH:i'));
    $svc->acceptReschedule(bimActor($this, $this->mhs2), $c->fresh());
    expect($c->fresh()->status)->toBe('confirmed')
        ->and($c->fresh()->scheduled_at->setTimezone('Asia/Jakarta')->format('H:i'))->toBe('13:00');

    $d = $mk();
    expect(fn () => $svc->cancel(bimActor($this, $this->mhs2), $d))->toThrow(RuleViolationException::class);
    $svc->cancel(bimActor($this, $this->mhs1), $d);
    expect(GuidanceSchedule::query()->find($d->id))->toBeNull()
        ->and(fn () => $svc->cancel(bimActor($this, $this->mhs1), $a->fresh()))->toThrow(RuleViolationException::class);
});

it('MoM: hanya untuk sesi terkonfirmasi, satu per sesi; tanggal, jam, kehadiran, narasumber, dan action item divalidasi (M04-02)', function () {
    $svc = app(MeetingMinuteService::class);
    $mhs = bimActor($this, $this->mhs1);

    $pending = bimSesi($this);
    $pending->forceFill(['status' => 'pending'])->save();
    expect(fn () => $svc->submit($mhs, bimMomData($this, $pending), bimPdf()))->toThrow(RuleViolationException::class);

    $s = bimSesi($this);
    $err = function (array $over) use ($svc, $mhs, $s) {
        try {
            $svc->submit($mhs, bimMomData($this, $s, $over), bimPdf());
        } catch (ValidationException $e) {
            return array_keys($e->errors());
        }

        return [];
    };
    expect($err(['meeting_date' => now('Asia/Jakarta')->addDay()->toDateString()]))->toContain('meeting_date')
        ->and($err(['meeting_date' => now('Asia/Jakarta')->subDays(8)->toDateString()]))->toContain('meeting_date')
        ->and($err(['end_time' => '08:00']))->toContain('end_time')
        ->and($err(['attendances' => [$this->mhs1->id => 'absent', $this->mhs2->id => 'excused']]))->toContain('attendances')
        ->and($err(['lecturers' => [$this->luar->id]]))->toContain('lecturers')
        ->and($err(['actions' => ['a', 'b', 'c', 'd']]))->toContain('actions');

    $mom = $svc->submit($mhs, bimMomData($this, $s), bimPdf());
    expect($mom->status)->toBe('pending')->and($mom->sequence_number)->toBe(1)->and($mom->actionItems)->toHaveCount(1)
        ->and(fn () => $svc->submit($mhs, bimMomData($this, $s), bimPdf()))->toThrow(RuleViolationException::class);

    $mom2 = $svc->submit($mhs, bimMomData($this, bimSesi($this)), bimPdf('MoM2.pdf'));
    expect($mom2->sequence_number)->toBe(2);
});

it('MoM: hanya Pembimbing Utama menyetujui/mengembalikan; anggota unggah ulang; Koordinator membatalkan yang disetujui (M04-03)', function () {
    $svc = app(MeetingMinuteService::class);
    $mom = $svc->submit(bimActor($this, $this->mhs1), bimMomData($this, bimSesi($this)), bimPdf());

    expect(fn () => $svc->approve(bimActor($this, $this->p2), $mom))->toThrow(RuleViolationException::class)
        ->and(fn () => $svc->approve(bimActor($this, $this->koor), $mom))->toThrow(RuleViolationException::class)
        ->and(fn () => $svc->return(bimActor($this, $this->p1), $mom, ' '))->toThrow(ValidationException::class);

    $svc->return(bimActor($this, $this->p1), $mom, 'Lengkapi kehadiran');
    expect($mom->fresh()->status)->toBe('returned')->and($mom->fresh()->return_note)->toBe('Lengkapi kehadiran');

    $ulang = $svc->submit(bimActor($this, $this->mhs2), bimMomData($this, $mom->schedule, ['attendances' => [$this->mhs1->id => 'present', $this->mhs2->id => 'present']]), null, $mom->fresh());
    expect($ulang->status)->toBe('pending')->and($ulang->return_note)->toBeNull()->and($ulang->id)->toBe($mom->id);

    $svc->approve(bimActor($this, $this->p1), $mom->fresh());
    $progress = app(GuidanceProgressService::class);
    expect($mom->fresh()->status)->toBe('pending_coordinator')->and($mom->fresh()->approved_by)->toBe($this->p1->id)
        ->and(fn () => $svc->submit(bimActor($this, $this->mhs1), bimMomData($this, $mom->schedule), bimPdf(), $mom->fresh()))->toThrow(RuleViolationException::class)
        ->and(app(GuidanceProgressService::class)->validCounts($this->group))->toBe([]);

    // Validasi berjenjang (prototipe v6 langkah 9): hanya Koordinator yang memvalidasi; feedback opsional tapi harus lengkap.
    expect(fn () => $svc->validate(bimActor($this, $this->p1), $mom->fresh()))->toThrow(RuleViolationException::class)
        ->and(fn () => $svc->validate(bimActor($this, $this->koor), $mom->fresh(), 'direction', ''))->toThrow(ValidationException::class);
    $svc->validate(bimActor($this, $this->koor), $mom->fresh(), 'direction', 'Tambahkan target tanggal.');
    expect($mom->fresh()->status)->toBe('approved')->and($mom->fresh()->validated_by)->toBe($this->koor->id)
        ->and($mom->fresh()->feedbacks->pluck('content')->all())->toBe(['Tambahkan target tanggal.']);

    $progress = app(GuidanceProgressService::class);
    expect($progress->validCount($this->group, $this->mhs1->id))->toBe(1)
        ->and($progress->validCount($this->group, $this->mhs2->id))->toBe(1);

    expect(fn () => $svc->cancel(bimActor($this, $this->p1), $mom->fresh(), 'x'))->toThrow(RuleViolationException::class)
        ->and(fn () => $svc->cancel(bimActor($this, $this->koor), $mom->fresh(), ''))->toThrow(ValidationException::class);
    $svc->cancel(bimActor($this, $this->koor), $mom->fresh(), 'Sesi fiktif');
    expect($mom->fresh()->status)->toBe('cancelled')
        ->and($progress->validCount($this->group, $this->mhs1->id))->toBe(0);
});

it('bimbingan valid per mahasiswa: anggota izin tidak dihitung (M04-05)', function () {
    $svc = app(MeetingMinuteService::class);
    $mom = $svc->submit(bimActor($this, $this->mhs1), bimMomData($this, bimSesi($this)), bimPdf());
    $svc->approve(bimActor($this, $this->p1), $mom);
    $svc->validate(bimActor($this, $this->koor), $mom->fresh());

    $rows = collect(app(GuidanceProgressService::class)->forGroup(app(GroupAccessGate::class)->summary($this->group)))->keyBy('student_id');
    expect($rows[$this->mhs1->id]['valid_count'])->toBe(1)
        ->and($rows[$this->mhs2->id]['valid_count'])->toBe(0)
        ->and($rows[$this->mhs1->id]['minimum'])->toBe(8);
});

it('formulir bimbingan: per kelompok per fase, diunggah Pembimbing 1, divalidasi Koordinator; revisi wajib catatan (M04-07, v6)', function () {
    $svc = app(GuidanceFormService::class);
    expect(fn () => $svc->submit(bimActor($this, $this->mhs1), 'ta_1', bimPdf('Form.pdf')))->toThrow(RuleViolationException::class)
        ->and(fn () => $svc->submit(bimActor($this, $this->p2), 'ta_1', bimPdf('Form.pdf')))->toThrow(RuleViolationException::class);
    $f = $svc->submit(bimActor($this, $this->p1), 'ta_1', bimPdf('Form.pdf'));
    expect($f->status)->toBe('pending')->and($f->student_id)->toBeNull()
        ->and(fn () => $svc->submit(bimActor($this, $this->p1), 'ta_1', bimPdf('Form2.pdf')))->toThrow(RuleViolationException::class)
        ->and(fn () => $svc->approve(bimActor($this, $this->p1), $f))->toThrow(RuleViolationException::class)
        ->and(fn () => $svc->requestRevision(bimActor($this, $this->koor), $f, ''))->toThrow(ValidationException::class);

    $svc->requestRevision(bimActor($this, $this->koor), $f, 'Tanda tangan kurang');
    expect($f->fresh()->status)->toBe('revision_requested');

    $f2 = $svc->submit(bimActor($this, $this->p1), 'ta_1', bimPdf('Form3.pdf'));
    expect($f2->id)->toBe($f->id)->and($f2->status)->toBe('pending');
    $svc->approve(bimActor($this, $this->koor), $f2->fresh());
    expect($svc->approvedFor($this->group, $this->mhs1->id, 'ta_1'))->toBeTrue()
        ->and($svc->approvedFor($this->group, $this->mhs2->id, 'ta_1'))->toBeTrue()
        ->and($svc->approvedFor($this->group, $this->mhs1->id, 'ta_2'))->toBeFalse();
});

it('Validasi Dokumen › Formulir bimbingan: Koordinator TA menyetujui atau meminta revisi langsung dari antrean (12 Des 2026)', function () {
    $svc = app(GuidanceFormService::class);
    $f1 = $svc->submit(bimActor($this, $this->p1), 'ta_1', bimPdf('Form.pdf'));
    $f2 = $svc->submit(bimActor($this, $this->p1), 'ta_2', bimPdf('Form2.pdf'));
    expect($this->actingAs($this->koor)->getJson(route('m1.menu.badges'))->json())->toMatchArray(['m1.validasi-dokumen.index' => 2]);
    $this->actingAs($this->koor)->get(route('m1.validasi-dokumen.index', ['tab' => 'formulir']))->assertOk()
        ->assertSee('Validasi Dokumen')->assertSee('Menunggu validasi (2)')->assertSee('Formulir bimbingan TA-I');

    Livewire::actingAs($this->koor)->test(FormValidationQueue::class)
        ->call('setujui', $f1->id)->assertHasNoErrors()->assertSee('disetujui.')
        ->call('bukaRevisi', $f2->id)->call('mintaRevisi')->assertHasErrors('catatan')
        ->set('catatan', 'Tanda tangan kurang')->call('mintaRevisi')->assertHasNoErrors()->assertSee('Menunggu validasi (0)');
    expect($f1->fresh()->status)->toBe('approved')->and($f2->fresh()->status)->toBe('revision_requested');
    $this->actingAs($this->p1)->get(route('m1.validasi-dokumen.index'))->assertForbidden();
});

it('sebelum pembimbing dipublikasikan semua aksi ditolak (403 "Pembimbing belum dipublikasikan")', function () {
    DB::table('ta_groups')->where('id', $this->group)->update(['is_published' => false, 'published_at' => null]);

    expect(fn () => app(ScheduleService::class)->propose(bimActor($this, $this->mhs1), ['lecturer_id' => $this->p1->id]))
        ->toThrow(RuleViolationException::class, 'Aksi ditolak');
    $this->actingAs($this->mhs1)->get("/kelompok/{$this->group}/jadwal")->assertOk()->assertSee('Bimbingan belum aktif');
});

it('halaman ruang bimbingan: anggota, pembimbing, Koordinator boleh; mahasiswa lain dan dosen luar 403', function () {
    foreach ([$this->mhs1, $this->p1, $this->p2, $this->koor] as $u) {
        $this->actingAs($u)->get("/kelompok/{$this->group}/jadwal")->assertOk()->assertSee('Jadwal bimbingan')->assertSee('id="judul-mom"', false);
    }
    foreach ([$this->mhsLain, $this->luar] as $u) {
        $this->actingAs($u)->get("/kelompok/{$this->group}/jadwal")->assertForbidden();
    }
    $this->actingAs($this->mhs1)->get("/kelompok/{$this->group}/formulir-bimbingan")->assertOk()->assertSee('Formulir bimbingan TA-I');
});

it('Livewire: anggota mengajukan jadwal, Pembimbing 1 mengonfirmasi, anggota mengunggah MoM, Pembimbing 1 menyetujui', function () {
    $this->actingAs($this->mhs1);
    Livewire::test(GuidanceRoom::class, ['groupId' => $this->group])
        ->set('jadwalWaktu', now('Asia/Jakarta')->addDay()->format('Y-m-d\TH:i'))->set('jadwalDosen', (string) $this->p1->id)
        ->set('jadwalTempat', 'GD 5')->set('jadwalAgenda', 'Bab 2')
        ->call('ajukanJadwal')->assertHasNoErrors()->assertSee('Menunggu Konfirmasi');

    $s = GuidanceSchedule::query()->where('ta_group_id', $this->group)->firstOrFail();
    $this->actingAs($this->p1);
    Livewire::test(GuidanceRoom::class, ['groupId' => $this->group])->call('konfirmasi', $s->id)->assertSee('Terkonfirmasi');
    $s->forceFill(['scheduled_at' => now()->subHour()])->save();

    $this->actingAs($this->mhs1);
    Livewire::test(GuidanceRoom::class, ['groupId' => $this->group])
        ->call('bukaMom', $s->id)->set('momMulai', '09:00')->set('momSelesai', '10:00')->set('momFile', bimPdf())
        ->call('kirimMom')->assertHasNoErrors()->assertSee('Menunggu Persetujuan Pembimbing');

    $mom = MeetingMinute::query()->where('ta_group_id', $this->group)->firstOrFail();
    $this->actingAs($this->p1);
    Livewire::test(GuidanceRoom::class, ['groupId' => $this->group])
        ->set('targetId', $mom->id)->call('setujuiMom')->assertSee('MoM disetujui dan diteruskan ke Koordinator TA')
        ->assertSee('Menunggu validasi Koordinator TA.');
    expect($mom->fresh()->status)->toBe('pending_coordinator');

    $this->actingAs($this->koor);
    Livewire::test(GuidanceRoom::class, ['groupId' => $this->group])
        ->assertSee('Validasi MoM yang telah disetujui Pembimbing Utama')
        ->set('targetId', $mom->id)->set('fbTipe', 'evaluation')->call('validasiMom')->assertHasErrors('fbIsi')
        ->set('fbIsi', 'Rapi.')->call('validasiMom')->assertHasNoErrors()->assertSee('MoM divalidasi dan feedback dikirim.')
        ->assertSee('Tervalidasi')->assertSee('Feedback · Evaluasi');
    expect($mom->fresh()->status)->toBe('approved');
});

it('Koordinator mengembalikan MoM yang menunggu validasi; unggah ulang kembali ke Pembimbing 1 (prototipe v6)', function () {
    $svc = app(MeetingMinuteService::class);
    $mom = $svc->submit(bimActor($this, $this->mhs1), bimMomData($this, bimSesi($this)), bimPdf());
    expect(fn () => $svc->returnByCoordinator(bimActor($this, $this->koor), $mom, 'x'))->toThrow(RuleViolationException::class);
    $svc->approve(bimActor($this, $this->p1), $mom);
    expect(fn () => $svc->returnByCoordinator(bimActor($this, $this->koor), $mom->fresh(), ' '))->toThrow(ValidationException::class);
    $svc->returnByCoordinator(bimActor($this, $this->koor), $mom->fresh(), 'Form MoM tidak terbaca');
    expect($mom->fresh()->status)->toBe('returned')->and($mom->fresh()->returned_by_coordinator)->toBeTrue();

    $ulang = $svc->submit(bimActor($this, $this->mhs1), bimMomData($this, $mom->schedule), bimPdf('ulang.pdf'), $mom->fresh());
    expect($ulang->status)->toBe('pending')->and($ulang->returned_by_coordinator)->toBeFalse()->and($ulang->approved_by)->toBeNull()
        ->and($svc->pendingFor(bimActor($this, $this->p1)))->toBe(1);
});

it('file Form MoM hanya untuk anggota, pembimbing, dan Koordinator prodi', function () {
    $mom = app(MeetingMinuteService::class)->submit(bimActor($this, $this->mhs1), bimMomData($this, bimSesi($this)), bimPdf());
    $access = app(GuidanceFileAccess::class);
    $act = FileAction::Download;

    expect($access->resolve($mom->file_id, $this->mhs2->id, $act))->toBeTrue()
        ->and($access->resolve($mom->file_id, $this->p2->id, $act))->toBeTrue()
        ->and($access->resolve($mom->file_id, $this->koor->id, $act))->toBeTrue()
        ->and($access->resolve($mom->file_id, $this->mhsLain->id, $act))->toBeFalse()
        ->and($access->resolve(999999, $this->mhs1->id, $act))->toBeNull();
});

it('Beranda Pembimbing Utama menampilkan MoM yang menunggu persetujuannya; Pembimbing 2 tidak (9 Des 2026)', function () {
    app(MeetingMinuteService::class)->submit(bimActor($this, $this->mhs1), bimMomData($this, bimSesi($this)), bimPdf());

    $this->actingAs($this->p1)->get('/dashboard')->assertOk()
        ->assertSee('Perlu persetujuan Anda')->assertSee('Tinjau 1 MoM')->assertSee('1 MoM menunggu');
    $this->actingAs($this->p2)->get('/dashboard')->assertOk()
        ->assertDontSee('Perlu persetujuan Anda')->assertDontSee('Tinjau 1 MoM');
});

it('halaman Validasi MoM & LA (Koordinator): MoM menunggu validasi tampil dan dapat divalidasi langsung (prototipe v6 K-20)', function () {
    $svc = app(MeetingMinuteService::class);
    $mom = $svc->submit(bimActor($this, $this->mhs1), bimMomData($this, bimSesi($this)), bimPdf());
    $svc->approve(bimActor($this, $this->p1), $mom);

    $this->actingAs($this->koor)->get(route('m1.validasi-mom.index'))->assertOk()
        ->assertSee('Validasi MoM')->assertDontSee('LA MoM')->assertSee('MoM '.$mom->code());
    // Lencana merah menu Validasi MoM (12 Des 2026).
    expect($this->actingAs($this->koor)->getJson(route('m1.menu.badges'))->assertOk()->json())->toMatchArray(['m1.validasi-mom.index' => 1]);
    Livewire::actingAs($this->koor)->test(MomValidationQueue::class)
        ->assertSee('Menunggu validasi (1)')
        ->call('buka', $mom->id, 'q-validasi-mom')->call('validasi')->assertHasNoErrors()->assertSee('divalidasi.')
        ->assertSee('Menunggu validasi (0)')->assertSee('Tervalidasi');
    expect($mom->fresh()->status)->toBe('approved');
    $this->actingAs($this->p1)->get(route('m1.validasi-mom.index'))->assertForbidden();
});
