<?php

declare(strict_types=1);

use App\Contracts\Modul1\Groups\GroupRole;
use App\Contracts\Modul1\Notifications\NotificationData;
use App\Contracts\Modul1\Notifications\NotificationService;
use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul2\Features\Assessment\Livewire\AttendanceOverviewPage;
use App\Modules\Modul2\Features\Assessment\Livewire\ExamRoomPage;
use App\Modules\Modul2\Features\Assessment\Livewire\OnlineSessionPage;
use App\Modules\Modul2\Features\Assessment\Models\OnlineSession;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Mockery\MockInterface;
use Tests\Features\Modul1\Support\Seed;
use Tests\Features\Modul2\Support\RuangUjian;
use Tests\TestCase;

// F08.10: halaman Daftar Hadir BAAF dan tautan sidang daring pada PostgreSQL asli (skema dari schema/).
uses(TestCase::class, DatabaseTransactions::class);

beforeEach(function (): void {
    Storage::fake(config('modul1.files.disk', 'local'));
    $this->withoutVite();
});

/**
 * Jadwal terbit hari ini (Seminar Proposal · TAIF-1) dengan tautan Zoom dari penjadwalan dan mahasiswa sebagai anggota aktif.
 *
 * @return array{r: array, baaf: User, spy: MockInterface}
 */
/** Baris jadwal uji pada data halaman Daftar Hadir (DB uji bisa memuat jadwal lain). */
function barisJadwal(Testable $halaman, int $scheduleId): array
{
    return collect($halaman->viewData('schedules'))->firstWhere('scheduleId', $scheduleId);
}

function sidangDaring(): array
{
    $r = RuangUjian::buat();
    $grup = DB::table('ta_groups')->where('id', $r['groupId'])->first();
    DB::table('group_members')->insert([
        'ta_group_id' => $r['groupId'], 'student_id' => $r['student']->id,
        'ta_registration_id' => Seed::registration($r['student']->id, (int) $grup->academic_period_id, [], 'eligible'),
        'is_active' => true, 'joined_at' => now(),
    ]);
    DB::table('assessment_schedules')->where('id', $r['scheduleId'])->update(['meeting_url' => 'https://zoom.us/j/8123456700']);

    $spy = Mockery::spy(NotificationService::class);
    app()->instance(NotificationService::class, $spy);

    return ['r' => $r, 'baaf' => User::query()->findOrFail(Seed::user(AccountType::Baaf)->id), 'spy' => $spy];
}

it('mengarahkan tamu ke login dan hanya membuka Daftar Hadir untuk BAAF', function (): void {
    $this->get('/daftar-hadir')->assertRedirect('/login');

    $s = sidangDaring();
    $grup = DB::table('ta_groups')->where('id', $s['r']['groupId'])->first();

    $this->actingAs(User::query()->findOrFail($s['r']['lecturers']['supervisor_1']))->get('/daftar-hadir')->assertForbidden();
    $this->actingAs(Seed::user(AccountType::Coordinator, $grup->study_program_id))->get('/daftar-hadir')->assertForbidden();
    $this->actingAs($s['r']['student'])->get('/daftar-hadir')->assertForbidden();

    $this->actingAs($s['baaf'])->get('/daftar-hadir')->assertOk()->assertSee('Daftar Hadir')
        ->assertSee('Daftar hadir diisi Ketua Sidang (Pembimbing 1) dari template, lalu diunggah ke sistem.');
});

it('menampilkan jadwal terbit beserta kiriman daftar hadir terakhir kepada BAAF', function (): void {
    $s = sidangDaring();
    $r = $s['r'];
    $this->actingAs($s['baaf']);

    $halaman = Livewire::test(AttendanceOverviewPage::class)
        ->assertSee('Seminar Proposal · TAIF-1')
        ->assertSee('09.00 WIB')
        ->assertSee('Daftar hadir belum diunggah Ketua Sidang.');
    expect(barisJadwal($halaman, $r['scheduleId'])['attendance'])->toBeNull();

    foreach ([1 => 'Daftar_Hadir_lama.pdf', 2 => 'Daftar_Hadir_Sempro_TAIF-1_terisi.pdf'] as $versi => $nama) {
        $berkas = (int) DB::table('files')->insertGetId([
            'original_name' => $nama, 'stored_name' => "hadir{$versi}.pdf", 'path' => "hadir-{$r['scheduleId']}-{$versi}.pdf", 'mime_type' => 'application/pdf',
            'size' => 10, 'checksum_sha256' => str_repeat((string) $versi, 64), 'uploaded_by' => $r['lecturers']['supervisor_1'], 'uploaded_at' => now(),
        ]);
        DB::table('attendance_sheets')->insert([
            'assessment_schedule_id' => $r['scheduleId'], 'version' => $versi, 'file_id' => $berkas,
            'uploaded_by' => $r['lecturers']['supervisor_1'], 'uploaded_at' => now(),
        ]);
    }

    $halaman = Livewire::test(AttendanceOverviewPage::class)
        ->assertSee('Daftar_Hadir_Sempro_TAIF-1_terisi.pdf')
        ->assertSee('Kiriman ke-2')
        ->assertSee('Pratinjau')
        ->assertDontSee('Daftar_Hadir_lama.pdf');
    expect(barisJadwal($halaman, $r['scheduleId'])['attendance'])->toMatchArray(['fileName' => 'Daftar_Hadir_Sempro_TAIF-1_terisi.pdf', 'version' => 2]);
});

it('tidak mencantumkan jadwal yang belum terbit', function (): void {
    $s = sidangDaring();
    DB::table('assessment_schedules')->where('id', $s['r']['scheduleId'])->update(['status' => 'venue_set', 'published_by' => null, 'published_at' => null]);
    $this->actingAs($s['baaf']);

    expect(collect(Livewire::test(AttendanceOverviewPage::class)->viewData('schedules'))->pluck('scheduleId'))->not->toContain($s['r']['scheduleId']);
    Livewire::test(OnlineSessionPage::class, ['scheduleId' => $s['r']['scheduleId']])->assertNotFound();
});

it('menampilkan tautan Zoom dari penjadwalan kepada mahasiswa, pembimbing, dan penguji (AC-F08.10-01)', function (): void {
    $s = sidangDaring();
    $r = $s['r'];

    $this->actingAs($s['baaf']);
    Livewire::test(AttendanceOverviewPage::class)->assertSee('Pelaksanaan daring')->assertSee('https://zoom.us/j/8123456700')->assertSee('Isi tautan rekaman');

    $this->actingAs($r['student'])->get("/sidang-daring/{$r['scheduleId']}")->assertOk()
        ->assertSee('Sidang Daring')->assertSee('Seminar Proposal · TAIF-1')->assertSee('https://zoom.us/j/8123456700')->assertSee('Belum tersedia');

    foreach (['supervisor_1', 'supervisor_2', 'examiner_1', 'examiner_2'] as $peran) {
        $this->actingAs(User::query()->findOrFail($r['lecturers'][$peran]));
        Livewire::test(ExamRoomPage::class, ['scheduleId' => $r['scheduleId']])->assertSee('Sidang daring')->assertSee('https://zoom.us/j/8123456700');
    }

    // Tautan diperbarui di penjadwalan (F07.2): langsung terbaca tanpa salinan lama.
    DB::table('assessment_schedules')->where('id', $r['scheduleId'])->update(['meeting_url' => 'https://zoom.us/j/8123456711']);
    $this->actingAs($r['student'])->get("/sidang-daring/{$r['scheduleId']}")->assertSee('https://zoom.us/j/8123456711')->assertDontSee('https://zoom.us/j/8123456700');
});

it('menyimpan tautan rekaman setelah sidang dan membukanya bagi pihak terkait (AC-F08.10-02)', function (): void {
    $s = sidangDaring();
    $r = $s['r'];
    $this->actingAs($s['baaf']);

    Livewire::test(AttendanceOverviewPage::class)
        ->call('ubahRekaman', $r['scheduleId'])
        ->assertSee('Simpan rekaman')
        ->set('tautanRekaman', 'https://zoom.us/rec/share/sempro-taif-1')
        ->call('simpanRekaman')
        ->assertHasNoErrors()
        ->assertSet('sasaran', null)
        ->assertSee('Tautan rekaman Seminar Proposal · TAIF-1 tersimpan.')
        ->assertSee('https://zoom.us/rec/share/sempro-taif-1')
        ->assertSee('Ubah rekaman');

    $sesi = OnlineSession::query()->where('assessment_schedule_id', $r['scheduleId'])->firstOrFail();
    expect($sesi->recording_url)->toBe('https://zoom.us/rec/share/sempro-taif-1')
        ->and($sesi->meeting_url)->toBe('https://zoom.us/j/8123456700')
        ->and($sesi->updated_by)->toBe($s['baaf']->id);

    $s['spy']->shouldHaveReceived('notifyGroup')->withArgs(fn (int $groupId, array $roles, NotificationData $data): bool => $groupId === $r['groupId']
        && in_array(GroupRole::Member, $roles, true) && in_array(GroupRole::Examiner2, $roles, true) && ! in_array(GroupRole::Baaf, $roles, true)
        && $data->type === 'online_session_recording' && $data->routeName === 'm2.online-sessions.show' && $data->routeParams === ['schedule' => $r['scheduleId']])->once();

    $this->actingAs($r['student'])->get("/sidang-daring/{$r['scheduleId']}")->assertOk()->assertSee('https://zoom.us/rec/share/sempro-taif-1');
    $this->actingAs(User::query()->findOrFail($r['lecturers']['examiner_1']));
    Livewire::test(ExamRoomPage::class, ['scheduleId' => $r['scheduleId']])->assertSee('https://zoom.us/rec/share/sempro-taif-1');
});

it('tidak mengirim notifikasi ganda dan dapat mengosongkan rekaman', function (): void {
    $s = sidangDaring();
    $r = $s['r'];
    $this->actingAs($s['baaf']);

    $halaman = Livewire::test(AttendanceOverviewPage::class);
    $halaman->call('ubahRekaman', $r['scheduleId'])->set('tautanRekaman', 'https://zoom.us/rec/share/a')->call('simpanRekaman');
    $halaman->call('ubahRekaman', $r['scheduleId'])->assertSet('tautanRekaman', 'https://zoom.us/rec/share/a')->call('simpanRekaman');
    $halaman->call('ubahRekaman', $r['scheduleId'])->set('tautanRekaman', '')->call('simpanRekaman')->assertSee('dikosongkan');

    $s['spy']->shouldHaveReceived('notifyGroup')->once();
    expect(OnlineSession::query()->where('assessment_schedule_id', $r['scheduleId'])->value('recording_url'))->toBeNull()
        ->and(OnlineSession::query()->where('assessment_schedule_id', $r['scheduleId'])->count())->toBe(1);
});

it('menolak tautan rekaman yang tidak valid tanpa menyimpan apa pun (AC-F08.10-03)', function (): void {
    $s = sidangDaring();
    $this->actingAs($s['baaf']);

    Livewire::test(AttendanceOverviewPage::class)
        ->call('ubahRekaman', $s['r']['scheduleId'])
        ->set('tautanRekaman', 'rekaman-sidang')
        ->call('simpanRekaman')
        ->assertHasErrors('tautanRekaman')
        ->assertSee('Tautan rekaman tidak valid. Gunakan alamat lengkap yang diawali https://.')
        ->assertSet('sasaran', $s['r']['scheduleId'])
        ->set('tautanRekaman', 'javascript:alert(1)')
        ->call('simpanRekaman')
        ->assertHasErrors('tautanRekaman');

    expect(OnlineSession::query()->where('assessment_schedule_id', $s['r']['scheduleId'])->exists())->toBeFalse();
    $s['spy']->shouldNotHaveReceived('notifyGroup');
});

it('menolak tautan rekaman sebelum tanggal pelaksanaan', function (): void {
    $s = sidangDaring();
    DB::table('assessment_schedules')->where('id', $s['r']['scheduleId'])->update(['exam_date' => now('Asia/Jakarta')->addDays(2)->toDateString()]);
    $this->actingAs($s['baaf']);

    Livewire::test(AttendanceOverviewPage::class)
        ->assertSee('Tersedia setelah sidang dilaksanakan')
        ->call('ubahRekaman', $s['r']['scheduleId'])
        ->set('tautanRekaman', 'https://zoom.us/rec/share/a')
        ->call('simpanRekaman')
        ->assertHasErrors('tautanRekaman')
        ->assertSee('Tautan rekaman baru dapat disimpan setelah sidang dilaksanakan.');

    expect(OnlineSession::query()->where('assessment_schedule_id', $s['r']['scheduleId'])->exists())->toBeFalse();
});

it('tidak menyediakan pelaksanaan daring untuk jadwal tanpa tautan Zoom', function (): void {
    $s = sidangDaring();
    $r = $s['r'];
    $ruang = (int) DB::table('rooms')->insertGetId(['name' => 'GD'.random_int(1000, 9999), 'location' => 'Gedung D', 'capacity' => 30]);
    DB::table('assessment_schedules')->where('id', $r['scheduleId'])->update(['room_id' => $ruang, 'meeting_url' => null]);
    $this->actingAs($s['baaf']);

    $halaman = Livewire::test(AttendanceOverviewPage::class)->assertSee('Seminar Proposal · TAIF-1');
    expect(barisJadwal($halaman, $r['scheduleId']))->toMatchArray(['isOnline' => false, 'meetingUrl' => null])
        ->and($halaman->html())->not->toContain("daring-{$r['scheduleId']}");

    $halaman->set('sasaran', $r['scheduleId'])
        ->set('tautanRekaman', 'https://zoom.us/rec/share/a')
        ->call('simpanRekaman')
        ->assertSet('galat', 'Jadwal ini tidak memiliki tautan Zoom, sehingga tidak ada rekaman sidang daring.');

    expect(OnlineSession::query()->where('assessment_schedule_id', $r['scheduleId'])->exists())->toBeFalse();

    $this->actingAs(User::query()->findOrFail($r['lecturers']['supervisor_1']));
    Livewire::test(ExamRoomPage::class, ['scheduleId' => $r['scheduleId']])->assertDontSee('Sidang daring');
    $this->get("/sidang-daring/{$r['scheduleId']}")->assertOk()->assertSee('Sidang ini tidak dilaksanakan daring');
});

it('membatasi halaman Sidang Daring pada pihak terkait sidang', function (): void {
    $s = sidangDaring();
    $r = $s['r'];
    $grup = DB::table('ta_groups')->where('id', $r['groupId'])->first();
    $url = "/sidang-daring/{$r['scheduleId']}";

    $this->get('/logout-tidak-ada');
    auth()->logout();
    $this->get($url)->assertRedirect('/login');

    $this->actingAs(Seed::user(AccountType::Lecturer, $grup->study_program_id))->get($url)->assertForbidden();
    $this->actingAs(Seed::user(AccountType::Student, $grup->study_program_id))->get($url)->assertForbidden();
    $this->actingAs(Seed::user(AccountType::Coordinator, Seed::program('ZZ'.random_int(100, 999))))->get($url)->assertForbidden();

    foreach ($r['lecturers'] as $dosen) {
        $this->actingAs(User::query()->findOrFail($dosen))->get($url)->assertOk();
    }
    $this->actingAs($r['student'])->get($url)->assertOk();
    $this->actingAs(Seed::user(AccountType::Coordinator, $grup->study_program_id))->get($url)->assertOk();
    $this->actingAs($s['baaf'])->get($url)->assertOk();
    $this->get('/sidang-daring/999999999')->assertNotFound();
});
