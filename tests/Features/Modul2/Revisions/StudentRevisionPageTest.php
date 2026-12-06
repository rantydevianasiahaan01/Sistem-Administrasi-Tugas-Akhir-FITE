<?php

declare(strict_types=1);

use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul2\Features\Revisions\Data\RevisionStatus;
use App\Modules\Modul2\Features\Revisions\Livewire\StudentRevisionPage;
use App\Modules\Modul2\Features\Revisions\Models\Revision;
use Database\Seeders\Modul2RevisionDemoSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Features\Modul1\Support\Seed;
use Tests\TestCase;

// PostgreSQL asli (skema dari schema/); RefreshDatabase diblokir, jadi pakai DatabaseTransactions.
uses(TestCase::class, DatabaseTransactions::class);

/**
 * Kelompok dengan satu mahasiswa, empat dosen, berita acara terkonfirmasi, dan revisi terbuka.
 *
 * @return array{student: User, lecturers: array<string, int>, groupId: int, revision: Revision}
 */
function revisiKelompok(): array
{
    sinkronkanUrutanId();

    $program = Seed::program('RV'.random_int(100, 999));
    $period = Seed::period($program);
    $student = Seed::user(AccountType::Student, $program);
    $lecturers = [];
    foreach (['supervisor_1', 'supervisor_2', 'examiner_1', 'examiner_2'] as $role) {
        $lecturers[$role] = Seed::user(AccountType::Lecturer, $program)->id;
    }

    $groupId = Seed::group($program, $period, $lecturers['supervisor_1'], ['version' => 1]);
    $registration = Seed::registration($student->id, $period, [], 'eligible');
    DB::table('group_members')->insert([
        'ta_group_id' => $groupId, 'student_id' => $student->id, 'ta_registration_id' => $registration,
        'is_active' => true, 'joined_at' => now(),
    ]);
    $stage = Seed::stage($program, $period, 'Seminar Proposal');

    $revisionId = Modul2RevisionDemoSeeder::seed($groupId, $stage, $lecturers, $student->id);

    return ['student' => $student, 'lecturers' => $lecturers, 'groupId' => $groupId, 'revision' => Revision::query()->findOrFail($revisionId)];
}

/**
 * Data contoh (id eksplisit) membuat urutan id PostgreSQL tertinggal, jadi sinkronkan sebelum menyisipkan baris uji.
 * setval tidak ikut dibatalkan transaksi, tetapi hanya memajukan urutan sehingga tidak berbahaya.
 */
function sinkronkanUrutanId(): void
{
    foreach (DB::select("select table_name from information_schema.columns where table_schema = current_schema() and column_name = 'id'") as $row) {
        $tabel = $row->table_name;
        $urutan = DB::selectOne('select pg_get_serial_sequence(?, ?) as s', [$tabel, 'id'])->s;
        if ($urutan !== null) {
            DB::statement("select setval('{$urutan}', greatest((select coalesce(max(id), 0) from \"{$tabel}\"), (select last_value from {$urutan})), true)");
        }
    }
}

function pdfRevisi(): UploadedFile
{
    return UploadedFile::fake()->createWithContent('revisi.pdf', "%PDF-1.4\n%%EOF");
}

beforeEach(function (): void {
    Storage::fake(config('modul1.files.disk', 'local'));
    $this->withoutVite();
});

it('mengarahkan tamu ke halaman login', function (): void {
    $this->get('/revisi')->assertRedirect('/login');
});

it('menampilkan revisi kelompok dari basis data', function (): void {
    $k = revisiKelompok();
    $this->actingAs($k['student']);

    Livewire::test(StudentRevisionPage::class)
        ->assertSee('Revisi Pasca Seminar Proposal')
        ->assertSee('Sisa 3 hari')
        ->assertSee('0/4 respon ditulis')
        ->assertSee('Berita_Acara_Sempro_TAIF-1_terisi.pdf')
        ->assertSee('Lulus Dengan Perbaikan')
        ->assertSee('Dikonfirmasi seluruh dosen')
        ->assertSee('Feedback_Penguji_1_Sempro_TAIF-1_terisi.pdf')
        ->assertSee('Belum ada kiriman.');
});

it('menampilkan keadaan kosong bila revisi belum dibuka', function (): void {
    $k = revisiKelompok();
    $k['revision']->delete();
    $this->actingAs($k['student']);

    Livewire::test(StudentRevisionPage::class)->assertSee('Belum ada revisi');
});

it('menolak dosen', function (): void {
    $k = revisiKelompok();
    $this->actingAs(User::query()->findOrFail($k['lecturers']['supervisor_1']));

    Livewire::test(StudentRevisionPage::class)->assertForbidden();
});

it('mewajibkan berkas revisi', function (): void {
    $k = revisiKelompok();
    $this->actingAs($k['student']);

    Livewire::test(StudentRevisionPage::class)
        ->call('isiResponContoh')
        ->call('mintaKonfirmasi')
        ->assertHasErrors(['berkas' => 'required'])
        ->assertSet('tampilkanKonfirmasi', false);
});

it('menahan kiriman bila ada lembar yang belum ditanggapi', function (): void {
    $k = revisiKelompok();
    $this->actingAs($k['student']);

    Livewire::test(StudentRevisionPage::class)
        ->call('gunakanBerkasContoh')
        ->set('tanggapan.'.$k['lecturers']['examiner_1'], 'Sudah diperbaiki.')
        ->call('mintaKonfirmasi')
        ->assertHasErrors('responses')
        ->assertSee('belum ditanggapi.')
        ->assertSet('tampilkanKonfirmasi', false);

    expect($k['revision']->submissions()->count())->toBe(0);
});

it('menyimpan kiriman revisi dan tanggapannya ke basis data', function (): void {
    $k = revisiKelompok();
    $this->actingAs($k['student']);

    Livewire::test(StudentRevisionPage::class)
        ->set('berkas', pdfRevisi())
        ->set('catatan', 'Perubahan ditandai kuning.')
        ->call('isiResponContoh')
        ->call('mintaKonfirmasi')
        ->assertSet('tampilkanKonfirmasi', true)
        ->call('kirim')
        ->assertHasNoErrors()
        ->assertSee('Diperiksa')
        ->assertSee('Respon terkirim.')
        ->assertDontSee('Pilih berkas');

    $submission = $k['revision']->submissions()->with('responses')->sole();

    expect($submission->version)->toBe(1)
        ->and($submission->note)->toBe('Perubahan ditandai kuning.')
        ->and($submission->submitted_by)->toBe($k['student']->id)
        ->and($submission->responses)->toHaveCount(4)
        ->and(DB::table('files')->where('id', $submission->file_id)->value('original_name'))->toBe('revisi.pdf')
        ->and($k['revision']->refresh()->status)->toBe(RevisionStatus::InProgress)
        ->and($k['revision']->decision_history)->toHaveCount(1);
});

it('menerima kiriman kedua setelah revisi dikembalikan dosen', function (): void {
    $k = revisiKelompok();
    $this->actingAs($k['student']);

    Livewire::test(StudentRevisionPage::class)
        ->call('gunakanBerkasContoh')->call('isiResponContoh')
        ->call('mintaKonfirmasi')->call('kirim');

    $first = $k['revision']->submissions()->sole();
    $first->approvals()->create([
        'lecturer_id' => $k['lecturers']['examiner_1'], 'lecturer_role' => 'examiner_1',
        'decision' => 'returned', 'note' => 'Bab 2.3 belum lengkap.', 'decided_at' => now(),
    ]);
    $k['revision']->forceFill(['status' => RevisionStatus::Returned])->save();

    Livewire::test(StudentRevisionPage::class)
        ->assertSee('Revisi dikembalikan oleh')
        ->assertSee('Bab 2.3 belum lengkap.')
        ->call('gunakanBerkasContoh')
        ->call('mintaKonfirmasi')->call('kirim')
        ->assertHasNoErrors()
        ->assertDontSee('Revisi dikembalikan oleh');

    expect($k['revision']->submissions()->orderBy('version')->pluck('version')->all())->toBe([1, 2])
        ->and($k['revision']->refresh()->status)->toBe(RevisionStatus::InProgress);
});

it('menolak kiriman saat revisi sudah selesai', function (): void {
    $k = revisiKelompok();
    $k['revision']->forceFill(['status' => RevisionStatus::Completed, 'completed_at' => now()])->save();
    $this->actingAs($k['student']);

    Livewire::test(StudentRevisionPage::class)
        ->assertSee('Revisi selesai')
        ->assertDontSee('Pilih berkas');
});

it('merender halaman penuh bersama tanda pada menu Revisi', function (): void {
    $k = revisiKelompok();
    $this->actingAs($k['student']);

    $this->get('/revisi')->assertOk()->assertSee('Revisi Pasca Seminar Proposal');
});
