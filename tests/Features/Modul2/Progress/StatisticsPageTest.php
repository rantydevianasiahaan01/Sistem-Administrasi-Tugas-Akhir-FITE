<?php

declare(strict_types=1);

use App\Models\AccountType;
use App\Modules\Modul2\Features\Progress\Livewire\StatisticsPage;
use App\Modules\Modul2\Features\Progress\Services\StatisticsService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Features\Modul1\Support\Seed;
use Tests\TestCase;

// F12.6: statistik lintas prodi dan periode Koordinator TA (PostgreSQL asli; setiap tes di-rollback).
uses(TestCase::class, DatabaseTransactions::class);

beforeEach(function (): void {
    $this->withoutVite();
});

/** Prodi dengan periode bernama $nama (selesai bila $selesai) beserta Koordinator dan dosen. */
function prodiStatistik(string $nama, bool $selesai = false): array
{
    $programId = Seed::program('T'.random_int(10000, 99999));
    $periodId = Seed::period($programId, $selesai ? 'inactive' : 'active', $selesai ? '2024-08-17' : '2026-08-17');
    DB::table('academic_periods')->where('id', $periodId)->update(['name' => $nama, 'end_date' => $selesai ? '2025-07-31' : '2099-07-31']);

    return ['programId' => $programId, 'periodId' => $periodId, 'koordinator' => Seed::user(AccountType::Coordinator, $programId), 'dosen' => Seed::user(AccountType::Lecturer, $programId)];
}

/** Kelompok resmi; $pembimbing = dosen Pembimbing 1, $status = status pengajuan terakhir (null = belum mengajukan). */
function kelompokStatistik(array $p, string $code, bool $pembimbing = true, ?string $status = null): int
{
    $groupId = Seed::group($p['programId'], $p['periodId'], $p['koordinator']->id, ['version' => 1], $code);
    if ($pembimbing) {
        DB::table('group_lecturers')->insert([
            'ta_group_id' => $groupId, 'lecturer_id' => $p['dosen']->id, 'role' => 'supervisor_1', 'assigned_by' => $p['koordinator']->id,
            'assigned_at' => now(), 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }
    if ($status !== null) {
        DB::table('assessment_submissions')->insert([
            'ta_group_id' => $groupId, 'stage_id' => Seed::stage($p['programId'], $p['periodId'], 'Tahap '.$code, (int) substr($code, 5)),
            'attempt_no' => 1, 'cycle' => 1, 'status' => $status, 'submitted_by' => $p['koordinator']->id, 'submitted_at' => now(),
            'completed_at' => $status === 'completed' ? now() : null,
        ]);
    }

    return $groupId;
}

/** SKL terbit untuk satu mahasiswa kelompok pada tanggal $tanggal. */
function sklTerbit(array $p, int $groupId, string $tanggal): void
{
    $mahasiswa = Seed::user(AccountType::Student, $p['programId']);
    $gradeId = (int) DB::table('final_grades')->insertGetId([
        'ta_group_id' => $groupId, 'student_id' => $mahasiswa->id, 'academic_period_id' => $p['periodId'], 'phase' => 'ta_2',
        'final_score' => 85, 'letter' => 'A', 'status' => 'published', 'finalized_at' => now(), 'published_at' => now(),
        'created_at' => now(), 'updated_at' => now(),
    ]);
    $fileId = (int) DB::table('files')->insertGetId([
        'original_name' => 'SKL.pdf', 'stored_name' => 'skl.pdf', 'path' => 'uji/skl.pdf', 'mime_type' => 'application/pdf', 'size' => 1,
        'checksum_sha256' => str_repeat('a', 64), 'uploaded_by' => $p['koordinator']->id, 'uploaded_at' => now(),
        'created_at' => now(), 'updated_at' => now(),
    ]);
    DB::table('graduation_letters')->insert([
        'ta_group_id' => $groupId, 'student_id' => $mahasiswa->id, 'type' => 'skl', 'letter_number' => 'SKL-UJI-'.$groupId,
        'file_id' => $fileId, 'final_grade_id' => $gradeId, 'is_yudisium_ready' => true, 'issued_by' => $p['koordinator']->id,
        'issued_on' => $tanggal, 'created_at' => now(), 'updated_at' => now(),
    ]);
}

it('menghitung kelompok, terjadwal/selesai, lulus, dan perlu perhatian per prodi pada satu periode (AC-F12.6-01)', function () {
    $p = prodiStatistik('2097/2098');
    kelompokStatistik($p, 'TAIF-1', status: 'scheduled');
    kelompokStatistik($p, 'TAIF-2', status: 'completed');
    kelompokStatistik($p, 'TAIF-3', pembimbing: false);
    kelompokStatistik($p, 'TAIF-4');

    $baris = collect(app(StatisticsService::class)->crossProgram('2097/2098'))->firstWhere('code', DB::table('study_programs')->where('id', $p['programId'])->value('code'));

    expect($baris)->toMatchArray(['total' => 4, 'progressed' => 2, 'graduated' => 0, 'attention' => 1]);
});

it('menghitung lulus tepat waktu per periode dan menandai periode berjalan (AC-F12.6-01)', function () {
    $lalu = prodiStatistik('2024/2025', selesai: true);
    $tepat = kelompokStatistik($lalu, 'TAIF-1', status: 'completed');
    $telat = kelompokStatistik($lalu, 'TAIF-2', status: 'completed');
    kelompokStatistik($lalu, 'TAIF-3');
    kelompokStatistik($lalu, 'TAIF-4');
    sklTerbit($lalu, $tepat, '2025-07-01');
    sklTerbit($lalu, $telat, '2025-09-01');

    $berjalan = Seed::period($lalu['programId']);
    DB::table('academic_periods')->where('id', $berjalan)->update(['name' => '2026/2027']);

    $rows = collect(app(StatisticsService::class)->crossPeriod($lalu['programId']))->keyBy('period');

    expect($rows['2024/2025'])->toMatchArray(['total' => 4, 'onTime' => 1, 'percent' => 25, 'running' => false])
        ->and($rows['2026/2027']['running'])->toBeTrue();
});

it('memperbarui statistik saat filter periode atau prodi diubah (AC-F12.6-02)', function () {
    $a = prodiStatistik('2097/2098');
    kelompokStatistik($a, 'TAIF-1', status: 'scheduled');
    $b = prodiStatistik('2096/2097');
    $kodeB = DB::table('study_programs')->where('id', $b['programId'])->value('code');

    Livewire::actingAs($a['koordinator'])->test(StatisticsPage::class)
        ->assertSet('periode', '2097/2098')
        ->assertSee('Lintas prodi · 2097/2098')
        ->assertSee('1/1 terjadwal/selesai')
        ->set('periode', '2096/2097')
        ->assertSee('Lintas prodi · 2096/2097')
        ->set('prodi', $b['programId'])
        ->assertSee('Lintas periode · '.$kodeB)
        ->assertSee('Berjalan');
});

it('menampilkan keterangan data kosong dan hanya untuk Koordinator (AC-F12.6-03)', function () {
    $p = prodiStatistik('2095/2096');

    Livewire::actingAs($p['koordinator'])->test(StatisticsPage::class)
        ->assertSee('Belum ada data kelompok pada periode 2095/2096');

    $this->actingAs($p['koordinator'])->get(route('m2.reports'))->assertOk()->assertSee('Monitoring &amp; Statistik', false)->assertDontSee('Data contoh untuk demonstrasi');
    $this->actingAs($p['dosen'])->get(route('m2.reports'))->assertForbidden();
});
