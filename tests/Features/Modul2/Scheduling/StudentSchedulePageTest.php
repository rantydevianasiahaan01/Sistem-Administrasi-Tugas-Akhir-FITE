<?php

declare(strict_types=1);

use App\Models\AccountType;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Features\Modul1\Support\Seed;
use Tests\Features\Modul2\Support\RevisiKelompok;
use Tests\TestCase;

// Jadwal Seminar/Sidang mahasiswa (M07, HTML v6 #/m2/mhs-jadwal) pada PostgreSQL asli; setiap tes di-rollback.
uses(TestCase::class, DatabaseTransactions::class);

beforeEach(function (): void {
    $this->withoutVite();
});

/**
 * Mahasiswa anggota kelompok TAIF-1 beserta pembimbing & penguji; $schedules = jadwal yang dibuat per tahap.
 *
 * @param  list<array{stage: string, order: int, date: string, url: string, status?: string, submission?: string}>  $schedules
 * @return array{student: User, groupId: int}
 */
function kelompokJadwalMahasiswa(array $schedules = []): array
{
    RevisiKelompok::sinkronkanUrutanId();

    $program = Seed::program('JD'.random_int(100, 999));
    $period = Seed::period($program);
    $coordinator = Seed::user(AccountType::Coordinator, $program);
    $student = Seed::user(AccountType::Student, $program);
    $groupId = Seed::group($program, $period, $coordinator->id, ['version' => 1]);

    $registration = Seed::registration($student->id, $period, [], 'eligible');
    DB::table('group_members')->insert([
        'ta_group_id' => $groupId, 'student_id' => $student->id, 'ta_registration_id' => $registration,
        'is_active' => true, 'joined_at' => now(),
    ]);

    foreach ([
        'supervisor_1' => 'Dr. Rosni Panjaitan, M.T.',
        'supervisor_2' => 'Dr. Tiur Gultom, M.Sc.',
        'examiner_1' => 'Samuel Pardede, S.T., M.Kom.',
        'examiner_2' => 'Jaya Santoso, S.Si., M.Si.',
    ] as $role => $name) {
        $lecturer = Seed::user(AccountType::Lecturer, $program);
        $lecturer->forceFill(['name' => $name])->save();
        DB::table('group_lecturers')->insert([
            'ta_group_id' => $groupId, 'lecturer_id' => $lecturer->id, 'role' => $role, 'assigned_by' => $coordinator->id,
            'assigned_at' => now(), 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }
    DB::table('ta_groups')->where('id', $groupId)->update(['is_published' => true, 'published_at' => now(), 'room_stage' => 'c']);

    $roomId = (int) DB::table('rooms')->insertGetId([
        'name' => 'GD421', 'location' => 'Gedung FITE', 'capacity' => 30, 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
    ]);

    foreach ($schedules as $s) {
        $stageId = Seed::stage($program, $period, $s['stage'], $s['order'], $s['order'] <= 2 ? 'ta_1' : 'ta_2');
        $submissionId = (int) DB::table('assessment_submissions')->insertGetId([
            'ta_group_id' => $groupId, 'stage_id' => $stageId, 'attempt_no' => 1, 'cycle' => 1,
            'status' => $s['submission'] ?? 'ready_to_schedule', 'submitted_by' => $student->id, 'submitted_at' => now()->subDays(10),
        ]);
        $published = ($s['status'] ?? 'published') === 'published';
        DB::table('assessment_schedules')->insert([
            'assessment_submission_id' => $submissionId,
            'exam_date' => $s['date'], 'start_time' => '13:00', 'end_time' => '15:00',
            'time_set_by' => $coordinator->id, 'time_set_at' => now()->subDays(5),
            'room_id' => $published ? $roomId : null, 'meeting_url' => $published ? $s['url'] : null,
            'venue_set_by' => $published ? $coordinator->id : null, 'venue_set_at' => $published ? now()->subDays(4) : null,
            'status' => $s['status'] ?? 'published',
            'published_by' => $published ? $coordinator->id : null, 'published_at' => $published ? now()->subDays(3) : null,
        ]);
    }

    return ['student' => $student, 'groupId' => $groupId];
}

describe('otorisasi route m2.schedules.index', function () {
    it('mengalihkan tamu ke halaman login', function () {
        $this->get(route('m2.schedules.index'))->assertRedirect('/login');
    });

    it('menampilkan halaman Jadwal Seminar/Sidang untuk mahasiswa anggota kelompok', function () {
        $k = kelompokJadwalMahasiswa();

        $this->actingAs($k['student'])->get(route('m2.schedules.index'))
            ->assertOk()
            ->assertSee('Jadwal Seminar/Sidang')
            ->assertSee('Hari dan jam ditetapkan Koordinator TA; ruang dan tautan Zoom dari BAAF. Undangan dikirim saat jadwal terbit.');
    });

    it('mengunci halaman bagi mahasiswa yang belum masuk kelompok', function () {
        $program = Seed::program('JK'.random_int(100, 999));
        $student = Seed::user(AccountType::Student, $program);

        $this->actingAs($student)->get(route('m2.schedules.index'))
            ->assertForbidden()
            ->assertDontSee('Undangan dikirim saat jadwal terbit');
    });

    it('tidak menampilkan halaman jadwal mahasiswa untuk Dosen, Koordinator TA, dan BAAF', function (AccountType $type) {
        $program = Seed::program('JP'.random_int(100, 999));
        $user = Seed::user($type, $type === AccountType::Baaf ? null : $program);

        $this->actingAs($user)->get(route('m2.schedules.index'))
            ->assertOk()
            ->assertDontSee('Hari dan jam ditetapkan Koordinator TA; ruang dan tautan Zoom dari BAAF.');
    })->with([AccountType::Lecturer, AccountType::Coordinator, AccountType::Baaf]);
});

describe('kartu jadwal dari basis data', function () {
    it('menampilkan jadwal terbit lengkap dengan ruang, Zoom, penguji, dan pembimbing', function () {
        $k = kelompokJadwalMahasiswa([
            ['stage' => 'Seminar Proposal', 'order' => 1, 'date' => now('Asia/Jakarta')->addDays(7)->toDateString(), 'url' => 'https://zoom.us/j/8123456700'],
        ]);
        $tanggal = now('Asia/Jakarta')->addDays(7)->locale('id');

        $this->actingAs($k['student'])->get(route('m2.schedules.index'))
            ->assertOk()
            ->assertSee('Seminar Proposal')
            ->assertSee(mb_strtoupper($tanggal->translatedFormat('l')))
            ->assertSee($tanggal->translatedFormat('F Y'))
            ->assertSee('Terjadwal · dipublikasikan')
            ->assertSee('13.00–15.00 WIB')
            ->assertSee('GD421')
            ->assertSee('href="https://zoom.us/j/8123456700"', false)
            ->assertSee('Penguji 1 (Ketua Penguji)')
            ->assertSee('Samuel Pardede, S.T., M.Kom.')
            ->assertSee('Penguji 2 (Anggota Penguji)')
            ->assertSee('Jaya Santoso, S.Si., M.Si.')
            ->assertSee('Dr. Rosni Panjaitan, M.T.')
            ->assertSee('Dr. Tiur Gultom, M.Sc.')
            ->assertDontSee('Belum ada jadwal yang terbit');
    });

    it('menandai jadwal yang sudah lewat sebagai Selesai dan tidak menampilkan jadwal yang belum terbit', function () {
        $k = kelompokJadwalMahasiswa([
            ['stage' => 'Seminar Proposal', 'order' => 1, 'date' => now('Asia/Jakarta')->subDays(30)->toDateString(), 'url' => 'https://zoom.us/j/8123456700'],
            ['stage' => 'Sidang TA-I', 'order' => 2, 'date' => now('Asia/Jakarta')->addDays(3)->toDateString(), 'url' => 'https://zoom.us/j/8123456701'],
            ['stage' => 'Seminar Hasil', 'order' => 3, 'date' => now('Asia/Jakarta')->addDays(40)->toDateString(), 'url' => 'https://zoom.us/j/8123456702', 'status' => 'drafted'],
        ]);

        $this->actingAs($k['student'])->get(route('m2.schedules.index'))
            ->assertOk()
            ->assertSeeInOrder(['Seminar Proposal', 'Selesai', 'Sidang TA-I', 'Terjadwal · dipublikasikan'])
            ->assertDontSee('Seminar Hasil')
            ->assertDontSee('https://zoom.us/j/8123456702');
    });

    it('menampilkan empty state bila belum ada jadwal yang terbit', function () {
        $k = kelompokJadwalMahasiswa([
            ['stage' => 'Seminar Proposal', 'order' => 1, 'date' => now('Asia/Jakarta')->addDays(7)->toDateString(), 'url' => 'https://zoom.us/j/8123456700', 'status' => 'drafted'],
        ]);

        $this->actingAs($k['student'])->get(route('m2.schedules.index'))
            ->assertOk()
            ->assertSee('Belum ada jadwal yang terbit')
            ->assertDontSee('Terjadwal · dipublikasikan');
    });
});

describe('simulasi ?simulasi= (local/testing)', function () {
    it('menampilkan 1 sampai 4 kartu jadwal terbit sesuai tahap', function (string $simulasi, array $terlihat, array $tidakTerlihat, int $selesai) {
        $k = kelompokJadwalMahasiswa();

        $res = $this->actingAs($k['student'])->get(route('m2.schedules.index', ['simulasi' => $simulasi]))
            ->assertOk()
            ->assertSeeInOrder($terlihat)
            ->assertSee('Terjadwal · dipublikasikan')
            ->assertSee('SELASA')
            ->assertSee('GD421')
            ->assertSee('13.00–15.00 WIB')
            ->assertSee('Samuel Pardede, S.T., M.Kom.')
            ->assertSee('Jaya Santoso, S.Si., M.Si.')
            ->assertSee('Dr. Rosni Panjaitan, M.T.')
            ->assertSee('Dr. Tiur Gultom, M.Sc.');

        foreach ($tidakTerlihat as $teks) {
            $res->assertDontSee($teks);
        }

        expect(preg_match_all('/>\s*Selesai\s*</', (string) $res->getContent()))->toBe($selesai)
            ->and(substr_count($res->getContent(), 'Terjadwal · dipublikasikan'))->toBe(1);
    })->with([
        'sempro' => ['sempro', ['Seminar Proposal', '12', 'Januari 2027', 'https://zoom.us/j/8123456700'], ['Sidang TA-I', 'Seminar Hasil', 'Sidang TA-II'], 0],
        'ta1' => ['ta1', ['Seminar Proposal', 'Sidang TA-I', '16', 'Februari 2027', 'https://zoom.us/j/8123456701'], ['Seminar Hasil', 'Sidang TA-II'], 1],
        'semhas' => ['semhas', ['Seminar Proposal', 'Sidang TA-I', 'Seminar Hasil', '27', 'April 2027', 'https://zoom.us/j/8123456702'], ['Sidang TA-II'], 2],
        'ta2' => ['ta2', ['Seminar Proposal', 'Sidang TA-I', 'Seminar Hasil', 'Sidang TA-II', '15', 'Juni 2027', 'https://zoom.us/j/8123456703'], [], 3],
    ]);

    it('menampilkan empty state pada ?simulasi=kosong', function () {
        $k = kelompokJadwalMahasiswa();

        $this->actingAs($k['student'])->get(route('m2.schedules.index', ['simulasi' => 'kosong']))
            ->assertOk()
            ->assertSee('Belum ada jadwal yang terbit')
            ->assertDontSee('Terjadwal · dipublikasikan');
    });
});
