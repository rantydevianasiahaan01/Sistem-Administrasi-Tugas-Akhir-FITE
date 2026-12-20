<?php

declare(strict_types=1);

// WeeklyReports M04-06/-12/-13/-14/-15 dan Monitoring M04-08: LA mingguan (unggah, terlambat, persetujuan
// Pembimbing Utama, pembatalan dan feedback Koordinator), pengingat LA, kelompok tidak aktif, halaman Koordinator.

use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\Files\FileAction;
use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul1\Contracts\Configuration\ConfigurationSnapshotBuilder;
use App\Modules\Modul1\Contracts\WeeklyReports\WeeklyReportReader;
use App\Modules\Modul1\Contracts\Workspace\RoomActor;
use App\Modules\Modul1\Features\Configuration\Services\ProfileService;
use App\Modules\Modul1\Features\Monitoring\Livewire\GroupMonitoring;
use App\Modules\Modul1\Features\Monitoring\Services\InactivityService;
use App\Modules\Modul1\Features\WeeklyReports\Livewire\LaValidationQueue;
use App\Modules\Modul1\Features\WeeklyReports\Livewire\WeeklyReportRoom;
use App\Modules\Modul1\Features\WeeklyReports\Models\WeeklyReport;
use App\Modules\Modul1\Features\WeeklyReports\Services\WeeklyReportFileAccess;
use App\Modules\Modul1\Features\WeeklyReports\Services\WeeklyReportService;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Features\Modul1\Support\Seed;

function laPdf(string $name = 'LA.pdf'): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF\n".$name);
}

function laActor($test, User $user): RoomActor
{
    $gate = app(GroupAccessGate::class);

    return RoomActor::of($gate, $gate->summary($test->group), $user);
}

beforeEach(function () {
    // Periode mulai Senin 17 Agt 2026; sekarang Kamis 3 Sep 2026 10.00 WIB = minggu ke-3 (tenggat Jumat 23.59).
    $this->travelTo(CarbonImmutable::parse('2026-09-03 10:00', 'Asia/Jakarta'));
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
    // Alur normal (SRS IF 3.2 butir 4): pembimbing dipublikasikan pada minggu ke-1 periode.
    DB::table('ta_groups')->where('id', $this->group)->update(['is_published' => true, 'published_at' => '2026-08-17 09:00:00+07', 'room_stage' => 'c']);
});

it('unggah LA: minggu berjalan tepat waktu, minggu lalu Terlambat; minggu depan 422; kedua kali 409; P1 dinotifikasi', function () {
    $svc = app(WeeklyReportService::class);
    $a = laActor($this, $this->mhs1);
    expect($svc->currentWeek($a->group))->toBe(3);

    $la3 = $svc->submit($a, 3, laPdf());
    $la2 = $svc->submit($a, 2, laPdf());
    expect($la3->status)->toBe('pending')->and($la3->is_late)->toBeFalse()
        ->and($la2->is_late)->toBeTrue()
        ->and($la3->period_start->toDateString())->toBe('2026-08-31')
        ->and(DB::table('notifications')->where('notifiable_id', $this->p1->id)->count())->toBe(2);

    expect(fn () => $svc->submit($a, 4, laPdf()))->toThrow(ValidationException::class);
    expect(fn () => $svc->submit($a, 3, laPdf()))->toThrow(RuleViolationException::class);
    expect(fn () => $svc->submit($a, 1, null))->toThrow(ValidationException::class);
    expect(fn () => $svc->submit(laActor($this, $this->p1), 1, laPdf()))->toThrow(RuleViolationException::class);
});

it('LA ditolak sebelum pembimbing dipublikasikan', function () {
    DB::table('ta_groups')->where('id', $this->group)->update(['is_published' => false, 'room_stage' => 'b']);

    expect(fn () => app(WeeklyReportService::class)->submit(laActor($this, $this->mhs1), 1, laPdf()))->toThrow(RuleViolationException::class);
});

it('hanya Pembimbing Utama menyetujui / mengembalikan; dikembalikan dapat diunggah ulang (M04-12)', function () {
    $svc = app(WeeklyReportService::class);
    $la = $svc->submit(laActor($this, $this->mhs1), 3, laPdf());

    expect(fn () => $svc->approve(laActor($this, $this->p2), $la, laPdf('TTD.pdf')))->toThrow(RuleViolationException::class);
    expect(fn () => $svc->return(laActor($this, $this->p1), $la, ' '))->toThrow(ValidationException::class);
    $svc->return(laActor($this, $this->p1), $la, 'Lengkapi bagian kendala.');
    expect($la->fresh()->status)->toBe('returned');

    $baru = $svc->submit(laActor($this, $this->mhs2), 3, laPdf('LA2.pdf'));
    expect($baru->id)->toBe($la->id)->and($baru->status)->toBe('pending')->and($baru->return_note)->toBeNull();

    // Pembimbing 1 wajib mengunggah LA bertanda tangan (bagan alur 12 Des 2026).
    expect(fn () => $svc->approve(laActor($this, $this->p1), $baru, null))->toThrow(ValidationException::class);
    expect($baru->fresh()->status)->toBe('pending');
    $svc->approve(laActor($this, $this->p1), $baru, laPdf('LA-TTD.pdf'));
    expect($baru->fresh()->status)->toBe('pending_coordinator')->and($baru->fresh()->approved_by)->toBe($this->p1->id)
        ->and($baru->fresh()->signed_file_id)->not->toBeNull()->not->toBe($baru->fresh()->file_id);
    expect(fn () => $svc->approve(laActor($this, $this->p1), $baru->fresh(), laPdf('TTD.pdf')))->toThrow(RuleViolationException::class);

    // Validasi berjenjang (prototipe v6): Koordinator memvalidasi atau mengembalikan; pembimbing tidak.
    expect(fn () => $svc->validate(laActor($this, $this->p1), $baru->fresh(), 'evaluation', 'Baik.'))->toThrow(RuleViolationException::class)
        ->and($svc->pendingFor(laActor($this, $this->koor)))->toBe(1);
    $svc->returnByCoordinator(laActor($this, $this->koor), $baru->fresh(), 'Periode salah.');
    expect($baru->fresh()->status)->toBe('returned')->and($baru->fresh()->returned_by_coordinator)->toBeTrue();
    $ketiga = $svc->submit(laActor($this, $this->mhs1), 3, laPdf('LA3.pdf'));
    expect($ketiga->signed_file_id)->toBeNull(); // unggah ulang menghapus tanda tangan lama
    $svc->approve(laActor($this, $this->p1), $ketiga, laPdf('LA3-TTD.pdf'));
    // Validasi wajib disertai feedback (bagan alur 12 Des 2026).
    expect(fn () => $svc->validate(laActor($this, $this->koor), $ketiga->fresh(), '', ''))->toThrow(ValidationException::class);
    expect($ketiga->fresh()->status)->toBe('pending_coordinator');
    $svc->validate(laActor($this, $this->koor), $ketiga->fresh(), 'evaluation', 'Capaian minggu ini sudah jelas.');
    expect($ketiga->fresh()->status)->toBe('approved')->and($ketiga->fresh()->validated_by)->toBe($this->koor->id)
        ->and($ketiga->fresh()->feedbacks()->sole()->content)->toBe('Capaian minggu ini sudah jelas.');
});

it('Koordinator membatalkan LA (alasan wajib) lalu kelompok unggah ulang (M04-14)', function () {
    $svc = app(WeeklyReportService::class);
    $la = $svc->submit(laActor($this, $this->mhs1), 3, laPdf());
    $svc->approve(laActor($this, $this->p1), $la, laPdf('TTD.pdf'));

    expect(fn () => $svc->cancel(laActor($this, $this->p1), $la->fresh(), 'x'))->toThrow(RuleViolationException::class);
    expect(fn () => $svc->cancel(laActor($this, $this->koor), $la->fresh(), ''))->toThrow(ValidationException::class);
    $svc->cancel(laActor($this, $this->koor), $la->fresh(), 'File bukan Form LA.');
    expect($la->fresh()->status)->toBe('cancelled')
        ->and($svc->pendingFor(laActor($this, $this->mhs1)))->toBe(1);

    expect($svc->submit(laActor($this, $this->mhs1), 3, laPdf())->status)->toBe('pending');
});

it('feedback Koordinator: tipe wajib, HTML dibuang, disimpan terenkripsi, tanpa balasan (M04-13)', function () {
    $svc = app(WeeklyReportService::class);
    $la = $svc->submit(laActor($this, $this->mhs1), 3, laPdf());

    expect(fn () => $svc->feedback(laActor($this, $this->koor), $la, 'x', 'isi'))->toThrow(ValidationException::class);
    expect(fn () => $svc->feedback(laActor($this, $this->mhs1), $la, 'direction', 'isi'))->toThrow(RuleViolationException::class);

    $fb = $svc->feedback(laActor($this, $this->koor), $la, 'direction', '<script>x</script><b>Fokus</b> uji sensor');
    expect($fb->fresh()->content)->toBe('xFokus uji sensor');
    $raw = DB::table('la_feedbacks')->where('id', $fb->id)->value('content');
    expect($raw)->not->toContain('Fokus');
    expect(DB::table('notifications')->where('notifiable_id', $this->mhs2->id)->where('data', 'like', '%la_feedback%')->exists())->toBeTrue();
});

it('akses berkas LA: anggota, pembimbing, Koordinator; mahasiswa lain dan dosen luar tidak', function () {
    $la = app(WeeklyReportService::class)->submit(laActor($this, $this->mhs1), 3, laPdf());
    $acc = app(WeeklyReportFileAccess::class);

    expect($acc->resolve($la->file_id, $this->mhs2->id, FileAction::View))->toBeTrue()
        ->and($acc->resolve($la->file_id, $this->p2->id, FileAction::View))->toBeTrue()
        ->and($acc->resolve($la->file_id, $this->koor->id, FileAction::View))->toBeTrue()
        ->and($acc->resolve($la->file_id, $this->mhsLain->id, FileAction::View))->toBeFalse()
        ->and($acc->resolve($la->file_id, $this->luar->id, FileAction::View))->toBeFalse();

    app(WeeklyReportService::class)->approve(laActor($this, $this->p1), $la, laPdf('TTD.pdf'));
    $ttd = (int) $la->fresh()->signed_file_id;
    expect($acc->resolve($ttd, $this->mhs1->id, FileAction::View))->toBeTrue()
        ->and($acc->resolve($ttd, $this->koor->id, FileAction::View))->toBeTrue()
        ->and($acc->resolve($ttd, $this->mhsLain->id, FileAction::View))->toBeFalse();
});

it('halaman LA: anggota melihat & unggah lewat Livewire; luar 403; tautan detail mengarah ke minggu', function () {
    $this->actingAs($this->mhs1)->get(route('m1.groups.weekly-reports', ['group' => $this->group]))
        ->assertOk()->assertSee('LA ke-3')->assertSee('Minggu ke-3 periode')->assertDontSee('Mulai minggu ke-')
        ->assertSee('Tenggat setiap Jumat, 23.59 WIB');
    $this->actingAs($this->mhsLain)->get(route('m1.groups.weekly-reports', ['group' => $this->group]))->assertForbidden();
    $this->actingAs($this->luar)->get(route('m1.groups.weekly-reports', ['group' => $this->group]))->assertForbidden();

    $this->actingAs($this->mhs1);
    Livewire::test(WeeklyReportRoom::class, ['groupId' => $this->group])
        ->call('bukaUnggah', 3)->set('berkas', laPdf())->call('unggah')->assertHasNoErrors();
    $la = WeeklyReport::query()->where('ta_group_id', $this->group)->sole();

    $this->actingAs($this->p1)->get(route('m1.groups.weekly-reports.show', ['group' => $this->group, 'weeklyReport' => $la->id]))
        ->assertRedirect(route('m1.groups.weekly-reports', ['group' => $this->group, 'w' => 3]));
    $this->actingAs($this->p1);
    Livewire::test(WeeklyReportRoom::class, ['groupId' => $this->group])->assertSee('Setujui')
        ->call('buka', $la->id, 'setujui-la')->assertSee('Unggah LA bertanda tangan.')
        ->call('setujui')->assertHasErrors('berkasTtd')
        ->set('berkasTtd', laPdf('TTD.pdf'))->call('setujui')->assertHasNoErrors()->assertSee('Menunggu Validasi Koordinator')
        ->assertSee('LA bertanda tangan');
    expect($la->fresh()->status)->toBe('pending_coordinator');

    $this->actingAs($this->koor);
    Livewire::test(WeeklyReportRoom::class, ['groupId' => $this->group])->assertSee('Validasi')
        ->call('buka', $la->id, 'validasi-la')->call('validasi')->assertHasErrors(['fbTipe', 'fbIsi'])
        ->set('fbTipe', 'direction')->set('fbIsi', 'Lanjutkan pengujian sensor.')->call('validasi')->assertHasNoErrors()
        ->assertSee('Tervalidasi')->assertSee('Lanjutkan pengujian sensor.');
    expect($la->fresh()->status)->toBe('approved');
});

it('pengingat LA H-1: hanya kelompok yang belum unggah, sekali per minggu (M04-15)', function () {
    $this->travelTo(CarbonImmutable::parse('2026-09-04 08:00', 'Asia/Jakarta'));
    $this->artisan('la:send-reminders')->assertSuccessful();
    $this->artisan('la:send-reminders')->assertSuccessful();
    expect(DB::table('notifications')->where('notifiable_id', $this->mhs1->id)->where('data', 'like', '%la_reminder%')->count())->toBe(1)
        ->and(DB::table('notifications')->where('data', 'like', '%Pengingat LA minggu ke-%')->exists())->toBeTrue() // DEF-M04-002
        ->and(DB::table('notifications')->where('data', 'like', '%periode)%')->exists())->toBeFalse();

    DB::table('notifications')->delete();
    app(WeeklyReportService::class)->submit(laActor($this, $this->mhs1), 3, laPdf());
    $this->artisan('la:send-reminders')->assertSuccessful();
    expect(DB::table('notifications')->where('data', 'like', '%la_reminder%')->count())->toBe(0);
});

it('kelompok tidak aktif setelah N minggu tanpa MoM disetujui maupun LA; LA baru mengaktifkan (M04-08)', function () {
    $gate = app(GroupAccessGate::class);
    $svc = app(InactivityService::class);
    // Tanpa aktivitas sejak mulai periode (17 Agt) → 2 minggu ≥ ambang 2.
    expect($svc->evaluate($gate->summary($this->group))['status'])->toBe('tidak_aktif')
        ->and($svc->evaluate($gate->summary($this->group))['missing'])->toBe([1, 2]);

    app(WeeklyReportService::class)->submit(laActor($this, $this->mhs1), 3, laPdf());
    $e = $svc->evaluate($gate->summary($this->group));
    expect($e['status'])->toBe('aktif')->and($e['last_la'])->not->toBeNull();

    $this->travelTo(CarbonImmutable::parse('2026-09-11 10:00', 'Asia/Jakarta'));
    expect($svc->evaluate($gate->summary($this->group))['status'])->toBe('peringatan');
});

it('kelompok yang baru dibimbing di tengah periode: LA mulai minggu publikasi, minggu sebelumnya tidak ditagih (FR-M04-01 AC2)', function () {
    DB::table('ta_groups')->where('id', $this->group)->update(['published_at' => now()]); // dipublikasikan minggu ke-3
    $gate = app(GroupAccessGate::class);
    $svc = app(WeeklyReportService::class);
    $g = $gate->summary($this->group);

    expect($svc->firstWeek($g))->toBe(3)
        ->and(app(WeeklyReportReader::class)->missingWeeks($g))->toBe([])
        ->and(app(InactivityService::class)->evaluate($g)['status'])->toBe('aktif');
    expect(fn () => $svc->submit(laActor($this, $this->mhs1), 2, laPdf()))->toThrow(ValidationException::class);

    $this->actingAs($this->mhs1);
    Livewire::test(WeeklyReportRoom::class, ['groupId' => $this->group])
        ->assertSee('Mulai minggu ke-3 periode')->assertSeeInOrder(['LA ke-1', 'Minggu ke-3 periode'])
        ->assertDontSee('LA ke-2')->assertDontSee('Minggu ke-2 periode')->assertDontSee('Minggu ke-1 periode');
    // Notifikasi memakai urutan LA kelompok, dengan minggu periode sebagai keterangan.
    $svc->submit(laActor($this, $this->mhs1), 3, laPdf());
    expect(DB::table('notifications')->where('notifiable_id', $this->p1->id)->where('data', 'like', '%LA minggu ke-3 TAIF-3 menunggu persetujuan%')->exists())->toBeTrue();
});

it('halaman Pemantauan & Validasi MoM/LA hanya Koordinator; pengingat dikirim ke anggota dan P1', function () {
    $this->actingAs($this->koor)->get(route('m1.monitoring.index'))->assertOk()->assertSee('Pemantauan Kelompok')->assertSee('TAIF-3')->assertSee('Tidak aktif');
    $this->actingAs($this->koor)->get(route('m1.validasi-mom.index'))->assertOk()->assertSee('Validasi MoM')->assertDontSee('LA MoM')->assertDontSee('LA mingguan');
    $this->actingAs($this->p1)->get(route('m1.monitoring.index'))->assertForbidden();
    $this->actingAs($this->mhs1)->get(route('m1.validasi-mom.index'))->assertForbidden();

    $this->actingAs($this->koor);
    Livewire::test(GroupMonitoring::class)->call('ingatkan', $this->group)->assertSee('Pengingat dikirim');
    expect(DB::table('notifications')->whereIn('notifiable_id', [$this->mhs1->id, $this->p1->id])->where('data', 'like', '%inactivity_reminder%')->count())->toBe(2);
});

it('Pemantauan tanpa kotak "Aturan aktif"; kartu ringkasan menyaring status; tenggat LA tampil (revisi 8 Des 2026)', function () {
    $this->actingAs($this->koor)->get(route('m1.monitoring.index'))->assertOk()
        ->assertDontSee('Aturan aktif')->assertDontSee('Cara sistem menangani kelompok tidak aktif')
        ->assertSee('Tenggat LA mingguan')->assertSee('WIB');

    $this->actingAs($this->koor);
    Livewire::test(GroupMonitoring::class)
        ->call('saring', 'aktif')->assertSet('status', 'aktif')->assertDontSee('TAIF-3')->assertSee('Tidak ada kelompok yang cocok')
        ->call('saring', 'aktif')->assertSet('status', '')->assertSee('TAIF-3')
        ->call('saring', 'tidak_aktif')->call('resetFilter')->assertSet('status', '')->assertSet('pembimbing', '');
});

it('Beranda Koordinator formal dan sederhana: ringkasan, tabel tindakan, tabel Seminar & Sidang (revisi 9 Des 2026)', function () {
    $this->actingAs($this->koor)->get('/dashboard')->assertOk()
        ->assertSee('Beranda · Koordinator TA')->assertSee('Tugas menunggu')->assertSee('Mahasiswa Layak')->assertSee('Perlu perhatian')
        ->assertSee('Perlu tindakan Anda')->assertSee('Validasi MoM')->assertDontSee('LA MoM')->assertSee('Seminar &amp; Sidang · perlu tindakan', false)
        ->assertDontSee('Kesehatan bimbingan')->assertDontSee('Tidak ada antrean');
});

it('Validasi LA Mingguan: menu Bimbingan Koordinator, lencana merah, validasi dari antrean (12 Des 2026)', function () {
    $svc = app(WeeklyReportService::class);
    $la = $svc->submit(laActor($this, $this->mhs1), 3, laPdf());
    $svc->approve(laActor($this, $this->p1), $la, laPdf('TTD.pdf'));

    $this->actingAs($this->koor)->get(route('m1.validasi-la.index'))->assertOk()
        ->assertSee('Validasi LA Mingguan')->assertSee('LA bertanda tangan Pembimbing 1 yang perlu divalidasi.')->assertSee('LA ke-3')->assertSee('Minggu ke-3 periode')
        ->assertDontSee('Alur: mahasiswa mengunggah LA')->assertSeeInOrder(['Menunggu validasi', 'Kelompok', 'LA', 'Pembimbing 1', 'Aksi', 'Pratinjau', 'Riwayat validasi', 'Belum ada riwayat validasi.'])
        ->assertSee('href="'.route('m1.validasi-la.index').'"', false);
    expect($this->getJson(route('m1.menu.badges'))->json())->toMatchArray(['m1.validasi-la.index' => 1]);
    $this->actingAs($this->p1)->get(route('m1.validasi-la.index'))->assertForbidden();
    $this->actingAs($this->mhs1)->get(route('m1.validasi-la.index'))->assertForbidden();

    $this->actingAs($this->koor);
    Livewire::test(LaValidationQueue::class)->assertSee('Pratinjau')
        ->call('buka', $la->id, 'q-validasi-la')->call('validasi')->assertHasErrors(['fbTipe', 'fbIsi'])
        ->set('fbTipe', 'evaluation')->set('fbIsi', 'LA lengkap.')->call('validasi')->assertHasNoErrors()
        ->assertSee('LA minggu ke-3 TAIF-3 divalidasi dan feedback terkirim.')->assertSee('Tervalidasi')->assertSee('Terkirim');
    expect($la->fresh()->status)->toBe('approved');
    expect($this->getJson(route('m1.menu.badges'))->json())->toMatchArray(['m1.validasi-la.index' => 0]);
});

it('tenggat LA dari Konfigurasi Prodi berlaku langsung untuk kelompok yang sudah terbentuk (12 Des 2026)', function () {
    $profiles = app(ProfileService::class);
    $params = $profiles->find($this->if, $this->period)->parameters;
    $params['la_deadline'] = ['day' => 'wed', 'time' => '12:00'];
    $profiles->save($this->if, $this->period, $params);

    $this->actingAs($this->mhs1)->get(route('m1.groups.weekly-reports', ['group' => $this->group]))
        ->assertOk()->assertSee('Tenggat setiap Rabu, 12.00 WIB');
    // Kamis minggu ke-3 sudah lewat tenggat Rabu 12.00 → Terlambat.
    expect(app(WeeklyReportService::class)->submit(laActor($this, $this->mhs1), 3, laPdf())->is_late)->toBeTrue();
});

it('DEF-M04-001: Koordinator prodi lain yang membuka halaman MoM/LA kelompok mendapat pesan khusus Koordinator', function () {
    $koorTe = Seed::user(AccountType::Coordinator, Seed::program('TE'));
    foreach (["/kelompok/{$this->group}/la", "/kelompok/{$this->group}/mom"] as $url) {
        $this->actingAs($koorTe)->get($url)->assertForbidden()
            ->assertSee('Hanya Koordinator TA prodi yang memvalidasi MoM/LA.')->assertDontSee('mengunggah');
    }
    // DEF-M03-001: mahasiswa di luar kelompok mendapat pesan AC ruang kelompok di halaman LA dan MoM.
    foreach (["/kelompok/{$this->group}/la", "/kelompok/{$this->group}/mom"] as $url) {
        $this->actingAs($this->mhsLain)->get($url)->assertForbidden()->assertSee('Anda tidak terdaftar di kelompok ini.')->assertDontSee('mengunggah');
    }
});
