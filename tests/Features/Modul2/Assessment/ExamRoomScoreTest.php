<?php

declare(strict_types=1);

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
use Tests\Features\Modul2\Support\RuangRubrik;
use Tests\TestCase;

// PostgreSQL asli (skema dari schema/); RefreshDatabase diblokir, jadi pakai DatabaseTransactions.
uses(TestCase::class, DatabaseTransactions::class);

/** @return array{r: array, items: list<int>, itemsNb: list<int>, students: list<int>} */
function ruangRubrik(): array
{
    return RuangRubrik::buat();
}

function halamanNilai(array $ruang, string $peran = 'examiner_1'): Testable
{
    test()->actingAs(User::query()->findOrFail($ruang['r']['lecturers'][$peran]));

    return Livewire::test(ExamRoomPage::class, ['scheduleId' => $ruang['r']['scheduleId']])->call('pilihTab', 'pelaksanaan');
}

function isiNilai(Testable $halaman, array $ruang, float $nilai = 80, bool $denganNb = false): Testable
{
    foreach ($ruang['students'] as $mahasiswa) {
        foreach ($denganNb ? [...$ruang['items'], ...$ruang['itemsNb']] : $ruang['items'] as $butir) {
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

it('tidak menampilkan form rubrik pada tahap seminar', function (): void {
    $ruang = ruangRubrik();

    DB::table('stages')->where('id', $ruang['r']['stageId'])->update(['name' => 'Seminar Hasil']);

    halamanNilai($ruang)->assertDontSee('Form penilaian rubrik');
    halamanNilai($ruang, 'supervisor_1')->assertDontSee('Form penilaian rubrik')->assertDontSee('Data proses pembimbingan');
});

it('menampilkan dua bagian rubrik NS dan NB untuk pembimbing, tidak untuk penguji', function (): void {
    $ruang = ruangRubrik();

    halamanNilai($ruang, 'supervisor_2')
        ->assertSee('Sidang TA-I (NS)')
        ->assertSee('Bimbingan TA-I (NB)')
        ->assertSee('C2 · Penguasaan skill')
        ->assertSee('bobot Anda sebagai Pembimbing 2 15%', false)
        ->assertSee('bobot Anda sebagai Pembimbing 2 50%', false);

    halamanNilai($ruang)->assertSee('Sidang TA-I (NS)')->assertDontSee('Bimbingan TA-I (NB)')->assertDontSee('Data proses pembimbingan');
});

it('menampilkan data proses pembimbingan dari Modul 1 untuk pembimbing', function (): void {
    $ruang = ruangRubrik();
    $grup = DB::table('ta_groups')->where('id', $ruang['r']['groupId'])->first();
    $dosen = $ruang['r']['lecturers']['supervisor_1'];
    DB::table('program_configurations')->updateOrInsert(
        ['study_program_id' => $grup->study_program_id, 'academic_period_id' => $grup->academic_period_id],
        ['parameters' => json_encode(['min_guidance' => ['count' => 10, 'per' => 'semester']]), 'version' => 1],
    );
    $berkas = (int) DB::table('files')->insertGetId([
        'original_name' => 'mom.pdf', 'stored_name' => 'mom.pdf', 'path' => 'mom.pdf', 'mime_type' => 'application/pdf',
        'size' => 10, 'checksum_sha256' => str_repeat('c', 64), 'uploaded_by' => $dosen, 'uploaded_at' => now(),
    ]);

    foreach ([1, 2] as $minggu) {
        $jadwal = (int) DB::table('guidance_schedules')->insertGetId([
            'ta_group_id' => $ruang['r']['groupId'], 'requested_by' => $ruang['students'][0], 'lecturer_id' => $dosen,
            'scheduled_at' => now()->subWeeks($minggu), 'mode' => 'online', 'location_or_link' => 'https://meet.example.test', 'agenda' => 'Bimbingan', 'status' => 'confirmed',
        ]);
        $mom = (int) DB::table('minutes_of_meetings')->insertGetId([
            'ta_group_id' => $ruang['r']['groupId'], 'guidance_schedule_id' => $jadwal, 'week_number' => $minggu, 'sequence_number' => 1,
            'meeting_date' => now()->subWeeks($minggu)->toDateString(), 'start_time' => '09:00', 'end_time' => '10:00', 'place_mode' => 'Daring',
            'file_id' => $berkas, 'status' => 'approved', 'submitted_by' => $ruang['students'][0], 'approved_by' => $dosen, 'approved_at' => now(),
        ]);
        DB::table('mom_attendances')->insert(['mom_id' => $mom, 'user_id' => $ruang['students'][0], 'participant_type' => 'member', 'attendance_status' => 'present']);
        DB::table('mom_attendances')->insert(['mom_id' => $mom, 'user_id' => $ruang['students'][1], 'participant_type' => 'member', 'attendance_status' => $minggu === 1 ? 'present' : 'absent']);
    }
    DB::table('weekly_activity_reports')->insert([
        'ta_group_id' => $ruang['r']['groupId'], 'week_number' => 1, 'period_start' => now()->subWeek()->toDateString(),
        'period_end' => now()->subDay()->toDateString(), 'file_id' => $berkas, 'status' => 'approved',
        'submitted_by' => $ruang['students'][0], 'submitted_at' => now(), 'created_at' => now(), 'updated_at' => now(),
    ]);

    halamanNilai($ruang, 'supervisor_1')
        ->assertSee('Data proses pembimbingan dari Modul 1')
        ->assertSee('2/10')->assertSee('1/10')->assertSee('LA mingguan tervalidasi')->assertDontSee('LA MoM');
});

it('mengirim nilai sidang dan bimbingan pembimbing sebagai dua jenis lembar terkunci', function (): void {
    $ruang = ruangRubrik();

    isiNilai(halamanNilai($ruang, 'supervisor_1'), $ruang, 80, true)->call('kirimNilai')->assertHasNoErrors();

    $lembar = ScoreSheet::query()->where('assessor_id', $ruang['r']['lecturers']['supervisor_1'])->get();
    expect($lembar)->toHaveCount(4)
        ->and($lembar->where('component', 'defense'))->toHaveCount(2)
        ->and($lembar->where('component', 'supervision'))->toHaveCount(2)
        ->and($lembar->every(fn (ScoreSheet $s): bool => $s->status === ScoreLockStatus::Locked && $s->assessor_role === 'supervisor_1'))->toBeTrue()
        ->and((float) $lembar->firstWhere('component', 'supervision')->total_score)->toBe(80.0)
        ->and(ScoreItem::query()->whereIn('score_sheet_id', $lembar->pluck('id'))->count())->toBe(18);
});

it('menolak kiriman pembimbing bila butir bimbingan belum diisi', function (): void {
    $ruang = ruangRubrik();

    isiNilai(halamanNilai($ruang, 'supervisor_1'), $ruang)->call('kirimNilai')->assertHasErrors();

    expect(ScoreSheet::query()->where('assessor_id', $ruang['r']['lecturers']['supervisor_1'])->count())->toBe(0);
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

it('mengirim nilai ke server saat pindah kolom agar total langsung dihitung ulang', function (): void {
    $ruang = ruangRubrik();
    $mhs = $ruang['students'][0];

    // Livewire 4: tanpa .live, isian hanya tersimpan di peramban dan total tidak berubah.
    halamanNilai($ruang)->assertSeeHtml("wire:model.live.blur=\"nilai.{$mhs}.{$ruang['items'][0]}\"");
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

it('menolak kiriman bila ada nilai di luar rentang', function (): void {
    $ruang = ruangRubrik();
    [$a] = $ruang['items'];
    $mhs = $ruang['students'][0];

    isiNilai(halamanNilai($ruang), $ruang)
        ->set("nilai.{$mhs}.{$a}", 120)
        ->call('kirimNilai')
        ->assertHasErrors(["nilai.{$mhs}.{$a}"]);

    expect(ScoreSheet::query()->where('assessment_schedule_id', $ruang['r']['scheduleId'])->count())->toBe(0);
});

it('temuan demo 29-30: form rubrik tanpa kolom Fakta dan tanpa Isi contoh, kiriman tanpa fakta diterima', function (): void {
    $ruang = ruangRubrik();

    halamanNilai($ruang)
        ->assertDontSeeHtml('placeholder="Fakta"')
        ->assertDontSeeHtml('wire:model.blur="fakta.')
        ->assertDontSee('Isi contoh (demo)');

    $halaman = halamanNilai($ruang);
    foreach ($ruang['students'] as $mahasiswa) {
        foreach ($ruang['items'] as $butir) {
            $halaman->set("nilai.{$mahasiswa}.{$butir}", 75);
        }
    }
    $halaman->call('kirimNilai')->assertHasNoErrors();

    $lembar = ScoreSheet::query()->where('assessment_schedule_id', $ruang['r']['scheduleId'])->pluck('id');
    expect($lembar)->toHaveCount(2)
        ->and(ScoreItem::query()->whereIn('score_sheet_id', $lembar)->whereNotNull('evidence')->count())->toBe(0);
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

// AC-F08.4-04: simpan sebagai draf.
it('menyimpan isian rubrik sebagai draf tanpa mengunci dan memuatnya kembali saat halaman dibuka ulang', function (): void {
    $ruang = ruangRubrik();
    $mahasiswa = $ruang['students'][0];
    $butir = $ruang['items'][0];
    $lainnya = $ruang['items'][1];

    halamanNilai($ruang)
        ->assertSee('Simpan sebagai draf')
        ->set("nilai.{$mahasiswa}.{$butir}", 77.5)
        ->set("fakta.{$mahasiswa}.{$butir}", 'Baru sebagian.')
        ->call('simpanDraf')
        ->assertSee('Draf tersimpan');

    $lembar = ScoreSheet::query()->where('assessment_schedule_id', $ruang['r']['scheduleId'])->where('student_id', $mahasiswa)->first();
    expect($lembar->status)->toBe(ScoreLockStatus::Draft)
        ->and($lembar->submitted_at)->toBeNull()
        ->and($lembar->total_score)->toBeNull()
        ->and(ScoreItem::query()->where('score_sheet_id', $lembar->id)->count())->toBe(1);

    // Dibuka ulang: isian draf terisi kembali, butir lain tetap kosong, dan form masih bisa diedit.
    halamanNilai($ruang)
        ->assertSet("nilai.{$mahasiswa}.{$butir}", 77.5)
        ->assertSet("fakta.{$mahasiswa}.{$butir}", 'Baru sebagian.')
        ->assertSet("nilai.{$mahasiswa}.{$lainnya}", null)
        ->assertSee('Kirim &amp; kunci nilai', false);

    // Draf tidak dihitung sebagai nilai terkirim.
    expect(DB::table('score_sheets')->where('assessment_schedule_id', $ruang['r']['scheduleId'])->where('status', 'locked')->count())->toBe(0);
});

it('menolak draf dengan nilai di luar rentang 0–100 dan tidak menyimpan apa pun', function (): void {
    $ruang = ruangRubrik();
    $mahasiswa = $ruang['students'][0];
    $butir = $ruang['items'][0];

    halamanNilai($ruang)
        ->set("nilai.{$mahasiswa}.{$butir}", 130)
        ->call('simpanDraf')
        ->assertHasErrors(["nilai.{$mahasiswa}.{$butir}"]);

    expect(ScoreSheet::query()->where('assessment_schedule_id', $ruang['r']['scheduleId'])->count())->toBe(0);
});

it('tidak membuat lembar bila draf kosong dan menghapus draf yang dikosongkan', function (): void {
    $ruang = ruangRubrik();
    $mahasiswa = $ruang['students'][0];
    $butir = $ruang['items'][0];

    halamanNilai($ruang)->call('simpanDraf')->assertSee('Draf tersimpan');
    expect(ScoreSheet::query()->where('assessment_schedule_id', $ruang['r']['scheduleId'])->count())->toBe(0);

    halamanNilai($ruang)->set("nilai.{$mahasiswa}.{$butir}", 60)->call('simpanDraf');
    expect(ScoreSheet::query()->where('assessment_schedule_id', $ruang['r']['scheduleId'])->count())->toBe(1);

    halamanNilai($ruang)->set("nilai.{$mahasiswa}.{$butir}", null)->set("fakta.{$mahasiswa}.{$butir}", '')->call('simpanDraf');
    expect(ScoreSheet::query()->where('assessment_schedule_id', $ruang['r']['scheduleId'])->count())->toBe(0);
});

it('mengunci draf saat nilai dilengkapi dan dikirim, lalu menolak draf pada lembar terkunci', function (): void {
    $ruang = ruangRubrik();
    $mahasiswa = $ruang['students'][0];
    $butir = $ruang['items'][0];

    halamanNilai($ruang)->set("nilai.{$mahasiswa}.{$butir}", 70)->call('simpanDraf');

    $halaman = isiNilai(halamanNilai($ruang), $ruang, 90)->call('kirimNilai')->assertSee('terkirim dan terkunci');
    expect(ScoreSheet::query()->where('assessment_schedule_id', $ruang['r']['scheduleId'])->where('status', 'locked')->count())->toBe(count($ruang['students']));

    $halaman->set("nilai.{$mahasiswa}.{$butir}", 10)->call('simpanDraf');
    expect((float) ScoreItem::query()->whereHas('sheet', fn ($q) => $q->where('student_id', $mahasiswa)->where('assessment_schedule_id', $ruang['r']['scheduleId']))->where('assessment_component_id', $butir)->value('score'))->toBe(90.0);
});
