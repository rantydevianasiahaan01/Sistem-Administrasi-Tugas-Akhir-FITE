<?php

declare(strict_types=1);

use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul2\Features\Assessment\Data\ScoreLockStatus;
use App\Modules\Modul2\Features\Assessment\Livewire\ExamRoomPage;
use App\Modules\Modul2\Features\Assessment\Models\ScoreItem;
use App\Modules\Modul2\Features\Assessment\Models\ScoreSheet;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\Features\Modul1\Support\Seed;
use Tests\Features\Modul2\Support\RuangUjian;
use Tests\TestCase;

// PostgreSQL asli (skema dari schema/); RefreshDatabase diblokir, jadi pakai DatabaseTransactions.
uses(TestCase::class, DatabaseTransactions::class);

/**
 * Ruang Sidang TA-I dengan rubrik penguji (A 40, B1 5, B2 5, C 50; porsi Penguji 1 = 35) dan dua mahasiswa.
 *
 * @return array{r: array, items: list<int>, students: list<int>}
 */
function ruangRubrik(): array
{
    $r = RuangUjian::buat();
    $grup = DB::table('ta_groups')->where('id', $r['groupId'])->first();
    DB::table('stages')->where('id', $r['stageId'])->update(['name' => 'Sidang TA-I', 'phase' => 'ta_1']);

    $induk = (int) DB::table('assessment_components')->insertGetId([
        'study_program_id' => $grup->study_program_id, 'academic_period_id' => $grup->academic_period_id, 'phase' => 'ta_1',
        'parent_id' => null, 'name' => 'Nilai Sidang', 'weight' => 40, 'responsible_role' => 'examiner_1',
    ]);
    DB::table('component_assessor_shares')->insert([
        ['assessment_component_id' => $induk, 'assessor_role' => 'examiner_1', 'share' => 35],
        ['assessment_component_id' => $induk, 'assessor_role' => 'examiner_2', 'share' => 65],
    ]);

    $items = [];
    foreach ([['A · Deliverables', 40], ['B1 · Presentasi: Delivery', 5], ['B2 · Presentasi: Organization', 5], ['C · Tanya jawab', 50]] as [$nama, $bobot]) {
        $items[] = (int) DB::table('assessment_components')->insertGetId([
            'study_program_id' => $grup->study_program_id, 'academic_period_id' => $grup->academic_period_id, 'phase' => 'ta_1',
            'parent_id' => $induk, 'name' => $nama, 'weight' => $bobot, 'responsible_role' => 'examiner_1',
        ]);
    }

    $mahasiswa = [$r['student']->id];
    $kedua = Seed::user(AccountType::Student, null);
    foreach ([$r['student']->id, $kedua->id] as $id) {
        DB::table('group_members')->insert([
            'ta_group_id' => $r['groupId'], 'student_id' => $id,
            'ta_registration_id' => Seed::registration($id, (int) $grup->academic_period_id, [], 'eligible'),
            'is_active' => true, 'joined_at' => now(),
        ]);
    }

    // Tab Pelaksanaan & penilaian baru terbuka setelah Ketua Sidang mengunggah daftar hadir.
    $berkas = (int) DB::table('files')->insertGetId([
        'original_name' => 'hadir.pdf', 'stored_name' => 'hadir.pdf', 'path' => 'hadir.pdf', 'mime_type' => 'application/pdf',
        'size' => 10, 'checksum_sha256' => str_repeat('b', 64), 'uploaded_by' => $r['lecturers']['supervisor_1'], 'uploaded_at' => now(),
    ]);
    DB::table('attendance_sheets')->insert([
        'assessment_schedule_id' => $r['scheduleId'], 'version' => 1, 'file_id' => $berkas,
        'uploaded_by' => $r['lecturers']['supervisor_1'], 'uploaded_at' => now(),
    ]);

    return ['r' => $r, 'items' => $items, 'students' => [$r['student']->id, $kedua->id]];
}

function halamanNilai(array $ruang, string $peran = 'examiner_1'): Testable
{
    test()->actingAs(User::query()->findOrFail($ruang['r']['lecturers'][$peran]));

    return Livewire::test(ExamRoomPage::class, ['scheduleId' => $ruang['r']['scheduleId']])->call('pilihTab', 'pelaksanaan');
}

function isiNilai(Testable $halaman, array $ruang, float $nilai = 80): Testable
{
    foreach ($ruang['students'] as $mahasiswa) {
        foreach ($ruang['items'] as $butir) {
            $halaman->set("nilai.{$mahasiswa}.{$butir}", $nilai)->set("fakta.{$mahasiswa}.{$butir}", 'Bukti pengamatan.');
        }
    }

    return $halaman;
}

beforeEach(function (): void {
    Storage::fake(config('modul1.files.disk', 'local'));
    $this->withoutVite();
});

it('menampilkan form rubrik penguji dengan butir, mahasiswa, dan bobot Anda', function (): void {
    $ruang = ruangRubrik();

    halamanNilai($ruang)
        ->assertSee('Form penilaian rubrik')
        ->assertSee('A · Deliverables')
        ->assertSee('C · Tanya jawab')
        ->assertSee('bobot Anda sebagai Penguji 1 (Ketua Penguji) 35%', false)
        ->assertSee('Kirim &amp; kunci nilai', false);
});

it('tidak menampilkan form rubrik untuk pembimbing maupun tahap seminar', function (): void {
    $ruang = ruangRubrik();

    halamanNilai($ruang, 'supervisor_1')->assertDontSee('Form penilaian rubrik');

    DB::table('stages')->where('id', $ruang['r']['stageId'])->update(['name' => 'Seminar Hasil']);
    halamanNilai($ruang)->assertDontSee('Form penilaian rubrik');
});

it('menghitung nilai sidang berbobot per mahasiswa secara langsung', function (): void {
    $ruang = ruangRubrik();
    $halaman = halamanNilai($ruang);
    [$a, $b1, $b2, $c] = $ruang['items'];
    $mhs = $ruang['students'][0];

    foreach ([[$a, 82], [$b1, 80], [$b2, 80], [$c, 80]] as [$butir, $nilai]) {
        $halaman->set("nilai.{$mhs}.{$butir}", $nilai);
    }

    // 82×40% + 80×5% + 80×5% + 80×50% = 80,80
    $halaman->assertSee('80,80');
});

it('mengirim dan mengunci nilai serta fakta semua mahasiswa', function (): void {
    $ruang = ruangRubrik();

    isiNilai(halamanNilai($ruang), $ruang, 80)->call('kirimNilai')->assertHasNoErrors()->assertSee('terkunci');

    $lembar = ScoreSheet::query()->where('assessment_schedule_id', $ruang['r']['scheduleId'])->get();
    expect($lembar)->toHaveCount(2)
        ->and($lembar->every(fn (ScoreSheet $s): bool => $s->status === ScoreLockStatus::Locked && $s->submitted_at !== null && $s->component === 'defense'))->toBeTrue()
        ->and($lembar->first()->assessor_id)->toBe($ruang['r']['lecturers']['examiner_1'])
        ->and($lembar->first()->assessor_role)->toBe('examiner_1')
        ->and((float) $lembar->first()->total_score)->toBe(80.0)
        ->and($lembar->first()->decision_history)->toHaveCount(1)
        ->and($lembar->first()->decision_history[0]['action'])->toBe('lock');

    expect(ScoreItem::query()->whereIn('score_sheet_id', $lembar->pluck('id'))->count())->toBe(8)
        ->and(ScoreItem::query()->where('evidence', 'Bukti pengamatan.')->count())->toBe(8);
});

it('menolak kiriman bila ada nilai kosong, di luar rentang, atau fakta kosong', function (): void {
    $ruang = ruangRubrik();
    [$a] = $ruang['items'];
    $mhs = $ruang['students'][0];

    isiNilai(halamanNilai($ruang), $ruang)
        ->set("nilai.{$mhs}.{$a}", 120)
        ->set("fakta.{$mhs}.{$ruang['items'][1]}", '   ')
        ->call('kirimNilai')
        ->assertHasErrors(["nilai.{$mhs}.{$a}", "fakta.{$mhs}.{$ruang['items'][1]}"]);

    expect(ScoreSheet::query()->where('assessment_schedule_id', $ruang['r']['scheduleId'])->count())->toBe(0);
});

it('tidak mengubah nilai yang sudah terkunci dan menolak kirim ulang', function (): void {
    $ruang = ruangRubrik();
    isiNilai(halamanNilai($ruang), $ruang, 80)->call('kirimNilai');

    $ulang = halamanNilai($ruang)->assertDontSee('wire:click="kirimNilai"', false);
    isiNilai($ulang, $ruang, 50)->call('kirimNilai');

    expect((float) ScoreSheet::query()->where('assessment_schedule_id', $ruang['r']['scheduleId'])->first()->total_score)->toBe(80.0);
});

it('menyimpan nilai tiap penguji terpisah', function (): void {
    $ruang = ruangRubrik();
    isiNilai(halamanNilai($ruang, 'examiner_1'), $ruang, 80)->call('kirimNilai');
    isiNilai(halamanNilai($ruang, 'examiner_2'), $ruang, 70)->call('kirimNilai');

    expect(ScoreSheet::query()->where('assessment_schedule_id', $ruang['r']['scheduleId'])->count())->toBe(4)
        ->and(ScoreSheet::query()->where('assessor_id', $ruang['r']['lecturers']['examiner_2'])->first()->assessor_role)->toBe('examiner_2')
        ->and((float) ScoreSheet::query()->where('assessor_id', $ruang['r']['lecturers']['examiner_2'])->first()->total_score)->toBe(70.0);
});

it('menolak pembimbing mengirim nilai rubrik penguji', function (): void {
    $ruang = ruangRubrik();

    halamanNilai($ruang, 'supervisor_1')->call('kirimNilai')->assertForbidden();

    expect(ScoreSheet::query()->where('assessment_schedule_id', $ruang['r']['scheduleId'])->count())->toBe(0);
});

it('menolak kiriman setelah sidang ditutup oleh keputusan', function (): void {
    $ruang = ruangRubrik();
    $berkas = (int) DB::table('files')->insertGetId([
        'original_name' => 'ba.pdf', 'stored_name' => 'ba.pdf', 'path' => 'ba.pdf', 'mime_type' => 'application/pdf',
        'size' => 10, 'checksum_sha256' => str_repeat('a', 64), 'uploaded_by' => $ruang['r']['lecturers']['supervisor_1'], 'uploaded_at' => now(),
    ]);
    $ba = (int) DB::table('minutes_submissions')->insertGetId([
        'assessment_schedule_id' => $ruang['r']['scheduleId'], 'version' => 1, 'minutes_number' => 'BA/1', 'outcome' => 'passed_without_revision',
        'file_id' => $berkas, 'submitted_by' => $ruang['r']['lecturers']['supervisor_1'], 'submitted_at' => now(),
    ]);
    DB::table('assessment_results')->insert([
        'assessment_schedule_id' => $ruang['r']['scheduleId'], 'outcome' => 'passed_without_revision', 'minutes_number' => 'BA/1',
        'minutes_submission_id' => $ba, 'decided_by' => $ruang['r']['lecturers']['supervisor_1'], 'decided_at' => now(),
    ]);

    isiNilai(halamanNilai($ruang), $ruang)->call('kirimNilai')->assertSee('Sidang sudah ditutup');

    expect(ScoreSheet::query()->where('assessment_schedule_id', $ruang['r']['scheduleId'])->count())->toBe(0);
});
