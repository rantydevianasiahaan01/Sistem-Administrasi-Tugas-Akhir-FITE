<?php

declare(strict_types=1);

use App\Contracts\Modul1\Common\NotAuthorizedException;
use App\Contracts\Modul1\Common\RuleViolationException;
use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul1\Features\Notifications\Models\Notification;
use App\Modules\Modul2\Features\Scheduling\Livewire\CoordinatorSchedulingPage;
use App\Modules\Modul2\Features\Scheduling\Services\CoordinatorScheduleService;
use App\Modules\Modul2\Features\Scheduling\Services\StudentScheduleService;
use App\Shared\Navigation\MenuBadgeSource;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Features\Modul1\Support\Seed;
use Tests\Features\Modul2\Support\RevisiKelompok;
use Tests\TestCase;

// Penjadwalan Seminar/Sidang Koordinator TA (M07, Figma K13, K29–K31) pada PostgreSQL asli; setiap tes di-rollback.
uses(TestCase::class, DatabaseTransactions::class);

beforeEach(function (): void {
    $this->withoutVite();
});

const PJ_STAGES = [
    'sempro' => ['Seminar Proposal', 1, 'ta_1'],
    'ta1' => ['Sidang TA-I', 2, 'ta_1'],
    'semhas' => ['Seminar Hasil', 3, 'ta_2'],
    'ta2' => ['Sidang TA-II', 4, 'ta_2'],
];

/**
 * Prodi dengan Koordinator TA, dosen, BAAF, dan kelompok yang pengajuannya sudah disetujui.
 *
 * @param  array<string, array{stage: string, schedule?: array{date: string, start: string, end: string, status: string}}>  $groups  kode → pengajuan
 * @return array{coordinator: User, baaf: User, students: array<string, User>, lecturers: array<string, User>, submissions: array<string, int>, schedules: array<string, int>, program: int}
 */
function penjadwalanKoordinator(array $groups, ?string $programCode = null): array
{
    RevisiKelompok::sinkronkanUrutanId();

    $program = Seed::program($programCode ?? 'PJ'.random_int(1000, 9999));
    $period = Seed::period($program);
    $coordinator = Seed::user(AccountType::Coordinator, $program);
    $baaf = Seed::user(AccountType::Baaf);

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
    foreach (PJ_STAGES as $key => [$name, $order, $phase]) {
        $stages[$key] = Seed::stage($program, $period, $name, $order, $phase);
    }

    $roomId = (int) DB::table('rooms')->insertGetId([
        'name' => 'RUANG-UJI-'.bin2hex(random_bytes(4)), 'location' => 'Gedung FITE', 'capacity' => 30, 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
    ]);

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

        $submissionId = (int) DB::table('assessment_submissions')->insertGetId([
            'ta_group_id' => $groupId, 'stage_id' => $stages[$g['stage']], 'attempt_no' => 1, 'cycle' => 1,
            'status' => $g['status'] ?? 'ready_to_schedule', 'submitted_by' => $student->id, 'submitted_at' => now()->subDays(10),
        ]);
        DB::table('submission_approvals')->insert([
            'assessment_submission_id' => $submissionId, 'cycle' => 1, 'step' => 'coordinator', 'step_order' => 2,
            'decision' => 'approved', 'decided_by' => $coordinator->id, 'decided_at' => '2027-01-06 03:40:00+00',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $submissions[$code] = $submissionId;

        if (isset($g['schedule'])) {
            $s = $g['schedule'];
            $published = $s['status'] === 'published';
            // Nama ruangan unik (rooms_name_unique): pakai ruangan yang sudah bernama sama bila ada, selain itu ganti nama ruangan uji.
            $roomName = $s['room'] ?? 'GD421';
            $existingRoom = DB::table('rooms')->where('name', $roomName)->where('id', '!=', $roomId)->value('id');
            if ($existingRoom !== null) {
                $roomId = (int) $existingRoom;
            } else {
                DB::table('rooms')->where('id', $roomId)->update(['name' => $roomName]);
            }
            $schedules[$code] = (int) DB::table('assessment_schedules')->insertGetId([
                'assessment_submission_id' => $submissionId,
                'exam_date' => $s['date'], 'start_time' => $s['start'], 'end_time' => $s['end'],
                'time_set_by' => $coordinator->id, 'time_set_at' => now()->subDays(5),
                'room_id' => $published ? $roomId : null,
                'venue_set_by' => $published ? $baaf->id : null, 'venue_set_at' => $published ? now()->subDays(4) : null,
                'status' => $s['status'],
                'published_by' => $published ? $baaf->id : null, 'published_at' => $published ? now()->subDays(3) : null,
            ]);
        }
    }

    return [
        'coordinator' => $coordinator, 'baaf' => $baaf, 'students' => $students, 'lecturers' => $lecturers,
        'submissions' => $submissions, 'schedules' => $schedules, 'program' => $program,
    ];
}

describe('otorisasi & isolasi prodi', function () {
    it('mengalihkan tamu ke halaman login', function () {
        $this->get(route('m2.schedules.index'))->assertRedirect('/login');
    });

    it('menampilkan halaman Penjadwalan asli untuk Koordinator TA', function () {
        $k = penjadwalanKoordinator([]);

        $this->actingAs($k['coordinator'])->get(route('m2.schedules.index'))
            ->assertOk()
            ->assertSeeLivewire(CoordinatorSchedulingPage::class)
            ->assertSee('Penjadwalan Seminar/Sidang')
            ->assertSee('Koordinator TA menetapkan tanggal dan jam setiap kegiatan asesmen.')
            ->assertSeeInOrder(['Seminar Proposal', 'Sidang TA-I', 'Seminar Hasil', 'Sidang TA-II'])
            ->assertSee('Perlu dijadwalkan · Seminar Proposal')
            ->assertSee('Kelompok yang pengajuannya sudah disetujui. Klik Pratinjau untuk menetapkan tanggal dan jam.')
            ->assertSee('Sudah dijadwalkan')
            ->assertSee('Klik untuk meninjau kembali.');
    });

    it('tidak menampilkan halaman Penjadwalan Koordinator untuk mahasiswa, dosen, dan BAAF', function (AccountType $type) {
        $program = Seed::program('PX'.random_int(1000, 9999));
        $user = Seed::user($type, $type === AccountType::Baaf ? null : $program);

        $response = $this->actingAs($user)->get(route('m2.schedules.index'));

        expect($response->getContent())->not->toContain('Koordinator TA menetapkan tanggal dan jam setiap kegiatan asesmen.');
    })->with([AccountType::Student, AccountType::Lecturer, AccountType::Baaf]);

    it('menolak komponen Livewire untuk selain Koordinator TA', function () {
        $program = Seed::program('PY'.random_int(1000, 9999));

        Livewire::actingAs(Seed::user(AccountType::Lecturer, $program))
            ->test(CoordinatorSchedulingPage::class)
            ->assertForbidden();
    });

    it('hanya menampilkan kelompok dari prodi yang dikoordinasi', function () {
        $mine = penjadwalanKoordinator(['TAIF-1' => ['stage' => 'sempro']]);
        $other = penjadwalanKoordinator(['TAIF-8' => ['stage' => 'sempro'], 'TAIF-7' => [
            'stage' => 'sempro', 'schedule' => ['date' => '2027-01-12', 'start' => '08:00', 'end' => '10:00', 'status' => 'published'],
        ]]);

        $this->actingAs($mine['coordinator'])->get(route('m2.schedules.index'))
            ->assertOk()
            ->assertSee('TAIF-1')
            ->assertDontSee('Prediksi Hasil Panen Padi Berbasis Data Cuaca')
            ->assertDontSee('Klasifikasi Berita Hoaks Berbahasa Batak Toba');

        // Membuka detail kelompok prodi lain lewat URL ditolak.
        $this->actingAs($mine['coordinator'])
            ->get(route('m2.schedules.index', ['pengajuan' => $other['submissions']['TAIF-8']]))
            ->assertForbidden();

        // Menetapkan jadwal kelompok prodi lain ditolak di layanan.
        expect(fn () => app(CoordinatorScheduleService::class)->assign($mine['coordinator'], $other['submissions']['TAIF-8'], '2027-01-11', '10:00', '12:00'))
            ->toThrow(NotAuthorizedException::class);
        expect(DB::table('assessment_schedules')->where('assessment_submission_id', $other['submissions']['TAIF-8'])->exists())->toBeFalse();
    });
});

describe('daftar Perlu dijadwalkan & Sudah dijadwalkan', function () {
    it('menampilkan antrean dan jadwal dengan format serta status yang benar', function () {
        $k = penjadwalanKoordinator([
            'TAIF-1' => ['stage' => 'sempro'],
            'TAIF-7' => ['stage' => 'sempro', 'schedule' => ['date' => '2027-01-12', 'start' => '08:00', 'end' => '10:00', 'status' => 'published', 'room' => 'GD421']],
            'TAIF-8' => ['stage' => 'sempro', 'schedule' => ['date' => '2027-01-12', 'start' => '13:00', 'end' => '15:00', 'status' => 'drafted']],
        ]);

        $this->actingAs($k['coordinator'])->get(route('m2.schedules.index'))
            ->assertOk()
            ->assertSeeInOrder(['Perlu dijadwalkan · Seminar Proposal', 'Kelompok', 'Judul & anggota', 'Kegiatan', 'Disetujui'])
            ->assertSeeInOrder(['TAIF-1', 'Sistem Rekomendasi Topik Tugas Akhir', 'Nadia Siregar TAIF-1', 'Seminar Proposal', '6 Januari 2027 · 10.40 WIB', 'Pratinjau'])
            ->assertSeeInOrder(['Sudah dijadwalkan', 'Kelompok', 'Judul', 'Jadwal', 'Status'])
            ->assertSee('Selasa, 12 Januari 2027 · 13.00–15.00 WIB · menunggu BAAF')
            ->assertSee('Menunggu Ruang & Zoom BAAF')
            ->assertSee('Selasa, 12 Jan 2027 · 08.00–10.00 WIB · GD421')
            ->assertSee('Terjadwal')
            ->assertSee('Tinjau')
            ->assertDontSee('Tidak ada antrean saat ini.');
    });

    it('menampilkan badge antrean per tahap pada tab dan sidebar Penjadwalan', function () {
        $k = penjadwalanKoordinator([
            'TAIF-1' => ['stage' => 'sempro'],
            'TAIF-7' => ['stage' => 'ta1'],
            'TAIF-8' => ['stage' => 'ta1'],
            'TAIF-11' => ['stage' => 'ta2'],
        ]);

        Livewire::actingAs($k['coordinator'])
            ->test(CoordinatorSchedulingPage::class)
            ->assertViewHas('counts', ['sempro' => 1, 'ta1' => 2, 'semhas' => 0, 'ta2' => 1])
            ->assertSee('1 perlu dijadwalkan')
            ->assertSee('2 perlu dijadwalkan')
            ->assertSee('TAIF-1')
            ->assertDontSee('Klasifikasi Berita Hoaks Berbahasa Batak Toba')
            ->call('pilihTab', 'ta1')
            ->assertSee('Perlu dijadwalkan · Sidang TA-I')
            ->assertSee('Klasifikasi Berita Hoaks Berbahasa Batak Toba')
            ->assertSee('Prediksi Hasil Panen Padi Berbasis Data Cuaca')
            ->call('pilihTab', 'semhas')
            ->assertSee('Tidak ada antrean saat ini.');

        expect(app(CoordinatorScheduleService::class)->pendingCount($k['coordinator']))->toBe(4);

        expect(app(MenuBadgeSource::class)->counts($k['coordinator'], 'koordinator')['penjadwalan'] ?? null)->toBe(4);
    });

    it('menampilkan empty state saat antrean kosong', function () {
        $k = penjadwalanKoordinator([
            'TAIF-7' => ['stage' => 'sempro', 'schedule' => ['date' => '2027-01-12', 'start' => '08:00', 'end' => '10:00', 'status' => 'published']],
        ]);

        $this->actingAs($k['coordinator'])->get(route('m2.schedules.index'))
            ->assertOk()
            ->assertSee('Tidak ada antrean saat ini.')
            ->assertSee('TAIF-7');
    });

    it('membaca tab dari URL ?tahap=', function () {
        $k = penjadwalanKoordinator(['TAIF-11' => ['stage' => 'ta2']]);

        $this->actingAs($k['coordinator'])->get(route('m2.schedules.index', ['tahap' => 'ta2']))
            ->assertOk()
            ->assertSee('Perlu dijadwalkan · Sidang TA-II')
            ->assertSee('Optimasi Rute Angkutan Kota Balige');
    });
});

describe('penetapan tanggal & jam awal', function () {
    it('menampilkan detail kelompok dan formulir penetapan awal', function () {
        $k = penjadwalanKoordinator(['TAIF-1' => ['stage' => 'sempro']]);

        Livewire::actingAs($k['coordinator'])
            ->test(CoordinatorSchedulingPage::class)
            ->call('bukaDetail', $k['submissions']['TAIF-1'])
            ->assertSee('Kembali ke daftar')
            ->assertSee('Sistem Rekomendasi Topik Tugas Akhir Berbasis Kemiripan Semantik pada Repositori FITE')
            ->assertSee('Bidang Information Retrieval')
            ->assertSee('Anggota kelompok')
            ->assertSee('13IF1')
            ->assertSeeInOrder(['Pembimbing 1', 'Dr. Rosni Panjaitan, M.T.', 'Pembimbing 2', 'Dr. Tiur Gultom, M.Sc.'])
            ->assertSeeInOrder(['Penguji 1 (Ketua Penguji)', 'Samuel Pardede, S.T., M.Kom.', 'Penguji 2', 'Jaya Santoso, S.Si., M.Si.'])
            ->assertSee('Menunggu Jadwal Koordinator')
            ->assertSee('Tetapkan tanggal dan jam')
            ->assertSee('Pilih tanggal pelaksanaan dari kalender, lalu atur jam mulai dan jam selesai. Ruang dan tautan Zoom ditetapkan BAAF.')
            ->assertSee('Klik untuk membuka kalender; tanggal dapat dipilih di bulan mana pun.')
            ->assertSee('Tetapkan jadwal & teruskan ke BAAF')
            ->assertSee('BAAF menerima notifikasi untuk menetapkan ruang dan tautan Zoom.')
            ->assertDontSee('Simpan perubahan jadwal');
    });

    it('memperbarui pratinjau Jadwal yang dipilih secara real-time', function () {
        $k = penjadwalanKoordinator(['TAIF-1' => ['stage' => 'ta2']]);

        Livewire::actingAs($k['coordinator'])
            ->test(CoordinatorSchedulingPage::class)
            ->call('bukaDetail', $k['submissions']['TAIF-1'])
            ->set('tanggal', '2027-06-14')
            ->call('aturJam', 'jamMulai', 'jam', '09')
            ->call('aturJam', 'jamSelesai', 'jam', '12')
            ->assertSet('jamMulai', '09:00')
            ->assertSet('jamSelesai', '12:00')
            ->assertSee('Senin, 14 Juni 2027')
            ->assertSee('09.00–12.00 WIB · durasi 3 jam')
            ->assertSee('Format 24 jam (00.00–23.59) · durasi 3 jam. Jam selesai harus setelah jam mulai.')
            ->call('aturJam', 'jamMulai', 'menit', '30')
            ->assertSee('09.30–12.00 WIB · durasi 2 jam 30 menit');
    });

    it('menetapkan jadwal, meneruskan ke BAAF, dan memindahkan kelompok ke Sudah dijadwalkan', function () {
        $k = penjadwalanKoordinator(['TAIF-1' => ['stage' => 'sempro']]);
        $submissionId = $k['submissions']['TAIF-1'];

        Livewire::actingAs($k['coordinator'])
            ->test(CoordinatorSchedulingPage::class)
            ->call('bukaDetail', $submissionId)
            ->set('tanggal', '2027-01-11')
            ->set('jamMulai', '10:00')
            ->set('jamSelesai', '12:00')
            ->call('tetapkanJadwal')
            ->assertHasNoErrors()
            ->assertSet('detailId', null)
            ->assertSee('Jadwal TAIF-1 ditetapkan dan diteruskan ke BAAF untuk ruang dan tautan Zoom.')
            ->assertSee('Tidak ada antrean saat ini.')
            ->assertSee('Senin, 11 Januari 2027 · 10.00–12.00 WIB · menunggu BAAF')
            ->assertSee('Menunggu Ruang & Zoom BAAF');

        $schedule = DB::table('assessment_schedules')->where('assessment_submission_id', $submissionId)->first();
        expect($schedule)->not->toBeNull()
            ->and($schedule->exam_date)->toBe('2027-01-11')
            ->and(substr((string) $schedule->start_time, 0, 5))->toBe('10:00')
            ->and(substr((string) $schedule->end_time, 0, 5))->toBe('12:00')
            ->and((int) $schedule->time_set_by)->toBe($k['coordinator']->id)
            ->and($schedule->time_set_at)->not->toBeNull()
            ->and($schedule->status)->toBe('drafted')
            ->and(json_decode((string) $schedule->decision_history, true)[0]['action'])->toBe('time_set');

        // BAAF menerima notifikasi untuk menetapkan ruang & Zoom.
        expect(Notification::query()->ownedBy($k['baaf']->id)->where('type', 'm2.schedule.time_set')->exists())->toBeTrue();

        // Halaman Mahasiswa membaca status yang sama.
        $stageId = (int) DB::table('assessment_submissions')->where('id', $submissionId)->value('stage_id');
        $groupId = (int) DB::table('assessment_submissions')->where('id', $submissionId)->value('ta_group_id');
        expect(app(StudentScheduleService::class)->progressFor($groupId, $stageId)->badgeLabel())
            ->toBe('Menunggu Ruang & Zoom BAAF');

        // Sidebar: antrean habis.
        expect(app(CoordinatorScheduleService::class)->pendingCount($k['coordinator']))->toBe(0);
    });

    it('meminta konfirmasi dengan ringkasan jadwal sebelum diteruskan ke BAAF', function () {
        $k = penjadwalanKoordinator(['TAIF-1' => ['stage' => 'sempro']]);
        $submissionId = $k['submissions']['TAIF-1'];

        $halaman = Livewire::actingAs($k['coordinator'])
            ->test(CoordinatorSchedulingPage::class)
            ->call('bukaDetail', $submissionId)
            ->set('tanggal', '')
            ->call('bukaModalTetapkan')
            ->assertHasErrors(['tanggal'])
            ->assertSet('modalTetapkan', false)
            ->set('tanggal', '2027-01-11')
            ->set('jamMulai', '10:00')
            ->set('jamSelesai', '12:00')
            ->call('bukaModalTetapkan')
            ->assertHasNoErrors()
            ->assertSet('modalTetapkan', true)
            ->assertSee('Tetapkan jadwal?')
            ->assertSee('Senin, 11 Januari 2027')
            ->assertSee('10.00–12.00 WIB')
            ->call('tutupModalTetapkan')
            ->assertSet('modalTetapkan', false);

        expect(DB::table('assessment_schedules')->where('assessment_submission_id', $submissionId)->exists())->toBeFalse();

        $halaman->call('bukaModalTetapkan')
            ->call('tetapkanJadwal')
            ->assertSet('modalTetapkan', false)
            ->assertSee('Jadwal TAIF-1 ditetapkan dan diteruskan ke BAAF untuk ruang dan tautan Zoom.');

        expect(DB::table('assessment_schedules')->where('assessment_submission_id', $submissionId)->exists())->toBeTrue();
    });

    it('memvalidasi tanggal wajib dan jam selesai setelah jam mulai', function () {
        $k = penjadwalanKoordinator(['TAIF-1' => ['stage' => 'sempro']]);

        Livewire::actingAs($k['coordinator'])
            ->test(CoordinatorSchedulingPage::class)
            ->call('bukaDetail', $k['submissions']['TAIF-1'])
            ->set('tanggal', '')
            ->call('tetapkanJadwal')
            ->assertHasErrors(['tanggal'])
            ->assertSee('Tanggal pelaksanaan wajib diisi.')
            ->set('tanggal', '2027-01-11')
            ->set('jamMulai', '12:00')
            ->set('jamSelesai', '10:00')
            ->call('tetapkanJadwal')
            ->assertHasErrors(['jamSelesai'])
            ->assertSee('Jam selesai harus setelah jam mulai.')
            ->set('jamSelesai', '12:00')
            ->call('tetapkanJadwal')
            ->assertHasErrors(['jamSelesai']);

        expect(DB::table('assessment_schedules')->where('assessment_submission_id', $k['submissions']['TAIF-1'])->exists())->toBeFalse();
    });

    it('menolak penetapan ulang lewat layanan bila kelompok sudah dijadwalkan', function () {
        $k = penjadwalanKoordinator([
            'TAIF-7' => ['stage' => 'sempro', 'schedule' => ['date' => '2027-01-12', 'start' => '08:00', 'end' => '10:00', 'status' => 'drafted']],
        ]);

        expect(fn () => app(CoordinatorScheduleService::class)->assign($k['coordinator'], $k['submissions']['TAIF-7'], '2027-01-13', '08:00', '10:00'))
            ->toThrow(RuleViolationException::class);
    });
});

describe('ubah jadwal / jadwal ulang', function () {
    it('membuka mode ubah jadwal dari tombol Tinjau', function () {
        $k = penjadwalanKoordinator([
            'TAIF-1' => ['stage' => 'sempro', 'schedule' => ['date' => '2027-01-12', 'start' => '13:00', 'end' => '15:00', 'status' => 'published']],
        ]);

        Livewire::actingAs($k['coordinator'])
            ->test(CoordinatorSchedulingPage::class)
            ->call('bukaDetail', $k['submissions']['TAIF-1'])
            ->assertSet('tanggal', '2027-01-12')
            ->assertSet('jamMulai', '13:00')
            ->assertSet('jamSelesai', '15:00')
            ->assertSee('Terjadwal')
            ->assertSee('Simpan perubahan jadwal')
            ->assertSee('Perubahan jadwal wajib beralasan; mahasiswa, dosen, dan BAAF menerima notifikasi.')
            ->assertDontSee('Tetapkan jadwal & teruskan ke BAAF');
    });

    it('mewajibkan alasan pada modal Ubah jadwal? lalu menyimpan perubahan dan notifikasi', function () {
        $k = penjadwalanKoordinator([
            'TAIF-1' => ['stage' => 'sempro', 'schedule' => ['date' => '2027-01-12', 'start' => '13:00', 'end' => '15:00', 'status' => 'published']],
        ]);
        $scheduleId = $k['schedules']['TAIF-1'];
        $alasan = 'Penguji 1 berhalangan pada jam semula; jadwal dimajukan menjadi 09.00–11.00 WIB.';

        $component = Livewire::actingAs($k['coordinator'])
            ->test(CoordinatorSchedulingPage::class)
            ->call('bukaDetail', $k['submissions']['TAIF-1'])
            ->set('jamMulai', '09:00')
            ->set('jamSelesai', '11:00')
            ->call('bukaModalUbah')
            ->assertSet('modalUbah', true)
            ->assertSee('Ubah jadwal?')
            ->assertSee('Kelompok TA')
            ->assertSee('Selasa, 12 Januari 2027')
            ->assertSee('09.00–11.00 WIB')
            ->assertSee('Mahasiswa, dosen, dan BAAF menerima notifikasi perubahan.')
            ->assertSee('Alasan perubahan jadwal')
            ->assertSee('Batal')
            ->assertSee('Simpan perubahan')
            ->set('alasan', '   ')
            ->call('simpanPerubahan')
            ->assertHasErrors(['alasan'])
            ->assertSee('Alasan perubahan jadwal wajib diisi.')
            ->assertSet('modalUbah', true);

        expect(DB::table('schedule_changes')->where('assessment_schedule_id', $scheduleId)->exists())->toBeFalse();

        $component->set('alasan', $alasan)
            ->call('simpanPerubahan')
            ->assertHasNoErrors()
            ->assertSet('modalUbah', false)
            ->assertSet('detailId', null)
            ->assertSee('Perubahan jadwal TAIF-1 disimpan. Mahasiswa, dosen, dan BAAF menerima notifikasi.')
            ->assertSee('Selasa, 12 Jan 2027 · 09.00–11.00 WIB · GD421');

        $schedule = DB::table('assessment_schedules')->where('id', $scheduleId)->first();
        expect(substr((string) $schedule->start_time, 0, 5))->toBe('09:00')
            ->and(substr((string) $schedule->end_time, 0, 5))->toBe('11:00')
            ->and($schedule->status)->toBe('published');

        $change = DB::table('schedule_changes')->where('assessment_schedule_id', $scheduleId)->first();
        expect($change)->not->toBeNull()
            ->and($change->reason)->toBe($alasan)
            ->and((int) $change->changed_by)->toBe($k['coordinator']->id)
            ->and(json_decode((string) $change->previous_value, true))->toEqual(['exam_date' => '2027-01-12', 'start_time' => '13:00', 'end_time' => '15:00'])
            ->and(json_decode((string) $change->new_value, true))->toEqual(['exam_date' => '2027-01-12', 'start_time' => '09:00', 'end_time' => '11:00']);

        foreach ([$k['students']['TAIF-1'], $k['lecturers']['supervisor_1'], $k['lecturers']['examiner_1'], $k['baaf']] as $recipient) {
            expect(Notification::query()->ownedBy($recipient->id)->where('type', 'm2.schedule.changed')->exists())->toBeTrue();
        }
    });

    it('Batal menutup modal tanpa menyimpan perubahan', function () {
        $k = penjadwalanKoordinator([
            'TAIF-1' => ['stage' => 'sempro', 'schedule' => ['date' => '2027-01-12', 'start' => '13:00', 'end' => '15:00', 'status' => 'drafted']],
        ]);

        Livewire::actingAs($k['coordinator'])
            ->test(CoordinatorSchedulingPage::class)
            ->call('bukaDetail', $k['submissions']['TAIF-1'])
            ->set('tanggal', '2027-01-13')
            ->call('bukaModalUbah')
            ->assertSet('modalUbah', true)
            ->call('tutupModalUbah')
            ->assertSet('modalUbah', false)
            ->assertDontSee('Ubah jadwal?');

        expect(DB::table('assessment_schedules')->where('id', $k['schedules']['TAIF-1'])->value('exam_date'))->toBe('2027-01-12');
    });

    it('perubahan jadwal yang belum dipublikasikan hanya diberitahukan ke BAAF (DEF-BB-005)', function () {
        $k = penjadwalanKoordinator([
            'TAIF-1' => ['stage' => 'sempro', 'schedule' => ['date' => '2027-01-12', 'start' => '13:00', 'end' => '15:00', 'status' => 'drafted']],
        ]);

        Livewire::actingAs($k['coordinator'])
            ->test(CoordinatorSchedulingPage::class)
            ->call('bukaDetail', $k['submissions']['TAIF-1'])
            ->assertSee('jadwal belum dipublikasikan, jadi hanya BAAF yang menerima notifikasi')
            ->set('jamMulai', '09:00')
            ->set('jamSelesai', '11:00')
            ->call('bukaModalUbah')
            ->assertSee('Jadwal belum dipublikasikan: hanya BAAF yang menerima notifikasi perubahan.')
            ->set('alasan', 'Ruang sidang dipakai kegiatan lain.')
            ->call('simpanPerubahan')
            ->assertHasNoErrors()
            ->assertSee('BAAF menerima notifikasi; mahasiswa dan dosen diberi tahu saat jadwal dipublikasikan.');

        $notified = fn (User $u): bool => Notification::query()->ownedBy($u->id)->where('type', 'm2.schedule.changed')->exists();
        expect($notified($k['baaf']))->toBeTrue();
        foreach ([$k['students']['TAIF-1'], $k['lecturers']['supervisor_1'], $k['lecturers']['examiner_1']] as $recipient) {
            expect($notified($recipient))->toBeFalse();
        }
    });

    it('menolak jadwal ulang yang sama dengan jadwal semula atau dengan jam tidak sah', function () {
        $k = penjadwalanKoordinator([
            'TAIF-1' => ['stage' => 'sempro', 'schedule' => ['date' => '2027-01-12', 'start' => '13:00', 'end' => '15:00', 'status' => 'drafted']],
        ]);
        $svc = app(CoordinatorScheduleService::class);

        expect(fn () => $svc->reschedule($k['coordinator'], $k['submissions']['TAIF-1'], '2027-01-12', '13:00', '15:00', 'Alasan'))
            ->toThrow(ValidationException::class);
        expect(fn () => $svc->reschedule($k['coordinator'], $k['submissions']['TAIF-1'], '2027-01-12', '15:00', '13:00', 'Alasan'))
            ->toThrow(ValidationException::class);
        expect(DB::table('schedule_changes')->where('assessment_schedule_id', $k['schedules']['TAIF-1'])->exists())->toBeFalse();
    });
});

describe('simulasi browser (?simulasi=)', function () {
    it('antrean: TAIF-1 di Perlu dijadwalkan + 3 kelompok Terjadwal', function () {
        $k = penjadwalanKoordinator([]);

        $this->actingAs($k['coordinator'])->get(route('m2.schedules.index', ['simulasi' => 'antrean']))
            ->assertOk()
            ->assertSeeInOrder(['TAIF-1', 'Sistem Rekomendasi Topik Tugas Akhir', 'Nadia Siregar, Yosua Hutapea, Grace Simanjuntak', '6 Januari 2027 · 10.40 WIB'])
            ->assertSeeInOrder(['TAIF-7', 'Selasa, 12 Jan 2027 · 08.00–10.00 WIB · GD421', 'TAIF-8', 'Senin, 11 Jan 2027 · 10.00–12.00 WIB · GD422', 'TAIF-11', 'Senin, 11 Jan 2027 · 08.00–10.00 WIB · GD421'])
            ->assertDontSee('Tidak ada antrean saat ini.');
    });

    it('diteruskan: antrean kosong dan TAIF-1 Menunggu Ruang & Zoom BAAF', function () {
        $k = penjadwalanKoordinator([]);

        $this->actingAs($k['coordinator'])->get(route('m2.schedules.index', ['simulasi' => 'diteruskan']))
            ->assertOk()
            ->assertSee('Tidak ada antrean saat ini.')
            ->assertSee('Selasa, 12 Januari 2027 · 13.00–15.00 WIB · menunggu BAAF')
            ->assertSee('Menunggu Ruang & Zoom BAAF');
    });

    it('detail per tahap menampilkan formulir contoh sesuai Figma', function (string $tahap, string $tanggal, string $jam) {
        $k = penjadwalanKoordinator([]);

        $this->actingAs($k['coordinator'])->get(route('m2.schedules.index', ['simulasi' => 'detail', 'tahap' => $tahap]))
            ->assertOk()
            ->assertSee('Menunggu Jadwal Koordinator')
            ->assertSee($tanggal)
            ->assertSee($jam)
            ->assertSee('Tetapkan jadwal & teruskan ke BAAF');
    })->with([
        ['sempro', 'Senin, 11 Januari 2027', '10.00–12.00 WIB · durasi 2 jam'],
        ['ta1', 'Senin, 15 Februari 2027', '08.30–10.30 WIB · durasi 2 jam'],
        ['semhas', 'Senin, 26 April 2027', '13.30–15.30 WIB · durasi 2 jam'],
        ['ta2', 'Senin, 14 Juni 2027', '09.00–12.00 WIB · durasi 3 jam'],
    ]);

    it('ubah: modal Ubah jadwal? terbuka dengan alasan contoh', function () {
        $k = penjadwalanKoordinator([]);

        $this->actingAs($k['coordinator'])->get(route('m2.schedules.index', ['simulasi' => 'ubah']))
            ->assertOk()
            ->assertSee('Ubah jadwal?')
            ->assertSee('Selasa, 12 Januari 2027')
            ->assertSee('09.00–11.00 WIB')
            ->assertSee('Simpan perubahan jadwal');
    });

    it('alur simulasi Pratinjau → Tetapkan berpindah ke keadaan diteruskan tanpa menulis basis data', function () {
        $k = penjadwalanKoordinator([]);
        $before = DB::table('assessment_schedules')->count();

        Livewire::actingAs($k['coordinator'])
            ->withQueryParams(['simulasi' => 'antrean'])
            ->test(CoordinatorSchedulingPage::class)
            ->call('bukaDetail', -1)
            ->assertSee('Bidang Information Retrieval')
            ->call('tetapkanJadwal')
            ->assertSet('simulasi', 'diteruskan')
            ->assertSee('Tidak ada antrean saat ini.')
            ->assertSee('Menunggu Ruang & Zoom BAAF');

        expect(DB::table('assessment_schedules')->count())->toBe($before);
    });
});
