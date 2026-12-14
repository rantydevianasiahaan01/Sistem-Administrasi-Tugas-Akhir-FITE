<?php

declare(strict_types=1);

use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul2\Features\Submissions\Services\SubmissionStore;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Features\Modul1\Support\Seed;
use Tests\Features\Modul2\Support\RevisiKelompok;
use Tests\TestCase;

// Dashboard Dosen / Ringkasan Asesmen (HTML v6 #/m2/dsn-dash) pada PostgreSQL asli; setiap tes di-rollback.
uses(TestCase::class, DatabaseTransactions::class);

beforeEach(function (): void {
    $this->withoutVite();
    RevisiKelompok::sinkronkanUrutanId();
    app(SubmissionStore::class)->clear();
});

/**
 * Membuat satu kelompok terpublikasi beserta anggota, penugasan dosen, dan tahap Seminar Proposal.
 *
 * @param  array<string, int>  $lecturers  peran (supervisor_1, supervisor_2, examiner_1, examiner_2) → user id
 * @return array{groupId: int, stageId: int, student: User, coordinator: User, programId: int, periodId: int}
 */
function siapkanKelompokDashboardDosen(
    string $code,
    string $title,
    array $lecturers,
    ?int $programId = null,
    ?int $periodId = null,
    ?User $coordinator = null,
    ?int $stageId = null,
    bool $published = true,
): array {
    $programId ??= Seed::program('LD'.random_int(100, 999));
    $periodId ??= Seed::period($programId);
    $coordinator ??= Seed::user(AccountType::Coordinator, $programId);
    $stageId ??= Seed::stage($programId, $periodId, 'Seminar Proposal', 1, 'ta_1');

    $groupId = Seed::group($programId, $periodId, $coordinator->id, ['version' => 1], $code);
    DB::table('ta_groups')->where('id', $groupId)->update([
        'current_title' => $title,
        'is_published' => $published,
        'published_at' => $published ? now() : null,
        'room_stage' => 'c',
    ]);

    $student = Seed::user(AccountType::Student, $programId);
    $registrationId = Seed::registration($student->id, $periodId, [], 'eligible');
    DB::table('group_members')->insert([
        'ta_group_id' => $groupId,
        'student_id' => $student->id,
        'ta_registration_id' => $registrationId,
        'is_active' => true,
        'joined_at' => now(),
    ]);

    foreach ($lecturers as $role => $lecturerId) {
        DB::table('group_lecturers')->insert([
            'ta_group_id' => $groupId,
            'lecturer_id' => $lecturerId,
            'role' => $role,
            'assigned_by' => $coordinator->id,
            'assigned_at' => now(),
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    return [
        'groupId' => $groupId,
        'stageId' => $stageId,
        'student' => $student,
        'coordinator' => $coordinator,
        'programId' => $programId,
        'periodId' => $periodId,
    ];
}

describe('otorisasi route m2.overview untuk Dashboard Dosen', function (): void {
    it('mengalihkan tamu ke halaman login', function (): void {
        $this->get(route('m2.overview'))->assertRedirect('/login');
    });

    it('menampilkan Dashboard Dosen asli untuk akun Dosen aktif dan menolak Dosen nonaktif', function (): void {
        $program = Seed::program('DA'.random_int(100, 999));
        $dosenAktif = Seed::user(AccountType::Lecturer, $program);
        $dosenNonaktif = Seed::user(AccountType::Lecturer, $program);
        $dosenNonaktif->forceFill(['is_active' => false])->save();

        $this->actingAs($dosenAktif)
            ->get(route('m2.overview'))
            ->assertOk()
            ->assertSee('Dashboard Dosen')
            ->assertSee('Satu akun dosen. Peran pembimbing atau penguji ditentukan per kelompok, sehingga tidak perlu login ulang atau berganti peran.')
            ->assertSee('Hari ini:')
            ->assertDontSee('Dashboard BAAF')
            ->assertDontSee('Dashboard Mahasiswa');

        $this->actingAs($dosenNonaktif)
            ->get(route('m2.overview'))
            ->assertRedirect('/login');
    });

    it('tidak mengganggu rute m2.overview untuk BAAF, Koordinator TA, dan Mahasiswa', function (): void {
        $baaf = Seed::user(AccountType::Baaf);
        $this->actingAs($baaf)
            ->get(route('m2.overview'))
            ->assertOk()
            ->assertSee('Dashboard BAAF')
            ->assertDontSee('Dashboard Dosen');

        $program = Seed::program('DK'.random_int(100, 999));
        $koordinator = Seed::user(AccountType::Coordinator, $program);
        $this->actingAs($koordinator)
            ->get(route('m2.overview'))
            ->assertOk()
            ->assertDontSee('Dashboard Dosen')
            ->assertDontSee('Dashboard BAAF');

        $p1 = Seed::user(AccountType::Lecturer, $program);
        $p2 = Seed::user(AccountType::Lecturer, $program);
        $ctx = siapkanKelompokDashboardDosen(
            code: 'TAIF-51',
            title: 'Judul Kelompok Mahasiswa',
            lecturers: ['supervisor_1' => $p1->id, 'supervisor_2' => $p2->id],
            programId: $program,
            coordinator: $koordinator,
        );

        $this->actingAs($ctx['student'])
            ->get(route('m2.overview'))
            ->assertOk()
            ->assertSee('Dashboard Mahasiswa')
            ->assertDontSee('Dashboard Dosen');
    });
});

describe('4 KPI, Perlu tindakan, Sebagai pembimbing, Sebagai penguji, & isolasi M06', function (): void {
    it('menampilkan kondisi kosong untuk dosen yang belum memiliki kelompok bimbingan maupun pengujian', function (): void {
        $program = Seed::program('DE'.random_int(100, 999));
        $dosenBaru = Seed::user(AccountType::Lecturer, $program);

        $this->actingAs($dosenBaru)
            ->get(route('m2.overview'))
            ->assertOk()
            ->assertSeeInOrder([
                'Anak bimbingan', '0 kelompok',
                'Anak penguji', '0 kegiatan',
                'Approval menunggu', '0',
                'Berita acara perlu dikonfirmasi', '0',
            ])
            ->assertSee('Perlu tindakan')
            ->assertSee('Approval dan tugas yang menunggu Anda')
            ->assertSee('Tidak ada tindakan yang menunggu.')
            ->assertSee('Sebagai pembimbing')
            ->assertSee('Sebagai penguji')
            ->assertSee('Tidak ada.');
    });

    it('menampilkan skenario Penguji 2 tanpa bimbingan dan menjaga isolasi berkas M06 sebelum jadwal terbit', function (): void {
        $program = Seed::program('DP'.random_int(100, 999));
        $period = Seed::period($program);
        $koor = Seed::user(AccountType::Coordinator, $program);
        $stageId = Seed::stage($program, $period, 'Seminar Proposal', 1, 'ta_1');

        $p1 = Seed::user(AccountType::Lecturer, $program);
        $p2 = Seed::user(AccountType::Lecturer, $program);
        $penguji1 = Seed::user(AccountType::Lecturer, $program);
        $penguji2 = Seed::user(AccountType::Lecturer, $program);
        $penguji2->forceFill(['name' => 'Jaya Santoso, S.Si., M.Si.'])->save();
        $pengujiLain = Seed::user(AccountType::Lecturer, $program);

        // 1. TAIF-77: Penguji 2 sudah memiliki jadwal terbit -> baris mengarah ke Ruang Ujian.
        $taif77 = siapkanKelompokDashboardDosen(
            code: 'TAIF-77',
            title: 'Klasifikasi Berita Hoaks Berbahasa Batak Toba',
            lecturers: [
                'supervisor_1' => $p1->id,
                'supervisor_2' => $p2->id,
                'examiner_1' => $penguji1->id,
                'examiner_2' => $penguji2->id,
            ],
            programId: $program,
            periodId: $period,
            coordinator: $koor,
            stageId: $stageId,
        );

        $roomId = (int) DB::table('rooms')->insertGetId([
            'name' => 'GD421', 'location' => 'Gedung FITE', 'capacity' => 30, 'is_active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $sub77 = (int) DB::table('assessment_submissions')->insertGetId([
            'ta_group_id' => $taif77['groupId'],
            'stage_id' => $stageId,
            'attempt_no' => 1,
            'cycle' => 1,
            'status' => 'scheduled',
            'submitted_by' => $taif77['student']->id,
            'submitted_at' => now()->subDays(6),
        ]);
        $schedule77 = (int) DB::table('assessment_schedules')->insertGetId([
            'assessment_submission_id' => $sub77,
            'exam_date' => '2027-01-12',
            'start_time' => '08:00',
            'end_time' => '10:00',
            'time_set_by' => $koor->id,
            'time_set_at' => now()->subDays(3),
            'room_id' => $roomId,
            'venue_set_by' => $koor->id,
            'venue_set_at' => now()->subDays(2),
            'status' => 'published',
            'published_by' => $koor->id,
            'published_at' => now()->subDay(),
        ]);

        // 2. TAIF-71: Mahasiswa baru mengajukan di M06 (belum dijadwalkan) -> muncul tanpa tautan Ruang Ujian.
        $taif71 = siapkanKelompokDashboardDosen(
            code: 'TAIF-71',
            title: 'Sistem Monitoring Kualitas Air',
            lecturers: [
                'supervisor_1' => $p1->id,
                'supervisor_2' => $p2->id,
                'examiner_1' => $penguji1->id,
                'examiner_2' => $penguji2->id,
            ],
            programId: $program,
            periodId: $period,
            coordinator: $koor,
            stageId: $stageId,
        );
        DB::table('assessment_submissions')->insert([
            'ta_group_id' => $taif71['groupId'],
            'stage_id' => $stageId,
            'attempt_no' => 1,
            'cycle' => 1,
            'status' => 'submitted',
            'submitted_by' => $taif71['student']->id,
            'submitted_at' => now()->subHour(),
        ]);

        // 3. TAIF-99: Kelompok milik penguji lain -> tidak boleh muncul pada Dashboard Penguji 2.
        siapkanKelompokDashboardDosen(
            code: 'TAIF-99',
            title: 'Kelompok Dosen Lain',
            lecturers: [
                'supervisor_1' => $p1->id,
                'supervisor_2' => $p2->id,
                'examiner_1' => $penguji1->id,
                'examiner_2' => $pengujiLain->id,
            ],
            programId: $program,
            periodId: $period,
            coordinator: $koor,
            stageId: $stageId,
        );

        $scheduledRoomUrl = route('m2.exam-room.show', ['schedule' => $schedule77, 'tab' => 'berkas']);
        $unscheduledGroupRoomUrl = route('m2.exam-room.group', ['group' => $taif71['groupId']]);

        $this->actingAs($penguji2)
            ->get(route('m2.overview'))
            ->assertOk()
            ->assertSeeInOrder([
                'Anak bimbingan', '0 kelompok',
                'Anak penguji', '2 kegiatan',
                'Approval menunggu', '0',
                'Berita acara perlu dikonfirmasi', '0',
            ])
            ->assertSee('Tidak ada tindakan yang menunggu.')
            ->assertSeeInOrder(['Sebagai pembimbing', 'Tidak ada.', 'Sebagai penguji'])
            ->assertSee('TAIF-77')
            ->assertSee('Penguji 2 (Anggota)')
            ->assertSee('Klasifikasi Berita Hoaks Berbahasa Batak Toba')
            ->assertSee('Seminar Proposal · Terjadwal · Selasa, 12 Jan 2027 · 08.00–10.00 WIB · GD421')
            ->assertSee($scheduledRoomUrl)
            ->assertSee('TAIF-71')
            ->assertSee('Seminar Proposal · Menunggu Pembimbing · Belum dijadwalkan')
            ->assertDontSee($unscheduledGroupRoomUrl)
            ->assertDontSee('TAIF-99')
            ->assertDontSee('Kelompok Dosen Lain');
    });

    it('menghitung approval pengajuan Pembimbing 1 dan konfirmasi berita acara pada Perlu tindakan', function (): void {
        $program = Seed::program('DT'.random_int(100, 999));
        $period = Seed::period($program);
        $koor = Seed::user(AccountType::Coordinator, $program);
        $stageId = Seed::stage($program, $period, 'Seminar Proposal', 1, 'ta_1');

        $dosenUtama = Seed::user(AccountType::Lecturer, $program);
        $rekan1 = Seed::user(AccountType::Lecturer, $program);
        $rekan2 = Seed::user(AccountType::Lecturer, $program);
        $rekan3 = Seed::user(AccountType::Lecturer, $program);

        // Kelompok A: dosenUtama adalah Pembimbing 1 dengan pengajuan menunggu persetujuan.
        $kelompokBimbingan = siapkanKelompokDashboardDosen(
            code: 'TAIF-81',
            title: 'Deteksi Dini Penyakit Tanaman Kopi',
            lecturers: [
                'supervisor_1' => $dosenUtama->id,
                'supervisor_2' => $rekan1->id,
                'examiner_1' => $rekan2->id,
                'examiner_2' => $rekan3->id,
            ],
            programId: $program,
            periodId: $period,
            coordinator: $koor,
            stageId: $stageId,
        );
        DB::table('assessment_submissions')->insert([
            'ta_group_id' => $kelompokBimbingan['groupId'],
            'stage_id' => $stageId,
            'attempt_no' => 1,
            'cycle' => 1,
            'status' => 'submitted',
            'submitted_by' => $kelompokBimbingan['student']->id,
            'submitted_at' => now()->subHours(2),
        ]);

        // Kelompok B: dosenUtama adalah Penguji 2 dan berita acara v1 menunggu konfirmasinya.
        $kelompokUji = siapkanKelompokDashboardDosen(
            code: 'TAIF-82',
            title: 'Optimasi Rute Distribusi Hasil Pertanian',
            lecturers: [
                'supervisor_1' => $rekan1->id,
                'supervisor_2' => $rekan2->id,
                'examiner_1' => $rekan3->id,
                'examiner_2' => $dosenUtama->id,
            ],
            programId: $program,
            periodId: $period,
            coordinator: $koor,
            stageId: $stageId,
        );
        $subUji = (int) DB::table('assessment_submissions')->insertGetId([
            'ta_group_id' => $kelompokUji['groupId'],
            'stage_id' => $stageId,
            'attempt_no' => 1,
            'cycle' => 1,
            'status' => 'scheduled',
            'submitted_by' => $kelompokUji['student']->id,
            'submitted_at' => now()->subDays(5),
        ]);
        $scheduleUji = (int) DB::table('assessment_schedules')->insertGetId([
            'assessment_submission_id' => $subUji,
            'exam_date' => '2027-01-11',
            'start_time' => '10:00',
            'end_time' => '12:00',
            'time_set_by' => $koor->id,
            'time_set_at' => now()->subDays(3),
            'meeting_url' => 'https://zoom.us/j/881122',
            'venue_set_by' => $koor->id,
            'venue_set_at' => now()->subDays(2),
            'status' => 'published',
            'published_by' => $koor->id,
            'published_at' => now()->subDay(),
        ]);
        $baFileId = (int) DB::table('files')->insertGetId([
            'original_name' => 'BA_TAIF-82.pdf',
            'stored_name' => 'ba_taif_82_'.bin2hex(random_bytes(4)).'.pdf',
            'path' => 'sample/ba_taif_82.pdf',
            'mime_type' => 'application/pdf',
            'size' => 4096,
            'checksum_sha256' => hash('sha256', 'ba-taif-82'),
            'version' => 1,
            'is_active' => true,
            'uploaded_by' => $rekan1->id,
            'ta_group_id' => $kelompokUji['groupId'],
            'stage_id' => $stageId,
            'uploaded_at' => now(),
        ]);
        $minutesSubmissionId = (int) DB::table('minutes_submissions')->insertGetId([
            'assessment_schedule_id' => $scheduleUji,
            'version' => 1,
            'minutes_number' => '001/BA-SEMPRO/S1IF/I/2027',
            'outcome' => 'passed_with_revision',
            'file_id' => $baFileId,
            'submitted_by' => $rekan1->id,
            'submitted_at' => now()->subMinutes(30),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $approvalUrl = route('m2.submissions.approvals', [
            'tahap' => $stageId,
            'kelompok' => $kelompokBimbingan['groupId'],
        ]);
        $minutesUrl = route('m2.exam-room.show', ['schedule' => $scheduleUji, 'tab' => 'keputusan']);

        $this->actingAs($dosenUtama)
            ->get(route('m2.overview'))
            ->assertOk()
            ->assertSeeInOrder([
                'Anak bimbingan', '1 kelompok',
                'Anak penguji', '1 kegiatan',
                'Approval menunggu', '1',
                'Berita acara perlu dikonfirmasi', '1',
            ])
            ->assertSee('Persetujuan Layak/Siap Maju · Seminar Proposal')
            ->assertSee($approvalUrl)
            ->assertSee('Konfirmasi Berita Acara · Seminar Proposal')
            ->assertSee('001/BA-SEMPRO/S1IF/I/2027')
            ->assertSee($minutesUrl)
            ->assertSeeInOrder(['Sebagai pembimbing', 'TAIF-81', 'Pembimbing 1'])
            ->assertSeeInOrder(['Sebagai penguji', 'TAIF-82', 'Penguji 2 (Anggota)']);

        // Setelah Penguji 2 mengonfirmasi berita acara, angka Berita acara perlu dikonfirmasi kembali menjadi 0.
        DB::table('minutes_confirmations')->insert([
            'minutes_submission_id' => $minutesSubmissionId,
            'lecturer_id' => $dosenUtama->id,
            'lecturer_role' => 'examiner_2',
            'confirmed_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($dosenUtama)
            ->get(route('m2.overview'))
            ->assertOk()
            ->assertViewHas('kpis', [
                'supervisedGroups' => 1,
                'examinedActivities' => 1,
                'pendingApprovals' => 1,
                'pendingMinutes' => 0,
            ])
            ->assertDontSee('Konfirmasi Berita Acara · Seminar Proposal');
    });
});

describe('mode simulasi browser Dashboard Dosen', function (): void {
    it('?simulasi=penguji2 menampilkan tanggal simulasi, 4 KPI, dan 2 kegiatan Penguji 2 sesuai screenshot referensi', function (): void {
        $program = Seed::program('DS'.random_int(100, 999));
        $dosen = Seed::user(AccountType::Lecturer, $program);

        $this->actingAs($dosen)
            ->get(route('m2.overview', ['simulasi' => 'penguji2']))
            ->assertOk()
            ->assertSee('Hari ini (simulasi):')
            ->assertSee('Rabu, 6 Januari 2027')
            ->assertSeeInOrder([
                'Anak bimbingan', '0 kelompok',
                'Anak penguji', '2 kegiatan',
                'Approval menunggu', '0',
                'Berita acara perlu dikonfirmasi', '0',
            ])
            ->assertSee('Tidak ada tindakan yang menunggu.')
            ->assertSeeInOrder([
                'Sebagai pembimbing', 'Tidak ada.',
                'Sebagai penguji',
                'TAIF-7', 'Penguji 2 (Anggota)',
                'Klasifikasi Berita Hoaks Berbahasa Batak Toba',
                'Seminar Proposal · Terjadwal · Selasa, 12 Jan 2027 · 08.00–10.00 WIB · GD421',
                'TAIF-8', 'Penguji 2 (Anggota)',
                'Prediksi Hasil Panen Padi Berbasis Data Cuaca',
                'Seminar Proposal · Terjadwal · Senin, 11 Jan 2027 · 10.00–12.00 WIB · GD422',
            ]);
    });

    it('?simulasi=kosong menampilkan seluruh KPI bernilai 0 dan empty state di setiap kartu', function (): void {
        $program = Seed::program('DZ'.random_int(100, 999));
        $dosen = Seed::user(AccountType::Lecturer, $program);
        $rekan = Seed::user(AccountType::Lecturer, $program);

        siapkanKelompokDashboardDosen(
            code: 'TAIF-60',
            title: 'Kelompok Nyata Dosen',
            lecturers: ['supervisor_1' => $dosen->id, 'supervisor_2' => $rekan->id],
            programId: $program,
        );

        $this->actingAs($dosen)
            ->get(route('m2.overview', ['simulasi' => 'kosong']))
            ->assertOk()
            ->assertSee('Hari ini (simulasi):')
            ->assertSee('Rabu, 6 Januari 2027')
            ->assertViewHas('kpis', [
                'supervisedGroups' => 0,
                'examinedActivities' => 0,
                'pendingApprovals' => 0,
                'pendingMinutes' => 0,
            ])
            ->assertSee('Tidak ada tindakan yang menunggu.')
            ->assertDontSee('TAIF-60');
    });
});

describe('penyelarasan halaman Anak Penguji pada PostgreSQL untuk Penguji 2', function (): void {
    it('membuka tombol Buka ruang hanya pada kelompok yang sudah dijadwalkan untuk Penguji 2', function (): void {
        $program = Seed::program('AP'.random_int(100, 999));
        $period = Seed::period($program);
        $koor = Seed::user(AccountType::Coordinator, $program);
        $stageId = Seed::stage($program, $period, 'Seminar Proposal', 1, 'ta_1');

        $p1 = Seed::user(AccountType::Lecturer, $program);
        $p2 = Seed::user(AccountType::Lecturer, $program);
        $penguji1 = Seed::user(AccountType::Lecturer, $program);
        $penguji2 = Seed::user(AccountType::Lecturer, $program);

        $terjadwal = siapkanKelompokDashboardDosen(
            code: 'TAIF-91',
            title: 'Klasifikasi Berita Hoaks Berbahasa Batak Toba',
            lecturers: [
                'supervisor_1' => $p1->id,
                'supervisor_2' => $p2->id,
                'examiner_1' => $penguji1->id,
                'examiner_2' => $penguji2->id,
            ],
            programId: $program,
            periodId: $period,
            coordinator: $koor,
            stageId: $stageId,
        );
        $roomId = (int) DB::table('rooms')->insertGetId([
            'name' => 'GD421', 'location' => 'Gedung FITE', 'capacity' => 30, 'is_active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $subTerjadwal = (int) DB::table('assessment_submissions')->insertGetId([
            'ta_group_id' => $terjadwal['groupId'],
            'stage_id' => $stageId,
            'attempt_no' => 1,
            'cycle' => 1,
            'status' => 'scheduled',
            'submitted_by' => $terjadwal['student']->id,
            'submitted_at' => now()->subDays(4),
        ]);
        $scheduleId = (int) DB::table('assessment_schedules')->insertGetId([
            'assessment_submission_id' => $subTerjadwal,
            'exam_date' => '2027-01-12',
            'start_time' => '08:00',
            'end_time' => '10:00',
            'time_set_by' => $koor->id,
            'time_set_at' => now()->subDays(3),
            'room_id' => $roomId,
            'venue_set_by' => $koor->id,
            'venue_set_at' => now()->subDays(2),
            'status' => 'published',
            'published_by' => $koor->id,
            'published_at' => now()->subDay(),
        ]);

        $baruMengajukan = siapkanKelompokDashboardDosen(
            code: 'TAIF-92',
            title: 'Prediksi Hasil Panen Padi Berbasis Data Cuaca',
            lecturers: [
                'supervisor_1' => $p1->id,
                'supervisor_2' => $p2->id,
                'examiner_1' => $penguji1->id,
                'examiner_2' => $penguji2->id,
            ],
            programId: $program,
            periodId: $period,
            coordinator: $koor,
            stageId: $stageId,
        );
        DB::table('assessment_submissions')->insert([
            'ta_group_id' => $baruMengajukan['groupId'],
            'stage_id' => $stageId,
            'attempt_no' => 1,
            'cycle' => 1,
            'status' => 'submitted',
            'submitted_by' => $baruMengajukan['student']->id,
            'submitted_at' => now()->subMinutes(15),
        ]);

        $this->actingAs($penguji2)
            ->get(route('m2.examination.index'))
            ->assertOk()
            ->assertSee('TAIF-91')
            ->assertSee('Penguji 2 (Anggota)')
            ->assertSee('Selasa, 12 Jan 2027 · 08.00–10.00 WIB · GD421')
            ->assertSee('Seminar Proposal · Terjadwal')
            ->assertSee('Buka ruang')
            ->assertSee(route('m2.exam-room.show', ['schedule' => $scheduleId, 'tab' => 'berkas']))
            ->assertSee('TAIF-92')
            ->assertSee('Seminar Proposal · Menunggu Pembimbing')
            ->assertSee('Menunggu jadwal')
            ->assertDontSee(route('m2.exam-room.group', ['group' => $baruMengajukan['groupId']]));
    });
});
