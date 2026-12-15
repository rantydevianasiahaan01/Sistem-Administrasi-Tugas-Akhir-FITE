<?php

declare(strict_types=1);

use App\Contracts\Modul1\Configuration\GradeBand;
use App\Modules\Modul2\Features\FinalGrades\Data\PhaseCode;
use App\Modules\Modul2\Features\FinalGrades\Services\FinalGradeWorkspace;
use App\Modules\Modul2\Features\FinalGrades\Services\GradeConverterService;
use Database\Seeders\Modul2NilaiBatasLulusDemoSeeder;
use Database\Seeders\Modul2NilaiBatasLulusResetSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Features\Modul2\Support\RevisiKelompok;
use Tests\TestCase;

// DEF-BB-006: status lulus fase mengikuti penanda "Huruf minimum lulus" pada skala nilai prodi (grade_scales),
// sehingga memindahkannya dari C ke BC lewat halaman Skala Nilai cukup untuk menyelaraskan dengan PRD v3.
uses(TestCase::class, DatabaseTransactions::class);

beforeEach(function (): void {
    Storage::fake(config('modul1.files.disk', 'local'));
    $this->k = RevisiKelompok::buat();
    $this->grup = DB::table('ta_groups')->where('id', $this->k['groupId'])->first(['study_program_id', 'academic_period_id']);

    // Skala S1IF seperti templat Modul 1: batas lulus di C.
    DB::table('grade_scales')->where('study_program_id', $this->grup->study_program_id)->where('academic_period_id', $this->grup->academic_period_id)->delete();
    foreach ([['A', 4.0, 79.5, 100], ['AB', 3.5, 72, 79.49], ['B', 3.0, 64.5, 71.99], ['BC', 2.5, 57, 64.49], ['C', 2.0, 49.5, 56.99], ['D', 1.0, 34, 49.49], ['E', 0.0, 0, 33.99]] as [$huruf, $bobot, $min, $max]) {
        DB::table('grade_scales')->insert([
            'study_program_id' => $this->grup->study_program_id, 'academic_period_id' => $this->grup->academic_period_id,
            'letter' => $huruf, 'grade_point' => $bobot, 'min_score' => $min, 'max_score' => $max,
            'is_min_pass' => $huruf === 'C', 'is_max_extra_window' => $huruf === 'C', 'created_at' => now(), 'updated_at' => now(),
        ]);
    }
});

/** Sama dengan "Simpan semua" pada halaman Skala Nilai setelah Huruf minimum lulus diganti. */
function batasLulus(object $grup, string $huruf): void
{
    DB::table('grade_scales')->where('study_program_id', $grup->study_program_id)->where('academic_period_id', $grup->academic_period_id)
        ->update(['is_min_pass' => DB::raw("letter = '{$huruf}'")]);
}

/** @return list<GradeBand> */
function skalaTabel(object $grup): array
{
    return DB::table('grade_scales')->where('study_program_id', $grup->study_program_id)->where('academic_period_id', $grup->academic_period_id)
        ->orderByDesc('min_score')->get()
        ->map(fn ($b) => new GradeBand((string) $b->letter, (float) $b->grade_point, (float) $b->min_score, (float) $b->max_score, (bool) $b->is_min_pass, (bool) $b->is_max_extra_window))->all();
}

/** Status lulus pada kartu nilai terbit mahasiswa (halaman "Nilai"). */
function lulusKartu(array $k, object $grup, string $huruf, float $skor): ?bool
{
    DB::table('final_grades')->where('student_id', $k['student']->id)->delete();
    DB::table('final_grades')->insert([
        'ta_group_id' => $k['groupId'], 'student_id' => $k['student']->id, 'academic_period_id' => $grup->academic_period_id, 'phase' => 'ta_1',
        'final_score' => $skor, 'letter' => $huruf, 'status' => 'published', 'finalized_at' => now(), 'published_at' => now(),
        'created_at' => now(), 'updated_at' => now(),
    ]);

    return app(FinalGradeWorkspace::class)->publishedFor($k['student']->id)[0]['passed'];
}

it('dengan batas lulus di C, huruf C dinyatakan lulus (kondisi yang dilaporkan SQA)', function (): void {
    expect(app(GradeConverterService::class)->convert(56.0, skalaTabel($this->grup))->isPassed)->toBeTrue()
        ->and(lulusKartu($this->k, $this->grup, 'C', 56.0))->toBeTrue();
});

it('setelah batas lulus dipindah ke BC, huruf C tidak lulus dan BC ke atas lulus, tanpa perubahan kode', function (): void {
    batasLulus($this->grup, 'BC');
    $skala = skalaTabel($this->grup);
    $konversi = app(GradeConverterService::class);

    expect($konversi->convert(56.0, $skala)->letter)->toBe('C')
        ->and($konversi->convert(56.0, $skala)->isPassed)->toBeFalse()
        ->and($konversi->convert(57.0, $skala)->isPassed)->toBeTrue()
        ->and($konversi->convert(80.0, $skala)->isPassed)->toBeTrue()
        // Kelompok yang sudah ada ikut berubah: kartu nilai membaca grade_scales langsung.
        ->and(lulusKartu($this->k, $this->grup, 'C', 56.0))->toBeFalse()
        ->and(lulusKartu($this->k, $this->grup, 'BC', 60.0))->toBeTrue();
});

it('penanda jendela Tambahan tetap di C dan tidak ikut berubah', function (): void {
    batasLulus($this->grup, 'BC');

    expect(DB::table('grade_scales')->where('study_program_id', $this->grup->study_program_id)->where('academic_period_id', $this->grup->academic_period_id)
        ->where('is_max_extra_window', true)->pluck('letter')->all())->toBe(['C']);
});

it('seeder contoh membuat kelompok di atas, tepat di, dan di bawah batas lulus, tanpa menimpa nilai yang ada, dan dapat dibatalkan', function (): void {
    batasLulus($this->grup, 'BC');
    $kode = 'TAIF-SEED-'.random_int(1000, 9999);
    DB::table('ta_groups')->where('id', $this->k['groupId'])->update(['official_code' => $kode]);
    $anggota = DB::table('group_members')->where('ta_group_id', $this->k['groupId'])->pluck('student_id')->all();
    DB::table('final_grades')->whereIn('student_id', $anggota)->delete();

    // Nilai yang sudah ada pada TA-I tidak boleh ditimpa.
    DB::table('final_grades')->insert([
        'ta_group_id' => $this->k['groupId'], 'student_id' => $anggota[0], 'academic_period_id' => $this->grup->academic_period_id, 'phase' => 'ta_1',
        'final_score' => 90, 'letter' => 'A', 'status' => 'published', 'finalized_at' => now(), 'published_at' => now(), 'created_at' => now(), 'updated_at' => now(),
    ]);

    $lulusTa2 = function (string $huruf) use ($kode, $anggota): array {
        (new Modul2NilaiBatasLulusDemoSeeder)->run([$kode => $huruf]);
        $kartu = collect(app(FinalGradeWorkspace::class)->publishedFor($anggota[0]))->firstWhere('phase', PhaseCode::Ta2);

        return [$kartu['letter'], $kartu['passed']];
    };

    // Dijalankan berulang dengan huruf berbeda: baris buatan seeder diganti, bukan menumpuk.
    expect($lulusTa2('B'))->toBe(['B', true])
        ->and($lulusTa2('BC'))->toBe(['BC', true])
        ->and($lulusTa2('C'))->toBe(['C', false]);

    $ta1Lama = DB::table('final_grades')->where('student_id', $anggota[0])->where('phase', 'ta_1')->first(['letter', 'final_score']);
    expect($ta1Lama->letter)->toBe('A')
        ->and(DB::table('final_grades')->whereIn('student_id', $anggota)->where('phase', 'ta_2')->count())->toBe(count($anggota));

    // Kegiatan asesmen dilengkapi (satu hasil per tahap aktif) dan tidak menumpuk saat dijalankan ulang.
    $tahap = DB::table('stages')->where('study_program_id', $this->grup->study_program_id)->where('academic_period_id', $this->grup->academic_period_id)
        ->where('is_active', true)->whereNull('parent_stage_id')->whereRaw('lower(name) <> ?', ['artefak akhir'])->count();
    $hasil = fn (): int => DB::table('assessment_results as r')->join('assessment_schedules as s', 's.id', '=', 'r.assessment_schedule_id')
        ->join('assessment_submissions as a', 'a.id', '=', 's.assessment_submission_id')->where('a.ta_group_id', $this->k['groupId'])->count();
    expect($hasil())->toBeLessThanOrEqual($tahap);

    (new Modul2NilaiBatasLulusResetSeeder)->run();

    expect(DB::table('score_sheets')->whereRaw('decision_history::text like ?', ['%'.Modul2NilaiBatasLulusDemoSeeder::MARKER.'%'])->count())->toBe(0)
        ->and(DB::table('files')->where('original_name', 'like', Modul2NilaiBatasLulusDemoSeeder::MINUTES_PREFIX.'%')->count())->toBe(0)
        ->and(DB::table('administration_scores')->where('note', Modul2NilaiBatasLulusDemoSeeder::MARKER)->count())->toBe(0);
    expect(DB::table('final_grades')->whereIn('student_id', $anggota)->count())->toBe(1)
        ->and(DB::table('final_grades')->where('student_id', $anggota[0])->where('phase', 'ta_1')->value('letter'))->toBe('A');
});
