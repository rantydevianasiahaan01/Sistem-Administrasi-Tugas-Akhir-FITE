<?php

declare(strict_types=1);

use App\Models\AccountType;
use App\Modules\Modul2\Features\Progress\Services\BaafDashboardService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Features\Modul1\Support\Seed;
use Tests\TestCase;

// Dashboard BAAF / Ringkasan Asesmen (Figma B04) pada PostgreSQL asli; setiap tes di-rollback.
uses(TestCase::class, DatabaseTransactions::class);

beforeEach(function (): void {
    $this->withoutVite();
});

/**
 * Kelompok dengan pengajuan Seminar Proposal; bila $publish, jadwalnya sudah terbit di ruang tertentu.
 *
 * @return array{groupCode: string, submissionId: int}
 */
function kelompokDashboardBaaf(string $code, string $submissionStatus, ?array $schedule = null): array
{
    $program = Seed::program('X'.Str::upper(Str::random(8)));
    $period = Seed::period($program);
    $coordinator = Seed::user(AccountType::Coordinator, $program);
    $student = Seed::user(AccountType::Student, $program);
    $groupId = Seed::group($program, $period, $coordinator->id, ['version' => 1], $code);
    $stageId = Seed::stage($program, $period, 'Seminar Proposal');

    $submissionId = (int) DB::table('assessment_submissions')->insertGetId([
        'ta_group_id' => $groupId, 'stage_id' => $stageId, 'attempt_no' => 1, 'cycle' => 1,
        'status' => $submissionStatus, 'submitted_by' => $student->id, 'submitted_at' => now()->subDays(5),
    ]);

    if ($schedule !== null) {
        $roomId = (int) DB::table('rooms')->insertGetId([
            'name' => $schedule['room'], 'location' => 'Gedung FITE', 'capacity' => 30, 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $published = $schedule['status'] === 'published';

        DB::table('assessment_schedules')->insert([
            'assessment_submission_id' => $submissionId,
            'exam_date' => $schedule['date'], 'start_time' => $schedule['start'], 'end_time' => $schedule['end'],
            'time_set_by' => $coordinator->id, 'time_set_at' => now()->subDays(3),
            'room_id' => $published ? $roomId : null,
            'venue_set_by' => $published ? $coordinator->id : null, 'venue_set_at' => $published ? now()->subDays(2) : null,
            'status' => $schedule['status'],
            'published_by' => $published ? $coordinator->id : null, 'published_at' => $published ? now()->subDay() : null,
        ]);
    }

    return ['groupCode' => $code, 'submissionId' => $submissionId];
}

describe('otorisasi route m2.overview', function () {
    it('mengalihkan tamu ke halaman login', function () {
        $this->get(route('m2.overview'))->assertRedirect('/login');
    });

    it('menampilkan Dashboard BAAF hanya untuk akun BAAF', function () {
        $baaf = Seed::user(AccountType::Baaf);

        $this->actingAs($baaf)->get(route('m2.overview'))
            ->assertOk()
            ->assertSee('Dashboard BAAF')
            ->assertSee('Ruang & tautan Zoom, verifikasi artefak, dan penerbitan surat seluruh prodi FITE. Berkas pengajuan seminar/sidang tidak diverifikasi BAAF.');
    });

    it('tidak menampilkan Dashboard BAAF untuk Koordinator TA', function () {
        $program = Seed::program('Y'.Str::upper(Str::random(8)));
        $koordinator = Seed::user(AccountType::Coordinator, $program);

        $this->actingAs($koordinator)->get(route('m2.overview'))
            ->assertDontSee('Dashboard BAAF')
            ->assertDontSee('Jadwal seminar/sidang terbit');
    });
});

describe('KPI dan tabel Jadwal seminar/sidang terbit', function () {
    it('menampilkan 3 kartu KPI dan tabel jadwal dengan kolom Waktu dan Kegiatan', function () {
        $this->actingAs(Seed::user(AccountType::Baaf))->get(route('m2.overview'))
            ->assertOk()
            ->assertSee('Kelompok siap dijadwalkan')
            ->assertSee('Artefak menunggu verifikasi')
            ->assertSee('Surat siap diterbitkan')
            ->assertSee('Jadwal seminar/sidang terbit')
            ->assertSee('Waktu')
            ->assertSee('Kegiatan')
            ->assertSee('Hari ini:');
    });

    it('menghitung kelompok siap dijadwalkan dan menampilkan jadwal yang sudah terbit', function () {
        $service = app(BaafDashboardService::class);
        $before = $service->kpis()['readyToSchedule'];

        kelompokDashboardBaaf('TAIF-91', 'ready_to_schedule');
        kelompokDashboardBaaf('TAIF-92', 'scheduled', ['status' => 'drafted', 'room' => 'GD999', 'date' => '2027-01-10', 'start' => '08:00', 'end' => '10:00']);
        kelompokDashboardBaaf('TAIF-93', 'scheduled', ['status' => 'published', 'room' => 'GD421X', 'date' => '2027-01-12', 'start' => '08:00', 'end' => '10:00']);
        kelompokDashboardBaaf('TAIF-94', 'rejected');

        // TAIF-91 (siap) dan TAIF-92 (jadwal belum terbit) dihitung; TAIF-93 sudah terbit, TAIF-94 ditolak.
        expect($service->kpis()['readyToSchedule'])->toBe($before + 2);

        $this->actingAs(Seed::user(AccountType::Baaf))->get(route('m2.overview'))
            ->assertOk()
            ->assertSee('Selasa, 12 Jan 2027 · 08.00–10.00 WIB · GD421X')
            ->assertSee('TAIF-93 · Seminar Proposal')
            ->assertDontSee('TAIF-92 · Seminar Proposal');
    });

    it('menghitung artefak berstatus uploaded sebagai menunggu verifikasi', function () {
        $service = app(BaafDashboardService::class);

        expect($service->kpis())->toHaveKeys(['readyToSchedule', 'artifactsPending', 'lettersReady'])
            ->and($service->kpis()['artifactsPending'])->toBe(DB::table('final_artifacts')->where('status', 'uploaded')->count());
    });

    it('memformat waktu jadwal dengan ruang, atau Daring bila hanya ada tautan', function () {
        $service = app(BaafDashboardService::class);

        expect($service->formatWaktu('2027-01-11', '10:00:00', '12:00:00', 'GD422', null))
            ->toBe('Senin, 11 Jan 2027 · 10.00–12.00 WIB · GD422')
            ->and($service->formatWaktu('2027-01-11', '08:00', null, null, 'https://zoom.us/j/1'))
            ->toBe('Senin, 11 Jan 2027 · 08.00 WIB · Daring (Zoom)');
    });
});

describe('mode simulasi browser', function () {
    it('?simulasi=contoh menampilkan tanggal simulasi dan 3 jadwal contoh seperti Figma', function () {
        $this->actingAs(Seed::user(AccountType::Baaf))->get(route('m2.overview', ['simulasi' => 'contoh']))
            ->assertOk()
            ->assertSee('Hari ini (simulasi):')
            ->assertSee('Senin, 4 Januari 2027')
            ->assertSeeInOrder([
                'Selasa, 12 Jan 2027 · 08.00–10.00 WIB · GD421', 'TAIF-7 · Seminar Proposal',
                'Senin, 11 Jan 2027 · 10.00–12.00 WIB · GD422', 'TAIF-8 · Seminar Proposal',
                'Senin, 11 Jan 2027 · 08.00–10.00 WIB · GD421', 'TAIF-11 · Seminar Proposal',
            ])
            ->assertDontSee('Belum ada jadwal seminar/sidang yang terbit.');
    });

    it('?simulasi=kosong menampilkan empty state jadwal dan KPI nol', function () {
        $this->actingAs(Seed::user(AccountType::Baaf))->get(route('m2.overview', ['simulasi' => 'kosong']))
            ->assertOk()
            ->assertSee('Hari ini (simulasi):')
            ->assertSee('Belum ada jadwal seminar/sidang yang terbit.')
            ->assertDontSee('TAIF-7 · Seminar Proposal')
            ->assertViewHas('kpis', ['readyToSchedule' => 0, 'artifactsPending' => 0, 'lettersReady' => 0]);
    });
});
