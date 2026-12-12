<?php

declare(strict_types=1);

use App\Models\AccountType;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Features\Modul1\Support\Seed;
use Tests\Features\Modul2\Support\RevisiKelompok;
use Tests\TestCase;

// Jadwal Dosen (M07, HTML v6 #/m2/dsn-jadwal) pada PostgreSQL asli; setiap tes di-rollback.
uses(TestCase::class, DatabaseTransactions::class);

beforeEach(function (): void {
    $this->withoutVite();
});

/**
 * Dua kelompok dalam satu prodi: TAIF-1 (Rosni = Pembimbing 1) dan TAIF-11 (Rosni = Penguji 1),
 * serta TAIF-9 yang tidak melibatkan Rosni. Setiap kelompok mendapat jadwal sesuai $schedules.
 *
 * @param  array<string, list<array{stage: string, order: int, date: string, url: string, status?: string, submission?: string}>>  $schedules  kode kelompok → jadwal
 * @return array{rosni: User, other: User, schedules: array<string, list<int>>}
 */
function jadwalDosen(array $schedules = []): array
{
    RevisiKelompok::sinkronkanUrutanId();

    $program = Seed::program('JD'.random_int(100, 999));
    $period = Seed::period($program);
    $coordinator = Seed::user(AccountType::Coordinator, $program);

    $dosen = [];
    foreach ([
        'rosni' => 'Dr. Rosni Panjaitan, M.T.',
        'tiur' => 'Dr. Tiur Gultom, M.Sc.',
        'samuel' => 'Samuel Pardede, S.T., M.Kom.',
        'jaya' => 'Jaya Santoso, S.Si., M.Si.',
        'andreas' => 'Andreas Hutabarat, S.T., M.Eng.',
    ] as $key => $name) {
        $dosen[$key] = Seed::user(AccountType::Lecturer, $program);
        $dosen[$key]->forceFill(['name' => $name])->save();
    }

    $groups = [
        'TAIF-1' => [
            'title' => 'Sistem Rekomendasi Topik Tugas Akhir Berbasis Kemiripan Semantik pada Repositori FITE',
            'lecturers' => ['supervisor_1' => 'rosni', 'supervisor_2' => 'tiur', 'examiner_1' => 'samuel', 'examiner_2' => 'jaya'],
            'members' => [['Nadia Siregar', '11322001'], ['Yosua Hutapea', '11322015']],
        ],
        'TAIF-11' => [
            'title' => 'Optimasi Rute Angkutan Kota Balige',
            'lecturers' => ['supervisor_1' => 'andreas', 'supervisor_2' => 'tiur', 'examiner_1' => 'rosni', 'examiner_2' => 'jaya'],
            'members' => [['Daniel Napitupulu', '11322006']],
        ],
        'TAIF-9' => [
            'title' => 'Deteksi Penyakit Daun Kopi',
            'lecturers' => ['supervisor_1' => 'andreas', 'supervisor_2' => 'tiur', 'examiner_1' => 'samuel', 'examiner_2' => 'jaya'],
            'members' => [['Rafael Sinaga', '11322008']],
        ],
    ];

    $roomId = (int) DB::table('rooms')->insertGetId([
        'name' => 'GD421', 'location' => 'Gedung FITE', 'capacity' => 30, 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
    ]);
    $stages = [];
    $created = [];

    foreach ($groups as $code => $g) {
        $groupId = Seed::group($program, $period, $coordinator->id, ['version' => 1], $code);
        DB::table('ta_groups')->where('id', $groupId)->update([
            'current_title' => $g['title'], 'is_published' => true, 'published_at' => now(), 'room_stage' => 'c',
        ]);

        $firstStudent = null;
        foreach ($g['members'] as [$name, $nim]) {
            $student = Seed::user(AccountType::Student, $program, $nim.random_int(10, 99));
            $student->forceFill(['name' => $name, 'username' => $nim])->save();
            $firstStudent ??= $student;
            $registration = Seed::registration($student->id, $period, [], 'eligible');
            DB::table('group_members')->insert([
                'ta_group_id' => $groupId, 'student_id' => $student->id, 'ta_registration_id' => $registration,
                'is_active' => true, 'joined_at' => now(),
            ]);
        }

        foreach ($g['lecturers'] as $role => $key) {
            DB::table('group_lecturers')->insert([
                'ta_group_id' => $groupId, 'lecturer_id' => $dosen[$key]->id, 'role' => $role, 'assigned_by' => $coordinator->id,
                'assigned_at' => now(), 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        foreach ($schedules[$code] ?? [] as $s) {
            $stages[$s['stage']] ??= Seed::stage($program, $period, $s['stage'], $s['order'], $s['order'] <= 2 ? 'ta_1' : 'ta_2');
            $submissionId = (int) DB::table('assessment_submissions')->insertGetId([
                'ta_group_id' => $groupId, 'stage_id' => $stages[$s['stage']], 'attempt_no' => 1, 'cycle' => 1,
                'status' => $s['submission'] ?? 'ready_to_schedule', 'submitted_by' => $firstStudent->id, 'submitted_at' => now()->subDays(10),
            ]);
            $published = ($s['status'] ?? 'published') === 'published';
            $created[$code][] = (int) DB::table('assessment_schedules')->insertGetId([
                'assessment_submission_id' => $submissionId,
                'exam_date' => $s['date'], 'start_time' => $s['start'] ?? '13:00', 'end_time' => $s['end'] ?? '15:00',
                'time_set_by' => $coordinator->id, 'time_set_at' => now()->subDays(5),
                'room_id' => $published ? $roomId : null, 'meeting_url' => $published ? $s['url'] : null,
                'venue_set_by' => $published ? $coordinator->id : null, 'venue_set_at' => $published ? now()->subDays(4) : null,
                'status' => $s['status'] ?? 'published',
                'published_by' => $published ? $coordinator->id : null, 'published_at' => $published ? now()->subDays(3) : null,
            ]);
        }
    }

    return ['rosni' => $dosen['rosni'], 'other' => $dosen['samuel'], 'schedules' => $created];
}

describe('otorisasi halaman Jadwal Dosen', function () {
    it('mengalihkan tamu ke halaman login', function () {
        $this->get(route('m2.schedules.index'))->assertRedirect('/login');
    });

    it('menampilkan halaman Jadwal untuk dosen', function () {
        $k = jadwalDosen();

        $this->actingAs($k['rosni'])->get(route('m2.schedules.index'))
            ->assertOk()
            ->assertSee('Jadwal saya')
            ->assertSee('Jadwal seminar/sidang yang ditetapkan Koordinator TA untuk kelompok yang Anda bimbing atau uji, pada keempat kegiatan asesmen.')
            ->assertSee('Diurutkan berdasarkan tanggal. Klik Pratinjau untuk melihat informasi lengkap.')
            ->assertDontSee('Hari dan jam ditetapkan Koordinator TA; ruang dan tautan Zoom dari BAAF.');
    });

    it('tidak menampilkan halaman Jadwal Dosen untuk mahasiswa, Koordinator TA, dan BAAF', function (AccountType $type) {
        $program = Seed::program('JX'.random_int(100, 999));
        $user = Seed::user($type, $type === AccountType::Baaf ? null : $program);

        $response = $this->actingAs($user)->get(route('m2.schedules.index'));

        expect($response->getContent())->not->toContain('Klik Pratinjau untuk melihat informasi lengkap.');
    })->with([AccountType::Student, AccountType::Coordinator, AccountType::Baaf]);
});

describe('jadwal dari basis data', function () {
    it('menampilkan tabel jadwal dengan badge peran dan status, urut tanggal', function () {
        $k = jadwalDosen([
            'TAIF-1' => [
                ['stage' => 'Seminar Proposal', 'order' => 1, 'date' => now('Asia/Jakarta')->subDays(20)->toDateString(), 'url' => 'https://zoom.us/j/8123456700'],
                ['stage' => 'Sidang TA-I', 'order' => 2, 'date' => now('Asia/Jakarta')->addDays(9)->toDateString(), 'url' => 'https://zoom.us/j/8123456701'],
            ],
            'TAIF-11' => [
                ['stage' => 'Seminar Proposal', 'order' => 1, 'date' => now('Asia/Jakarta')->addDays(2)->toDateString(), 'url' => 'https://zoom.us/j/8123456711', 'start' => '08:00', 'end' => '10:00'],
            ],
        ]);
        $hari = fn (int $d): string => now('Asia/Jakarta')->addDays($d)->locale('id')->translatedFormat('l, j F Y');

        $this->actingAs($k['rosni'])->get(route('m2.schedules.index'))
            ->assertOk()
            ->assertSeeInOrder(['Waktu', 'Kelompok', 'Peran', 'Tahapan asesmen'])
            ->assertSeeInOrder([
                $hari(-20), '13.00–15.00 WIB', 'TAIF-1', 'Sistem Rekomendasi Topik Tugas Akhir', 'Pembimbing 1 · Ketua Sidang', 'Seminar Proposal', 'Selesai', 'Pratinjau',
                $hari(2), '08.00–10.00 WIB', 'TAIF-11', 'Optimasi Rute Angkutan Kota Balige', 'Penguji 1 · Ketua Penguji', 'Seminar Proposal', 'Terjadwal', 'Pratinjau',
                $hari(9), 'TAIF-1', 'Pembimbing 1 · Ketua Sidang', 'Sidang TA-I', 'Terjadwal', 'Pratinjau',
            ])
            ->assertSee('bg-[#EFF6FF] text-[#1C398E]', false) // badge pembimbing biru
            ->assertSee('bg-[#FFFBEB] text-[#973C00]', false) // badge penguji kuning
            ->assertSee('bg-[#ECFEFF] text-[#005F78]', false) // Terjadwal
            ->assertSee('bg-[#F0FDF4] text-[#016630]', false) // Selesai
            ->assertDontSee('Belum ada jadwal seminar/sidang');
    });

    it('hanya menampilkan jadwal kelompok yang dibimbing atau diuji dosen yang login', function () {
        $k = jadwalDosen([
            'TAIF-1' => [['stage' => 'Seminar Proposal', 'order' => 1, 'date' => now('Asia/Jakarta')->addDays(3)->toDateString(), 'url' => 'https://zoom.us/j/8123456700']],
            'TAIF-9' => [['stage' => 'Seminar Proposal', 'order' => 1, 'date' => now('Asia/Jakarta')->addDays(4)->toDateString(), 'url' => 'https://zoom.us/j/8123456799']],
        ]);

        $this->actingAs($k['rosni'])->get(route('m2.schedules.index'))
            ->assertOk()
            ->assertSee('TAIF-1')
            ->assertDontSee('TAIF-9')
            ->assertDontSee('Deteksi Penyakit Daun Kopi')
            ->assertDontSee('https://zoom.us/j/8123456799');

        // Samuel (Penguji 1 TAIF-1 dan TAIF-9) melihat keduanya dengan peran pengujinya.
        $this->actingAs($k['other'])->get(route('m2.schedules.index'))
            ->assertOk()
            ->assertSee('TAIF-1')
            ->assertSee('TAIF-9')
            ->assertSee('Penguji 1 · Ketua Penguji')
            ->assertDontSee('Pembimbing 1 · Ketua Sidang');
    });

    it('tidak menampilkan jadwal yang belum terbit', function () {
        $k = jadwalDosen([
            'TAIF-1' => [['stage' => 'Seminar Proposal', 'order' => 1, 'date' => now('Asia/Jakarta')->addDays(3)->toDateString(), 'url' => 'https://zoom.us/j/8123456700', 'status' => 'drafted']],
        ]);

        $this->actingAs($k['rosni'])->get(route('m2.schedules.index'))
            ->assertOk()
            ->assertSee('Belum ada jadwal seminar/sidang')
            ->assertDontSee('TAIF-1');
    });

    it('menampilkan empty state bila dosen belum memiliki jadwal', function () {
        $k = jadwalDosen();

        $this->actingAs($k['rosni'])->get(route('m2.schedules.index'))
            ->assertOk()
            ->assertSee('Jadwal saya')
            ->assertSee('Belum ada jadwal seminar/sidang')
            ->assertSee('Koordinator TA menetapkan hari & jam dan BAAF menerbitkan ruang serta tautan Zoom.')
            ->assertDontSee('Buka ruang ujian');
    });

    it('memuat modal Pratinjau lengkap beserta tautan Buka ruang ujian per jadwal', function () {
        $k = jadwalDosen([
            'TAIF-1' => [['stage' => 'Seminar Proposal', 'order' => 1, 'date' => now('Asia/Jakarta')->addDays(5)->toDateString(), 'url' => 'https://zoom.us/j/8123456700']],
        ]);
        $scheduleId = $k['schedules']['TAIF-1'][0];

        $this->actingAs($k['rosni'])->get(route('m2.schedules.index'))
            ->assertOk()
            ->assertSee("\$dispatch('buka-modal', 'jadwal-0')", false)
            ->assertSee('Jadwal Seminar Proposal · TAIF-1')
            ->assertSeeInOrder([
                'Kegiatan', 'Seminar Proposal', 'Status', 'Terjadwal',
                'Tanggal', now('Asia/Jakarta')->addDays(5)->locale('id')->translatedFormat('l, j F Y'), 'Jam', '13.00–15.00 WIB',
                'Ruang', 'GD421', 'Tautan Zoom', 'https://zoom.us/j/8123456700',
                'Kelompok', 'TAIF-1', 'Sistem Rekomendasi Topik Tugas Akhir Berbasis Kemiripan Semantik pada Repositori FITE',
                'Anggota', 'Nadia Siregar', '11322001', 'Yosua Hutapea', '11322015',
                'Pembimbing', 'Dr. Rosni Panjaitan, M.T.', 'Dr. Tiur Gultom, M.Sc.',
                'Penguji', 'Samuel Pardede, S.T., M.Kom. (Ketua Penguji)', 'Jaya Santoso, S.Si., M.Si. (Anggota Penguji)',
                'Peran Anda', 'Pembimbing 1 · Ketua Sidang',
                'Berkas sidang', '7 berkas · dibuka di Ruang Ujian',
                'Tutup', 'Buka ruang ujian',
            ])
            ->assertSee('href="https://zoom.us/j/8123456700" target="_blank"', false)
            ->assertSee('href="'.route('m2.exam-room.show', $scheduleId).'"', false);
    });
});

describe('simulasi ?simulasi= (local/testing)', function () {
    it('menampilkan 3 jadwal Seminar Proposal pada ?simulasi=sempro', function () {
        $k = jadwalDosen();

        $res = $this->actingAs($k['rosni'])->get(route('m2.schedules.index', ['simulasi' => 'sempro']))
            ->assertOk()
            ->assertSeeInOrder([
                'Senin, 11 Januari 2027', '08.00–10.00 WIB', 'TAIF-11', 'Optimasi Rute Angkutan Kota Balige', 'Penguji 1 · Ketua Penguji', 'Seminar Proposal', 'Terjadwal',
                'Selasa, 12 Januari 2027', '13.00–15.00 WIB', 'TAIF-1', 'Sistem Rekomendasi Topik Tugas Akhir', 'Pembimbing 1 · Ketua Sidang', 'Seminar Proposal', 'Terjadwal',
                'Selasa, 12 Januari 2027', '08.00–10.00 WIB', 'TAIF-7', 'Klasifikasi Berita Hoaks Berbahasa Batak Toba', 'Pembimbing 1', 'Seminar Proposal', 'Terjadwal',
            ])
            ->assertSee('Jadwal Seminar Proposal · TAIF-1')
            ->assertSee('https://zoom.us/j/8123456700')
            ->assertSee('Nadia Siregar')
            ->assertSee('7 berkas · dibuka di Ruang Ujian')
            ->assertSee('/ruang-ujian/kelompok/', false)
            ->assertDontSee('Sidang TA-I')
            ->assertDontSee('Seminar Hasil');

        expect(substr_count((string) $res->getContent(), 'Buka ruang ujian'))->toBe(3)
            ->and(preg_match_all('/>\s*Selesai\s*</', (string) $res->getContent()))->toBe(0);
    });

    it('menampilkan 6 jadwal pada keempat kegiatan pada ?simulasi=keempat', function () {
        $k = jadwalDosen();

        $res = $this->actingAs($k['rosni'])->get(route('m2.schedules.index', ['simulasi' => 'keempat']))
            ->assertOk()
            ->assertSeeInOrder([
                'TAIF-11', 'Seminar Proposal', 'Terjadwal',
                'TAIF-1', 'Seminar Proposal', 'Selesai',
                'TAIF-7', 'Seminar Proposal', 'Terjadwal',
                'Selasa, 16 Februari 2027', 'TAIF-1', 'Sidang TA-I', 'Selesai',
                'Selasa, 27 April 2027', 'TAIF-1', 'Seminar Hasil', 'Selesai',
                'Selasa, 15 Juni 2027', 'TAIF-1', 'Sidang TA-II', 'Terjadwal',
            ])
            ->assertSee('Jadwal Sidang TA-II · TAIF-1')
            ->assertSee('https://zoom.us/j/8123456703');

        expect(substr_count((string) $res->getContent(), 'Buka ruang ujian'))->toBe(6);
    });

    it('menampilkan empty state pada ?simulasi=kosong', function () {
        $k = jadwalDosen([
            'TAIF-1' => [['stage' => 'Seminar Proposal', 'order' => 1, 'date' => now('Asia/Jakarta')->addDays(3)->toDateString(), 'url' => 'https://zoom.us/j/8123456700']],
        ]);

        $this->actingAs($k['rosni'])->get(route('m2.schedules.index', ['simulasi' => 'kosong']))
            ->assertOk()
            ->assertSee('Belum ada jadwal seminar/sidang')
            ->assertDontSee('TAIF-1');
    });

    it('mengabaikan skenario simulasi yang tidak dikenal dan memakai data asli', function () {
        $k = jadwalDosen([
            'TAIF-1' => [['stage' => 'Seminar Proposal', 'order' => 1, 'date' => now('Asia/Jakarta')->addDays(3)->toDateString(), 'url' => 'https://zoom.us/j/8123456700']],
        ]);

        $this->actingAs($k['rosni'])->get(route('m2.schedules.index', ['simulasi' => 'tidak-ada']))
            ->assertOk()
            ->assertSee('TAIF-1')
            ->assertDontSee('TAIF-11');
    });
});
