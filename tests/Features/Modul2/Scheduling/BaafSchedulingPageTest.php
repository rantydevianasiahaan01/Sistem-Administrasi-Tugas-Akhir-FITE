<?php

declare(strict_types=1);

use App\Contracts\Modul1\Common\NotAuthorizedException;
use App\Contracts\Modul1\Common\RuleViolationException;
use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul1\Features\Notifications\Models\Notification;
use App\Modules\Modul2\Features\Scheduling\Livewire\BaafSchedulingPage;
use App\Modules\Modul2\Features\Scheduling\Livewire\CoordinatorSchedulingPage;
use App\Modules\Modul2\Features\Scheduling\Services\BaafScheduleService;
use App\Modules\Modul2\Features\Scheduling\Services\LecturerScheduleService;
use App\Modules\Modul2\Features\Scheduling\Services\StudentScheduleService;
use App\Shared\Navigation\MenuBadgeSource;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Features\Modul1\Support\Seed;
use Tests\Features\Modul2\Support\RevisiKelompok;
use Tests\TestCase;

// Ruang & Tautan Zoom BAAF (M07 F07.2, Figma B05, B16–B18) pada PostgreSQL asli; setiap tes di-rollback.
uses(TestCase::class, DatabaseTransactions::class);

beforeEach(function (): void {
    $this->withoutVite();
});

const RZ_STAGES = [
    'sempro' => ['Seminar Proposal', 1, 'ta_1'],
    'ta1' => ['Sidang TA-I', 2, 'ta_1'],
    'semhas' => ['Seminar Hasil', 3, 'ta_2'],
    'ta2' => ['Sidang TA-II', 4, 'ta_2'],
];

/** id ruang master (dibuat sekali per nama dalam satu tes). */
function ruangUji(string $name, bool $active = true): int
{
    $id = DB::table('rooms')->where('name', $name)->value('id');
    if ($id !== null) {
        DB::table('rooms')->where('id', $id)->update(['is_active' => $active]);

        return (int) $id;
    }

    return (int) DB::table('rooms')->insertGetId([
        'name' => $name, 'location' => 'Gedung '.substr($name, 2, 1).' Lantai '.substr($name, 3, 1), 'capacity' => 30,
        'is_active' => $active, 'created_at' => now(), 'updated_at' => now(),
    ]);
}

/**
 * Prodi dengan Koordinator TA, dosen, BAAF, dan kelompok yang sudah dijadwalkan Koordinator.
 *
 * @param  array<string, array{stage: string, date?: string, start?: string, end?: string, status?: string, room?: string, url?: string}>  $groups
 * @return array{coordinator: User, baaf: User, students: array<string, User>, lecturers: array<string, User>, submissions: array<string, int>, schedules: array<string, int>, program: int}
 */
function ruangZoomBaaf(array $groups, ?User $baaf = null): array
{
    RevisiKelompok::sinkronkanUrutanId();

    $program = Seed::program('RZ'.random_int(1000, 9999));
    $period = Seed::period($program);
    $coordinator = Seed::user(AccountType::Coordinator, $program);
    $baaf ??= Seed::user(AccountType::Baaf);

    $lecturers = [];
    foreach ([
        'supervisor_1' => 'Dr. Rosni Panjaitan, M.T.',
        'supervisor_2' => 'Dr. Tiur Gultom, M.Sc.',
        'examiner_1' => 'Samuel Pardede, S.T., M.Kom.',
        'examiner_2' => 'Jaya Santoso, S.Si., M.Si.',
    ] as $role => $name) {
        $lecturers[$role] = Seed::user(AccountType::Lecturer, $program);
        $lecturers[$role]->forceFill(['name' => $name])->save();
    }

    $stages = [];
    foreach (RZ_STAGES as $key => [$name, $order, $phase]) {
        $stages[$key] = Seed::stage($program, $period, $name, $order, $phase);
    }

    $titles = [
        'TAIF-1' => 'Sistem Rekomendasi Topik Tugas Akhir Berbasis Kemiripan Semantik pada Repositori FITE',
        'TAIF-7' => 'Klasifikasi Berita Hoaks Berbahasa Batak Toba',
        'TAIF-8' => 'Prediksi Hasil Panen Padi Berbasis Data Cuaca',
        'TAIF-11' => 'Optimasi Rute Angkutan Kota Balige',
    ];

    $students = [];
    $submissions = [];
    $schedules = [];
    foreach ($groups as $code => $g) {
        $groupId = Seed::group($program, $period, $coordinator->id, ['version' => 1], $code);
        DB::table('ta_groups')->where('id', $groupId)->update([
            'current_title' => $titles[$code] ?? "Judul {$code}", 'is_published' => true, 'published_at' => now(), 'room_stage' => 'c',
        ]);

        $student = Seed::user(AccountType::Student, $program);
        $student->forceFill(['name' => "Nadia Siregar {$code}", 'class' => '13IF1'])->save();
        $students[$code] = $student;
        DB::table('group_members')->insert([
            'ta_group_id' => $groupId, 'student_id' => $student->id,
            'ta_registration_id' => Seed::registration($student->id, $period, [], 'eligible'), 'is_active' => true, 'joined_at' => now(),
        ]);

        foreach ($lecturers as $role => $lecturer) {
            DB::table('group_lecturers')->insert([
                'ta_group_id' => $groupId, 'lecturer_id' => $lecturer->id, 'role' => $role, 'assigned_by' => $coordinator->id,
                'assigned_at' => now(), 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        DB::table('title_proposals')->insert([
            'ta_group_id' => $groupId, 'title' => $titles[$code] ?? "Judul {$code}", 'description' => 'Deskripsi', 'field' => 'Information Retrieval',
            'status' => 'approved', 'submitted_by' => $student->id, 'submitted_at' => now()->subMonths(3), 'created_at' => now(), 'updated_at' => now(),
        ]);

        $status = $g['status'] ?? 'drafted';
        $published = $status === 'published';
        $submissionId = (int) DB::table('assessment_submissions')->insertGetId([
            'ta_group_id' => $groupId, 'stage_id' => $stages[$g['stage']], 'attempt_no' => 1, 'cycle' => 1,
            'status' => $published ? 'scheduled' : 'ready_to_schedule', 'submitted_by' => $student->id, 'submitted_at' => now()->subDays(10),
        ]);
        $submissions[$code] = $submissionId;

        $schedules[$code] = (int) DB::table('assessment_schedules')->insertGetId([
            'assessment_submission_id' => $submissionId,
            'exam_date' => $g['date'] ?? '2027-01-12', 'start_time' => $g['start'] ?? '13:00', 'end_time' => $g['end'] ?? '15:00',
            'time_set_by' => $coordinator->id, 'time_set_at' => '2027-01-08 04:18:00+00',
            'room_id' => $published ? ruangUji($g['room'] ?? 'GD421') : null,
            'meeting_url' => $published ? ($g['url'] ?? 'https://zoom.us/j/8123456700') : null,
            'venue_set_by' => $published ? $baaf->id : null, 'venue_set_at' => $published ? now()->subDays(4) : null,
            'status' => $status,
            'published_by' => $published ? $baaf->id : null, 'published_at' => $published ? now()->subDays(3) : null,
        ]);
    }

    return [
        'coordinator' => $coordinator, 'baaf' => $baaf, 'students' => $students, 'lecturers' => $lecturers,
        'submissions' => $submissions, 'schedules' => $schedules, 'program' => $program,
    ];
}

describe('otorisasi & cakupan seluruh prodi', function () {
    it('mengalihkan tamu ke halaman login', function () {
        $this->get(route('m2.schedules.index'))->assertRedirect('/login');
    });

    it('menampilkan halaman Ruang & Tautan Zoom asli untuk BAAF', function () {
        $b = ruangZoomBaaf([]);

        $this->actingAs($b['baaf'])->get(route('m2.schedules.index'))
            ->assertOk()
            ->assertSeeLivewire(BaafSchedulingPage::class)
            ->assertSee('Ruang & Tautan Zoom')
            ->assertSee('BAAF wajib menetapkan ruang dan tautan Zoom untuk jadwal dari Koordinator, lalu mempublikasikan undangan.')
            ->assertSeeInOrder(['Seminar Proposal', 'Sidang TA-I', 'Seminar Hasil', 'Sidang TA-II'])
            ->assertSee('Perlu ruang & tautan Zoom · Seminar Proposal')
            ->assertSee('Kelompok yang hari dan jamnya sudah ditetapkan Koordinator TA.')
            ->assertSee('Sudah dipublikasikan')
            ->assertSee('Klik untuk meninjau kembali.')
            ->assertDontSee('Prototipe tampilan');
    });

    it('tidak menampilkan halaman BAAF untuk mahasiswa, dosen, dan Koordinator TA', function (AccountType $type) {
        $program = Seed::program('RX'.random_int(1000, 9999));
        $user = Seed::user($type, $program);

        $response = $this->actingAs($user)->get(route('m2.schedules.index'));

        expect($response->getContent())->not->toContain('BAAF wajib menetapkan ruang dan tautan Zoom');
    })->with([AccountType::Student, AccountType::Lecturer, AccountType::Coordinator]);

    it('menolak komponen Livewire dan layanan untuk selain BAAF', function () {
        $b = ruangZoomBaaf(['TAIF-1' => ['stage' => 'sempro']]);

        Livewire::actingAs($b['coordinator'])->test(BaafSchedulingPage::class)->assertForbidden();
        Livewire::actingAs($b['lecturers']['supervisor_1'])->test(BaafSchedulingPage::class)->assertForbidden();

        expect(fn () => app(BaafScheduleService::class)->publish($b['coordinator'], $b['submissions']['TAIF-1'], ruangUji('GD421'), 'https://zoom.us/j/1'))
            ->toThrow(NotAuthorizedException::class);
        expect(DB::table('assessment_schedules')->where('id', $b['schedules']['TAIF-1'])->value('status'))->toBe('drafted');
    });

    it('menampilkan jadwal dari seluruh prodi FITE', function () {
        $baaf = Seed::user(AccountType::Baaf);
        ruangZoomBaaf(['TAIF-1' => ['stage' => 'sempro']], $baaf);
        $other = ruangZoomBaaf(['TAIF-8' => ['stage' => 'sempro']], $baaf);

        $this->actingAs($baaf)->get(route('m2.schedules.index'))
            ->assertOk()
            ->assertSee('Sistem Rekomendasi Topik Tugas Akhir')
            ->assertSee('Prediksi Hasil Panen Padi Berbasis Data Cuaca');

        // Detail kelompok prodi lain juga dapat dibuka lewat URL.
        $this->actingAs($baaf)->get(route('m2.schedules.index', ['pengajuan' => $other['submissions']['TAIF-8']]))
            ->assertOk()
            ->assertSee('Prediksi Hasil Panen Padi Berbasis Data Cuaca')
            ->assertSee('Simpan & publikasikan jadwal');
    });
});

describe('daftar Perlu ruang & tautan Zoom & Sudah dipublikasikan', function () {
    it('menampilkan antrean dan jadwal terbit dengan format yang benar', function () {
        $b = ruangZoomBaaf([
            'TAIF-1' => ['stage' => 'sempro'],
            'TAIF-7' => ['stage' => 'sempro', 'date' => '2027-01-12', 'start' => '08:00', 'end' => '10:00', 'status' => 'published', 'room' => 'GD421'],
            'TAIF-8' => ['stage' => 'sempro', 'date' => '2027-01-11', 'start' => '10:00', 'end' => '12:00', 'status' => 'published', 'room' => 'GD422'],
        ]);

        $this->actingAs($b['baaf'])->get(route('m2.schedules.index'))
            ->assertOk()
            ->assertSeeInOrder(['Perlu ruang & tautan Zoom · Seminar Proposal', 'Kelompok', 'Judul & anggota', 'Kegiatan', 'Dijadwalkan Koordinator'])
            ->assertSeeInOrder(['TAIF-1', 'Sistem Rekomendasi Topik Tugas Akhir', 'Nadia Siregar TAIF-1', 'Seminar Proposal', '8 Januari 2027 · 11.18 WIB', 'Pratinjau'])
            ->assertSeeInOrder(['Sudah dipublikasikan', 'Kelompok', 'Judul', 'Jadwal', 'Status'])
            ->assertSeeInOrder([
                'TAIF-7', 'Selasa, 12 Januari 2027 · 08.00–10.00 WIB · GD421', 'Terjadwal', 'Tinjau',
                'TAIF-8', 'Senin, 11 Januari 2027 · 10.00–12.00 WIB · GD422', 'Terjadwal', 'Tinjau',
            ])
            ->assertDontSee('Tidak ada antrean saat ini.');
    });

    it('menampilkan badge antrean per tahap pada tab dan sidebar Ruang & Tautan Zoom', function () {
        $b = ruangZoomBaaf([
            'TAIF-1' => ['stage' => 'sempro'],
            'TAIF-7' => ['stage' => 'ta1'],
            'TAIF-8' => ['stage' => 'ta1'],
            'TAIF-11' => ['stage' => 'ta2'],
        ]);

        Livewire::actingAs($b['baaf'])
            ->test(BaafSchedulingPage::class)
            ->assertViewHas('counts', ['sempro' => 1, 'ta1' => 2, 'semhas' => 0, 'ta2' => 1])
            ->assertSee('1 perlu ruang dan tautan Zoom')
            ->assertSee('2 perlu ruang dan tautan Zoom')
            ->assertDontSee('Klasifikasi Berita Hoaks Berbahasa Batak Toba')
            ->call('pilihTab', 'ta1')
            ->assertSee('Perlu ruang & tautan Zoom · Sidang TA-I')
            ->assertSee('Klasifikasi Berita Hoaks Berbahasa Batak Toba')
            ->assertSee('Prediksi Hasil Panen Padi Berbasis Data Cuaca')
            ->call('pilihTab', 'semhas')
            ->assertSee('Tidak ada antrean saat ini.');

        expect(app(BaafScheduleService::class)->pendingCount($b['baaf']))->toBe(4)
            ->and(app(MenuBadgeSource::class)->counts($b['baaf'], 'baaf')['ruang_zoom'] ?? null)->toBe(4);

        $html = $this->actingAs($b['baaf'])->get(route('m1.dashboard'))->assertOk()->getContent();
        expect($html)->toContain('Ruang &amp; Tautan Zoom');
    });

    it('menampilkan empty state saat antrean kosong', function () {
        $b = ruangZoomBaaf([
            'TAIF-7' => ['stage' => 'sempro', 'status' => 'published'],
        ]);

        $this->actingAs($b['baaf'])->get(route('m2.schedules.index'))
            ->assertOk()
            ->assertSee('Tidak ada antrean saat ini.')
            ->assertSee('TAIF-7');
    });

    it('membaca tab dari URL ?tahap=', function () {
        $b = ruangZoomBaaf(['TAIF-11' => ['stage' => 'ta2']]);

        $this->actingAs($b['baaf'])->get(route('m2.schedules.index', ['tahap' => 'ta2']))
            ->assertOk()
            ->assertSee('Perlu ruang & tautan Zoom · Sidang TA-II')
            ->assertSee('Optimasi Rute Angkutan Kota Balige');
    });
});

describe('Simpan & publikasikan jadwal', function () {
    it('menampilkan detail kelompok, jadwal Koordinator, dan formulir penetapan awal', function () {
        $b = ruangZoomBaaf(['TAIF-1' => ['stage' => 'sempro']]);
        ruangUji('GD421');

        Livewire::actingAs($b['baaf'])
            ->test(BaafSchedulingPage::class)
            ->call('bukaDetail', $b['submissions']['TAIF-1'])
            ->assertSee('Kembali ke daftar')
            ->assertSee('Sistem Rekomendasi Topik Tugas Akhir Berbasis Kemiripan Semantik pada Repositori FITE')
            ->assertSee('Bidang Information Retrieval')
            ->assertSee('Anggota kelompok')
            ->assertSee('13IF1')
            ->assertSeeInOrder(['Pembimbing 1', 'Dr. Rosni Panjaitan, M.T.', 'Pembimbing 2', 'Dr. Tiur Gultom, M.Sc.'])
            ->assertSeeInOrder(['Kegiatan', 'Seminar Proposal', 'Penguji 1 (Ketua Penguji)', 'Samuel Pardede, S.T., M.Kom.'])
            ->assertSeeInOrder(['Penguji 2', 'Jaya Santoso, S.Si., M.Si.', 'Status', 'Menunggu Ruang & Zoom BAAF'])
            ->assertSee('Jadwal dari Koordinator TA')
            ->assertSee('Tanggal dan jam ditetapkan Koordinator; BAAF melengkapi ruang dan tautan Zoom.')
            ->assertSeeInOrder(['Tanggal', 'Selasa, 12 Januari 2027', 'Jam'])
            ->assertSee('13.00–15.00 WIB')
            ->assertSee('Keduanya wajib diisi: ruang untuk pelaksanaan di kampus dan tautan Zoom untuk peserta yang mengikuti secara daring.')
            ->assertSee('Wajib dipilih dari master Ruangan (Modul 1).')
            ->assertSee('Wajib diawali https:// · untuk peserta yang mengikuti secara daring.')
            ->assertSee('GD421 · Gedung 4 Lantai 2')
            ->assertSee('Simpan & publikasikan jadwal')
            ->assertSee('Undangan dikirim ke mahasiswa, pembimbing, dan penguji saat jadwal dipublikasikan.')
            ->assertDontSee('Perbarui ruang & tautan');
    });

    it('hanya menawarkan ruang aktif dari master Ruangan', function () {
        $b = ruangZoomBaaf(['TAIF-1' => ['stage' => 'sempro']]);
        $inactive = ruangUji('GD799', active: false);

        Livewire::actingAs($b['baaf'])
            ->test(BaafSchedulingPage::class)
            ->call('bukaDetail', $b['submissions']['TAIF-1'])
            ->assertDontSee('GD799')
            ->set('ruangId', (string) $inactive)
            ->set('tautanZoom', 'https://zoom.us/j/8123456700')
            ->call('publikasikan')
            ->assertHasErrors(['ruangId'])
            ->assertSee('Ruang tidak ditemukan atau sudah tidak aktif di master Ruangan.');

        expect(DB::table('assessment_schedules')->where('id', $b['schedules']['TAIF-1'])->value('status'))->toBe('drafted');
    });

    it('memvalidasi ruang wajib dan tautan Zoom wajib diawali https://', function () {
        $b = ruangZoomBaaf(['TAIF-1' => ['stage' => 'sempro']]);
        $room = ruangUji('GD421');

        Livewire::actingAs($b['baaf'])
            ->test(BaafSchedulingPage::class)
            ->call('bukaDetail', $b['submissions']['TAIF-1'])
            ->call('publikasikan')
            ->assertHasErrors(['ruangId', 'tautanZoom'])
            ->assertSee('Ruang wajib dipilih dari master Ruangan.')
            ->assertSee('Tautan Zoom wajib diisi.')
            ->set('ruangId', (string) $room)
            ->set('tautanZoom', 'http://zoom.us/j/8123456700')
            ->call('publikasikan')
            ->assertHasErrors(['tautanZoom'])
            ->assertHasNoErrors(['ruangId'])
            ->assertSee('Tautan Zoom wajib diawali https://.')
            ->set('tautanZoom', 'zoom.us/j/8123456700')
            ->call('publikasikan')
            ->assertHasErrors(['tautanZoom']);

        expect(DB::table('assessment_schedules')->where('id', $b['schedules']['TAIF-1'])->value('status'))->toBe('drafted');
        expect(fn () => app(BaafScheduleService::class)->publish($b['baaf'], $b['submissions']['TAIF-1'], $room, 'ftp://zoom.us/j/1'))
            ->toThrow(ValidationException::class);
    });

    it('meminta konfirmasi dengan ringkasan jadwal, ruang, dan Zoom sebelum publikasi', function () {
        $b = ruangZoomBaaf(['TAIF-1' => ['stage' => 'sempro']]);
        $room = ruangUji('GD421');

        $halaman = Livewire::actingAs($b['baaf'])
            ->test(BaafSchedulingPage::class)
            ->call('bukaDetail', $b['submissions']['TAIF-1'])
            ->call('bukaModalPublikasi')
            ->assertHasErrors(['ruangId', 'tautanZoom'])
            ->assertSet('modalPublikasi', false)
            ->set('ruangId', (string) $room)
            ->set('tautanZoom', 'https://zoom.us/j/8123456700')
            ->call('bukaModalPublikasi')
            ->assertHasNoErrors()
            ->assertSet('modalPublikasi', true)
            ->assertSee('Publikasikan jadwal?')
            ->assertSee('Selasa, 12 Januari 2027')
            ->assertSee('GD421')
            ->assertSee('https://zoom.us/j/8123456700')
            ->call('tutupModalPublikasi')
            ->assertSet('modalPublikasi', false);

        expect(DB::table('assessment_schedules')->where('id', $b['schedules']['TAIF-1'])->value('status'))->toBe('drafted');

        $halaman->call('bukaModalPublikasi')
            ->call('publikasikan')
            ->assertSet('modalPublikasi', false)
            ->assertSee('Jadwal TAIF-1 dipublikasikan.');

        expect(DB::table('assessment_schedules')->where('id', $b['schedules']['TAIF-1'])->value('status'))->toBe('published');
    });

    it('mempublikasikan jadwal, mengirim undangan, dan terlihat di halaman Mahasiswa, Dosen, dan Koordinator', function () {
        $b = ruangZoomBaaf(['TAIF-1' => ['stage' => 'sempro']]);
        $room = ruangUji('GD421');
        $submissionId = $b['submissions']['TAIF-1'];

        Livewire::actingAs($b['baaf'])
            ->test(BaafSchedulingPage::class)
            ->call('bukaDetail', $submissionId)
            ->set('ruangId', (string) $room)
            ->set('tautanZoom', 'https://zoom.us/j/8123456700')
            ->call('publikasikan')
            ->assertHasNoErrors()
            ->assertSet('detailId', null)
            ->assertSee('Jadwal TAIF-1 dipublikasikan. Undangan dikirim ke mahasiswa, pembimbing, dan penguji.')
            ->assertSee('Tidak ada antrean saat ini.')
            ->assertSee('Selasa, 12 Januari 2027 · 13.00–15.00 WIB · GD421')
            ->assertSee('Terjadwal');

        $schedule = DB::table('assessment_schedules')->where('id', $b['schedules']['TAIF-1'])->first();
        expect($schedule->status)->toBe('published')
            ->and((int) $schedule->room_id)->toBe($room)
            ->and($schedule->meeting_url)->toBe('https://zoom.us/j/8123456700')
            ->and((int) $schedule->venue_set_by)->toBe($b['baaf']->id)
            ->and($schedule->venue_set_at)->not->toBeNull()
            ->and((int) $schedule->published_by)->toBe($b['baaf']->id)
            ->and($schedule->published_at)->not->toBeNull()
            ->and(collect(json_decode((string) $schedule->decision_history, true))->last()['action'])->toBe('published');
        expect(DB::table('assessment_submissions')->where('id', $submissionId)->value('status'))->toBe('scheduled');

        // Undangan untuk mahasiswa, pembimbing, dan penguji.
        foreach ([$b['students']['TAIF-1'], $b['lecturers']['supervisor_1'], $b['lecturers']['supervisor_2'], $b['lecturers']['examiner_1'], $b['lecturers']['examiner_2']] as $recipient) {
            expect(Notification::query()->ownedBy($recipient->id)->where('type', 'm2.schedule.published')->exists())->toBeTrue();
        }

        // Mahasiswa: status penjadwalan dan kartu jadwal terbit.
        $groupId = (int) DB::table('assessment_submissions')->where('id', $submissionId)->value('ta_group_id');
        $stageId = (int) DB::table('assessment_submissions')->where('id', $submissionId)->value('stage_id');
        expect(app(StudentScheduleService::class)->progressFor($groupId, $stageId)->isPublished())->toBeTrue();
        expect(app(StudentScheduleService::class)->publishedForGroup($groupId, null, null, [], StudentScheduleService::at('2027-01-01')))->toHaveCount(1);

        // Dosen: jadwal terbit kelompok yang dibimbing/diuji.
        expect(app(LecturerScheduleService::class)->publishedForLecturer($b['lecturers']['examiner_1']->id, StudentScheduleService::at('2027-01-01')))->toHaveCount(1);

        // Koordinator TA: daftar Sudah dijadwalkan menampilkan ruang dari BAAF.
        Livewire::actingAs($b['coordinator'])
            ->test(CoordinatorSchedulingPage::class)
            ->assertSee('Selasa, 12 Jan 2027 · 13.00–15.00 WIB · GD421');

        // Sidebar: antrean BAAF habis.
        expect(app(BaafScheduleService::class)->pendingCount($b['baaf']))->toBe(0);
    });

    it('menolak publikasi ulang lewat layanan bila jadwal sudah dipublikasikan', function () {
        $b = ruangZoomBaaf(['TAIF-7' => ['stage' => 'sempro', 'status' => 'published']]);

        expect(fn () => app(BaafScheduleService::class)->publish($b['baaf'], $b['submissions']['TAIF-7'], ruangUji('GD421'), 'https://zoom.us/j/1'))
            ->toThrow(RuleViolationException::class);
    });
});

describe('Perbarui ruang & tautan', function () {
    it('membuka mode perbarui dari tombol Tinjau', function () {
        $b = ruangZoomBaaf(['TAIF-1' => ['stage' => 'sempro', 'status' => 'published', 'room' => 'GD421']]);

        Livewire::actingAs($b['baaf'])
            ->test(BaafSchedulingPage::class)
            ->call('bukaDetail', $b['submissions']['TAIF-1'])
            ->assertSet('ruangId', (string) ruangUji('GD421'))
            ->assertSet('tautanZoom', 'https://zoom.us/j/8123456700')
            ->assertSee('Terjadwal')
            ->assertSee('Perbarui ruang & tautan')
            ->assertSee('Peserta menerima notifikasi perubahan.')
            ->assertDontSee('Simpan & publikasikan jadwal');
    });

    it('mewajibkan alasan pada modal Perbarui ruang & tautan? lalu menyimpan perubahan dan notifikasi', function () {
        $b = ruangZoomBaaf(['TAIF-1' => ['stage' => 'sempro', 'status' => 'published', 'room' => 'GD421']]);
        $old = ruangUji('GD421');
        $new = ruangUji('GD511');
        $scheduleId = $b['schedules']['TAIF-1'];
        $alasan = 'Ruang GD421 dipakai untuk ujian susulan prodi pada jam yang sama, sehingga Seminar Proposal dipindahkan ke GD511 dengan tautan Zoom baru.';

        $component = Livewire::actingAs($b['baaf'])
            ->test(BaafSchedulingPage::class)
            ->call('bukaDetail', $b['submissions']['TAIF-1'])
            ->set('ruangId', (string) $new)
            ->set('tautanZoom', 'https://zoom.us/j/8123456711')
            ->call('bukaModalPerbarui')
            ->assertSet('modalPerbarui', true)
            ->assertSee('Perbarui ruang & tautan?')
            ->assertSee('GD421 → <strong class="font-semibold text-fite-text-secondary">GD511</strong>', false)
            ->assertSee('https://zoom.us/j/8123456711')
            ->assertSee('Alasan perubahan')
            ->assertSee('Batal')
            ->assertSee('Simpan')
            ->set('alasan', '   ')
            ->call('simpanPerubahan')
            ->assertHasErrors(['alasan'])
            ->assertSee('Alasan perubahan wajib diisi.')
            ->assertSet('modalPerbarui', true);

        expect(DB::table('schedule_changes')->where('assessment_schedule_id', $scheduleId)->exists())->toBeFalse();

        $component->set('alasan', $alasan)
            ->call('simpanPerubahan')
            ->assertHasNoErrors()
            ->assertSet('modalPerbarui', false)
            ->assertSet('detailId', null)
            ->assertSee('Ruang & tautan Zoom TAIF-1 diperbarui. Mahasiswa, dosen, dan Koordinator TA menerima notifikasi.')
            ->assertSee('Selasa, 12 Januari 2027 · 13.00–15.00 WIB · GD511');

        $schedule = DB::table('assessment_schedules')->where('id', $scheduleId)->first();
        expect((int) $schedule->room_id)->toBe($new)
            ->and($schedule->meeting_url)->toBe('https://zoom.us/j/8123456711')
            ->and($schedule->status)->toBe('published');

        $change = DB::table('schedule_changes')->where('assessment_schedule_id', $scheduleId)->first();
        expect($change)->not->toBeNull()
            ->and($change->reason)->toBe($alasan)
            ->and((int) $change->changed_by)->toBe($b['baaf']->id)
            ->and(json_decode((string) $change->previous_value, true))->toEqual(['room_id' => $old, 'room' => 'GD421', 'meeting_url' => 'https://zoom.us/j/8123456700'])
            ->and(json_decode((string) $change->new_value, true))->toEqual(['room_id' => $new, 'room' => 'GD511', 'meeting_url' => 'https://zoom.us/j/8123456711']);

        foreach ([$b['students']['TAIF-1'], $b['lecturers']['supervisor_1'], $b['lecturers']['examiner_2'], $b['coordinator']] as $recipient) {
            expect(Notification::query()->ownedBy($recipient->id)->where('type', 'm2.schedule.venue_changed')->exists())->toBeTrue();
        }
    });

    it('menolak perubahan bila ruang dan tautan sama, dan Batal menutup modal tanpa menyimpan', function () {
        $b = ruangZoomBaaf(['TAIF-1' => ['stage' => 'sempro', 'status' => 'published', 'room' => 'GD421']]);
        $scheduleId = $b['schedules']['TAIF-1'];

        Livewire::actingAs($b['baaf'])
            ->test(BaafSchedulingPage::class)
            ->call('bukaDetail', $b['submissions']['TAIF-1'])
            ->call('bukaModalPerbarui')
            ->assertHasErrors(['ruangId'])
            ->assertSet('modalPerbarui', false)
            ->assertSee('Ruang dan tautan Zoom sama dengan yang sudah dipublikasikan.')
            ->set('tautanZoom', 'https://zoom.us/j/8123456799')
            ->call('bukaModalPerbarui')
            ->assertSet('modalPerbarui', true)
            ->call('tutupModalPerbarui')
            ->assertSet('modalPerbarui', false)
            ->assertDontSee('Perbarui ruang & tautan?');

        expect(DB::table('assessment_schedules')->where('id', $scheduleId)->value('meeting_url'))->toBe('https://zoom.us/j/8123456700')
            ->and(DB::table('schedule_changes')->where('assessment_schedule_id', $scheduleId)->exists())->toBeFalse();

        expect(fn () => app(BaafScheduleService::class)->updateVenue($b['baaf'], $b['submissions']['TAIF-1'], ruangUji('GD511'), 'https://zoom.us/j/1', ' '))
            ->toThrow(ValidationException::class);
    });

    it('menolak perbarui lewat layanan bila jadwal belum dipublikasikan', function () {
        $b = ruangZoomBaaf(['TAIF-1' => ['stage' => 'sempro']]);

        expect(fn () => app(BaafScheduleService::class)->updateVenue($b['baaf'], $b['submissions']['TAIF-1'], ruangUji('GD511'), 'https://zoom.us/j/1', 'Alasan'))
            ->toThrow(RuleViolationException::class);
    });
});

describe('simulasi browser (?simulasi=)', function () {
    it('antrean: TAIF-1 di Perlu ruang & tautan Zoom + 3 kelompok Terjadwal', function () {
        $b = ruangZoomBaaf([]);

        $this->actingAs($b['baaf'])->get(route('m2.schedules.index', ['simulasi' => 'antrean']))
            ->assertOk()
            ->assertSeeInOrder(['TAIF-1', 'Sistem Rekomendasi Topik Tugas Akhir', 'Nadia Siregar, Yosua Hutapea, Grace Simanjuntak', 'Seminar Proposal', '8 Januari 2027 · 11.18 WIB', 'Pratinjau'])
            ->assertSeeInOrder([
                'TAIF-7', 'Selasa, 12 Januari 2027 · 08.00–10.00 WIB · GD421',
                'TAIF-8', 'Senin, 11 Januari 2027 · 10.00–12.00 WIB · GD422',
                'TAIF-11', 'Senin, 11 Januari 2027 · 08.00–10.00 WIB · GD421',
            ])
            ->assertDontSee('Tidak ada antrean saat ini.');
    });

    it('dipublikasikan: antrean kosong dan TAIF-1 Terjadwal di urutan teratas', function () {
        $b = ruangZoomBaaf([]);

        $this->actingAs($b['baaf'])->get(route('m2.schedules.index', ['simulasi' => 'dipublikasikan']))
            ->assertOk()
            ->assertSee('Tidak ada antrean saat ini.')
            ->assertSeeInOrder(['TAIF-1', 'Selasa, 12 Januari 2027 · 13.00–15.00 WIB · GD421', 'Terjadwal', 'TAIF-7', 'TAIF-8', 'TAIF-11']);
    });

    it('detail per tahap menampilkan formulir contoh sesuai Figma', function (string $tahap, string $kegiatan, string $tanggal, string $tautan) {
        $b = ruangZoomBaaf([]);

        $this->actingAs($b['baaf'])->get(route('m2.schedules.index', ['simulasi' => 'detail', 'tahap' => $tahap]))
            ->assertOk()
            ->assertSee('Menunggu Ruang & Zoom BAAF')
            ->assertSee($kegiatan)
            ->assertSee($tanggal)
            ->assertSee('13.00–15.00 WIB')
            ->assertSee($tautan)
            ->assertSee('GD421 · Gedung 4 Lantai 2')
            ->assertSee('Simpan & publikasikan jadwal');
    })->with([
        ['sempro', 'Seminar Proposal', 'Selasa, 12 Januari 2027', 'https://zoom.us/j/8123456700'],
        ['ta1', 'Sidang TA-I', 'Selasa, 16 Februari 2027', 'https://zoom.us/j/812345671'],
        ['semhas', 'Seminar Hasil', 'Selasa, 27 April 2027', 'https://zoom.us/j/812345672'],
        ['ta2', 'Sidang TA-II', 'Selasa, 15 Juni 2027', 'https://zoom.us/j/812345673'],
    ]);

    it('tinjau: TAIF-1 Terjadwal dalam mode Perbarui ruang & tautan', function () {
        $b = ruangZoomBaaf([]);

        $this->actingAs($b['baaf'])->get(route('m2.schedules.index', ['simulasi' => 'tinjau']))
            ->assertOk()
            ->assertSee('Terjadwal')
            ->assertSee('https://zoom.us/j/8123456700')
            ->assertSee('Perbarui ruang & tautan')
            ->assertSee('Peserta menerima notifikasi perubahan.')
            ->assertDontSee('Perbarui ruang & tautan?');
    });

    it('perbarui: modal Perbarui ruang & tautan? terbuka dengan isian contoh', function () {
        $b = ruangZoomBaaf([]);

        $this->actingAs($b['baaf'])->get(route('m2.schedules.index', ['simulasi' => 'perbarui']))
            ->assertOk()
            ->assertSee('Perbarui ruang & tautan?')
            ->assertSee('GD421 → <strong class="font-semibold text-fite-text-secondary">GD511</strong>', false)
            ->assertSee('https://zoom.us/j/8123456711')
            ->assertSee('Ruang GD421 dipakai untuk ujian susulan prodi pada jam yang sama');
    });

    it('alur simulasi Pratinjau → Simpan & publikasikan berpindah ke keadaan dipublikasikan tanpa menulis basis data', function () {
        $b = ruangZoomBaaf([]);
        $before = DB::table('assessment_schedules')->where('status', 'published')->count();

        Livewire::actingAs($b['baaf'])
            ->withQueryParams(['simulasi' => 'antrean'])
            ->test(BaafSchedulingPage::class)
            ->call('bukaDetail', -1)
            ->assertSee('Bidang Information Retrieval')
            ->assertSet('tautanZoom', 'https://zoom.us/j/8123456700')
            ->call('publikasikan')
            ->assertSet('simulasi', 'dipublikasikan')
            ->assertSee('Tidak ada antrean saat ini.')
            ->assertSee('Selasa, 12 Januari 2027 · 13.00–15.00 WIB · GD421');

        expect(DB::table('assessment_schedules')->where('status', 'published')->count())->toBe($before);
    });
});
