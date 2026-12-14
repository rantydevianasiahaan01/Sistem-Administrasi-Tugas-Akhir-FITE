<?php

declare(strict_types=1);

use App\Contracts\Modul1\Notifications\NotificationData;
use App\Contracts\Modul1\Notifications\NotificationService;
use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul2\Features\Assessment\Data\ScoreLockStatus;
use App\Modules\Modul2\Features\Assessment\Livewire\ExamRoomPage;
use App\Modules\Modul2\Features\Assessment\Livewire\ScoreLockPage;
use App\Modules\Modul2\Features\Assessment\Models\ScoreSheet;
use App\Modules\Modul2\Features\Assessment\Models\ScoreUnlock;
use App\Modules\Modul2\Features\Assessment\Services\ExamRoomWorkspace;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Features\Modul1\Support\Seed;
use Tests\Features\Modul2\Support\RuangRubrik;
use Tests\TestCase;

// PostgreSQL asli (skema dari schema/); RefreshDatabase diblokir, jadi pakai DatabaseTransactions.
uses(TestCase::class, DatabaseTransactions::class);

/** Koordinator TA aktif untuk prodi kelompok pada ruang uji. */
function koordinatorProdi(array $ruang): User
{
    $program = DB::table('ta_groups')->where('id', $ruang['r']['groupId'])->first();

    return User::query()->findOrFail(Seed::user(AccountType::Coordinator, $program->study_program_id)->id);
}

beforeEach(function (): void {
    Storage::fake(config('modul1.files.disk', 'local'));
    $this->withoutVite();
});

it('menampilkan nilai terkunci per penilai kepada Koordinator prodi', function (): void {
    $ruang = RuangRubrik::buat();
    RuangRubrik::kirimNilai($ruang, 'examiner_1', 80);
    RuangRubrik::kirimNilai($ruang, 'supervisor_1', 90);

    $this->actingAs(koordinatorProdi($ruang));

    // Temuan demo 31: tampilan awal daftar kelompok, lalu Pratinjau.
    Livewire::test(ScoreLockPage::class)
        ->assertSee('Kunci Nilai')
        ->assertSee('Daftar kelompok TA')
        ->assertSee('2 terkunci')
        ->assertSee('Pratinjau')
        ->assertDontSee('Penguji 1 (Ketua Penguji)')
        ->call('pratinjau', $ruang['r']['groupId'])
        ->assertSee('Kembali ke daftar')
        ->assertSee('Sidang TA-I')
        ->assertSee('Penguji 1 (Ketua Penguji)')
        ->assertSee('Pembimbing 1 (Ketua Sidang)')
        ->assertSee('Terkunci')
        ->assertSee('Buka kunci')
        ->assertDontSee('SHA-256');
});

it('mewajibkan alasan untuk membuka kunci', function (): void {
    $ruang = RuangRubrik::buat();
    RuangRubrik::kirimNilai($ruang, 'examiner_1', 80);
    $this->actingAs(koordinatorProdi($ruang));

    Livewire::test(ScoreLockPage::class)
        ->call('pratinjau', $ruang['r']['groupId'])
        ->call('bukaDialog', $ruang['r']['scheduleId'], $ruang['r']['lecturers']['examiner_1'])
        ->set('alasan', '   ')
        ->call('bukaKunci')
        ->assertHasErrors('alasan');

    expect(ScoreSheet::query()->where('status', 'locked')->where('assessor_id', $ruang['r']['lecturers']['examiner_1'])->count())->toBe(2);
});

it('membuka kunci semua lembar penilai dengan jejak audit dan memberi tahu penilai', function (): void {
    $ruang = RuangRubrik::buat();
    $notifikasi = Mockery::spy(NotificationService::class);
    app()->instance(NotificationService::class, $notifikasi);
    RuangRubrik::kirimNilai($ruang, 'examiner_1', 80);
    $koordinator = koordinatorProdi($ruang);
    $this->actingAs($koordinator);

    Livewire::test(ScoreLockPage::class)
        ->call('pratinjau', $ruang['r']['groupId'])
        ->call('bukaDialog', $ruang['r']['scheduleId'], $ruang['r']['lecturers']['examiner_1'])
        ->assertSee('Buka kunci nilai Penguji 1 (Ketua Penguji)?')
        ->set('alasan', 'Koreksi salah input komponen presentasi.')
        ->call('bukaKunci')
        ->assertHasNoErrors()
        ->assertSee('Dibuka kembali');

    $lembar = ScoreSheet::query()->where('assessor_id', $ruang['r']['lecturers']['examiner_1'])->get();
    expect($lembar)->toHaveCount(2)
        ->and($lembar->every(fn (ScoreSheet $s): bool => $s->status === ScoreLockStatus::Unlocked))->toBeTrue()
        ->and($lembar->first()->decision_history)->toHaveCount(2)
        ->and($lembar->first()->decision_history[1]['action'])->toBe('unlock')
        ->and($lembar->first()->decision_history[1]['note'])->toBe('Koreksi salah input komponen presentasi.')
        ->and(ScoreUnlock::query()->whereIn('score_sheet_id', $lembar->pluck('id'))->where('unlocked_by', $koordinator->id)->count())->toBe(2);

    $notifikasi->shouldHaveReceived('notify')->withArgs(fn (int $user, NotificationData $data): bool => $user === $ruang['r']['lecturers']['examiner_1'] && $data->type === 'score_unlocked')->once();
});

it('mengisi kembali nilai lama sehingga penilai dapat memperbaiki dan mengirim ulang', function (): void {
    $ruang = RuangRubrik::buat();
    RuangRubrik::kirimNilai($ruang, 'examiner_1', 80);
    $this->actingAs(koordinatorProdi($ruang));
    Livewire::test(ScoreLockPage::class)
        ->call('pratinjau', $ruang['r']['groupId'])
        ->call('bukaDialog', $ruang['r']['scheduleId'], $ruang['r']['lecturers']['examiner_1'])
        ->set('alasan', 'Salah input.')->call('bukaKunci');

    $this->actingAs(User::query()->findOrFail($ruang['r']['lecturers']['examiner_1']));
    $halaman = Livewire::test(ExamRoomPage::class, ['scheduleId' => $ruang['r']['scheduleId']])->call('pilihTab', 'pelaksanaan');
    $mahasiswa = $ruang['students'][0];
    $butir = $ruang['items'][0];

    $halaman->assertSet("nilai.{$mahasiswa}.{$butir}", 80.0)
        ->assertSee('wire:click="kirimNilai"', false);

    foreach ($ruang['students'] as $id) {
        foreach ($ruang['items'] as $item) {
            $halaman->set("nilai.{$id}.{$item}", 60);
        }
    }
    $halaman->call('kirimNilai')->assertHasNoErrors();

    $lembar = ScoreSheet::query()->where('assessor_id', $ruang['r']['lecturers']['examiner_1'])->get();
    expect($lembar->every(fn (ScoreSheet $s): bool => $s->status === ScoreLockStatus::Locked && (float) $s->total_score === 60.0))->toBeTrue()
        ->and($lembar->first()->decision_history)->toHaveCount(3);
});

it('menahan berita acara selama nilai penilai masih dibuka kuncinya', function (): void {
    $ruang = RuangRubrik::buat();
    foreach (['supervisor_1', 'supervisor_2', 'examiner_1', 'examiner_2'] as $peran) {
        RuangRubrik::kirimNilai($ruang, $peran, 80);
    }
    $this->actingAs(koordinatorProdi($ruang));
    Livewire::test(ScoreLockPage::class)
        ->call('pratinjau', $ruang['r']['groupId'])
        ->call('bukaDialog', $ruang['r']['scheduleId'], $ruang['r']['lecturers']['examiner_2'])
        ->set('alasan', 'Koreksi.')->call('bukaKunci');

    expect(app(ExamRoomWorkspace::class)->pendingAssessorRoles('Sidang TA-I', $ruang['r']['scheduleId']))->toBe(['examiner_2']);
});

it('menolak dosen dan Koordinator prodi lain', function (): void {
    $ruang = RuangRubrik::buat();
    RuangRubrik::kirimNilai($ruang, 'examiner_1', 80);

    $this->actingAs(User::query()->findOrFail($ruang['r']['lecturers']['examiner_1']));
    Livewire::test(ScoreLockPage::class)->assertForbidden();

    $lain = User::query()->findOrFail(Seed::user(AccountType::Coordinator, Seed::program('LN'.random_int(100, 999)))->id);
    $this->actingAs($lain);
    Livewire::test(ScoreLockPage::class)
        ->call('pratinjau', $ruang['r']['groupId'])
        ->call('bukaDialog', $ruang['r']['scheduleId'], $ruang['r']['lecturers']['examiner_1'])
        ->set('alasan', 'Coba.')->call('bukaKunci')
        ->assertSet('galat', fn ($galat): bool => str_contains((string) $galat, 'Hanya Koordinator TA prodi ini'));

    expect(ScoreSheet::query()->where('status', 'unlocked')->count())->toBe(0);
});

it('tidak membuka kunci setelah sidang ditutup oleh keputusan', function (): void {
    $ruang = RuangRubrik::buat();
    RuangRubrik::kirimNilai($ruang, 'examiner_1', 80);
    $ketua = $ruang['r']['lecturers']['supervisor_1'];
    $berkas = (int) DB::table('files')->insertGetId([
        'original_name' => 'ba.pdf', 'stored_name' => 'ba.pdf', 'path' => 'ba.pdf', 'mime_type' => 'application/pdf',
        'size' => 10, 'checksum_sha256' => str_repeat('a', 64), 'uploaded_by' => $ketua, 'uploaded_at' => now(),
    ]);
    $ba = (int) DB::table('minutes_submissions')->insertGetId([
        'assessment_schedule_id' => $ruang['r']['scheduleId'], 'version' => 1, 'minutes_number' => 'BA/1', 'outcome' => 'passed_without_revision',
        'file_id' => $berkas, 'submitted_by' => $ketua, 'submitted_at' => now(),
    ]);
    DB::table('assessment_results')->insert([
        'assessment_schedule_id' => $ruang['r']['scheduleId'], 'outcome' => 'passed_without_revision', 'minutes_number' => 'BA/1',
        'minutes_submission_id' => $ba, 'decided_by' => $ketua, 'decided_at' => now(),
    ]);

    $this->actingAs(koordinatorProdi($ruang));
    Livewire::test(ScoreLockPage::class)
        ->call('pratinjau', $ruang['r']['groupId'])
        ->assertSee('Sidang ditutup')
        ->call('bukaDialog', $ruang['r']['scheduleId'], $ruang['r']['lecturers']['examiner_1'])
        ->set('alasan', 'Terlambat.')->call('bukaKunci')
        ->assertSee('Sidang sudah ditutup');

    expect(ScoreSheet::query()->where('status', 'unlocked')->count())->toBe(0);
});

it('Kembali ke daftar menutup pratinjau, dan kelompok prodi lain tidak dapat dipratinjau (temuan demo 31)', function (): void {
    $ruang = RuangRubrik::buat();
    RuangRubrik::kirimNilai($ruang, 'examiner_1', 80);
    $this->actingAs(koordinatorProdi($ruang));

    Livewire::test(ScoreLockPage::class)
        ->call('pratinjau', $ruang['r']['groupId'])
        ->assertSet('kelompok', $ruang['r']['groupId'])
        ->call('kembali')
        ->assertSet('kelompok', null)
        ->assertSee('Daftar kelompok TA');

    $lain = User::query()->findOrFail(Seed::user(AccountType::Coordinator, Seed::program('LN'.random_int(100, 999)))->id);
    $this->actingAs($lain);
    Livewire::test(ScoreLockPage::class)
        ->call('pratinjau', $ruang['r']['groupId'])
        ->assertSet('kelompok', null)
        ->assertDontSee('Penguji 1 (Ketua Penguji)');
});
