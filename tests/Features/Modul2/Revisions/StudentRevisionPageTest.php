<?php

declare(strict_types=1);

use App\Contracts\Modul1\Files\FileAccessService;
use App\Models\User;
use App\Modules\Modul1\Features\Files\Livewire\FileLink;
use App\Modules\Modul2\Features\Revisions\Data\RevisionStatus;
use App\Modules\Modul2\Features\Revisions\Livewire\StudentRevisionPage;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Features\Modul1\Support\Seed;
use Tests\Features\Modul2\Support\RevisiKelompok;
use Tests\TestCase;

// PostgreSQL asli (skema dari schema/); RefreshDatabase diblokir, jadi pakai DatabaseTransactions.
uses(TestCase::class, DatabaseTransactions::class);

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
    $k = RevisiKelompok::buat();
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
    $k = RevisiKelompok::buat();
    $k['revision']->delete();
    $this->actingAs($k['student']);

    Livewire::test(StudentRevisionPage::class)->assertSee('Belum ada revisi');
});

it('menolak dosen', function (): void {
    $k = RevisiKelompok::buat();
    $this->actingAs(User::query()->findOrFail($k['lecturers']['supervisor_1']));

    Livewire::test(StudentRevisionPage::class)->assertForbidden();
});

it('mewajibkan berkas revisi', function (): void {
    $k = RevisiKelompok::buat();
    $this->actingAs($k['student']);

    Livewire::test(StudentRevisionPage::class)
        ->set('tanggapan', RevisiKelompok::tanggapan($k))
        ->call('mintaKonfirmasi')
        ->assertHasErrors(['berkas' => 'required'])
        ->assertSet('tampilkanKonfirmasi', false);
});

it('menahan kiriman bila ada lembar yang belum ditanggapi', function (): void {
    $k = RevisiKelompok::buat();
    $this->actingAs($k['student']);

    Livewire::test(StudentRevisionPage::class)
        ->set('berkas', UploadedFile::fake()->createWithContent('revisi.pdf', "%PDF-1.4\n%%EOF"))
        ->set('tanggapan.'.$k['lecturers']['examiner_1'], 'Sudah diperbaiki.')
        ->call('mintaKonfirmasi')
        ->assertHasErrors('responses')
        ->assertSee('belum ditanggapi.')
        ->assertSet('tampilkanKonfirmasi', false);

    expect($k['revision']->submissions()->count())->toBe(0);
});

it('menyimpan kiriman revisi dan tanggapannya ke basis data', function (): void {
    $k = RevisiKelompok::buat();
    $this->actingAs($k['student']);

    Livewire::test(StudentRevisionPage::class)
        ->set('berkas', pdfRevisi())
        ->set('catatan', 'Perubahan ditandai kuning.')
        ->set('tanggapan', RevisiKelompok::tanggapan($k))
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
    $k = RevisiKelompok::buat();
    $this->actingAs($k['student']);

    Livewire::test(StudentRevisionPage::class)
        ->set('berkas', UploadedFile::fake()->createWithContent('revisi.pdf', "%PDF-1.4\n%%EOF"))->set('tanggapan', RevisiKelompok::tanggapan($k))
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
        ->set('berkas', UploadedFile::fake()->createWithContent('revisi.pdf', "%PDF-1.4\n%%EOF"))
        ->call('mintaKonfirmasi')->call('kirim')
        ->assertHasNoErrors()
        ->assertDontSee('Revisi dikembalikan oleh');

    expect($k['revision']->submissions()->orderBy('version')->pluck('version')->all())->toBe([1, 2])
        ->and($k['revision']->refresh()->status)->toBe(RevisionStatus::InProgress);
});

it('menolak kiriman saat revisi sudah selesai', function (): void {
    $k = RevisiKelompok::buat();
    $k['revision']->forceFill(['status' => RevisionStatus::Completed, 'completed_at' => now()])->save();
    $this->actingAs($k['student']);

    Livewire::test(StudentRevisionPage::class)
        ->assertSee('Revisi selesai')
        ->assertDontSee('Pilih berkas');
});

it('keempat tab tahap dapat diklik; tahap berikutnya terkunci sampai revisi sebelumnya tuntas (temuan demo 23)', function (): void {
    $k = RevisiKelompok::buat();
    $this->actingAs($k['student']);
    $program = (int) DB::table('ta_groups')->where('id', $k['groupId'])->value('study_program_id');
    $period = (int) DB::table('ta_groups')->where('id', $k['groupId'])->value('academic_period_id');
    $sidang1 = Seed::stage($program, $period, 'Sidang TA-I', 2, 'ta_1');

    $halaman = Livewire::test(StudentRevisionPage::class)
        ->assertSee('Revisi Pasca Seminar Proposal')
        ->assertSeeInOrder(['Seminar Proposal · aktif', 'Sidang TA-I', 'Seminar Hasil', 'Sidang TA-II'])
        ->call('pilihTahap', $sidang1)
        ->assertSet('tahap', $sidang1)
        ->assertSee('Revisi Pasca Sidang TA-I')
        ->assertSee('Revisi Sidang TA-I belum bisa dilakukan')
        ->assertSee('Selesaikan revisi Seminar Proposal terlebih dahulu')
        ->assertDontSee('Pilih berkas');

    // Setelah revisi Seminar Proposal disetujui seluruh dosen, tab Sidang TA-I tidak lagi terkunci.
    $k['revision']->forceFill(['status' => RevisionStatus::Completed, 'completed_at' => now()])->save();
    $halaman->call('pilihTahap', $sidang1)
        ->assertDontSee('belum bisa dilakukan')
        ->assertSee('Belum ada revisi')
        ->call('pilihTahap', (int) DB::table('stages')->where('study_program_id', $program)->where('name', 'Seminar Proposal')->value('id'))
        ->assertSee('Seminar Proposal · selesai')
        ->assertSee('Revisi selesai');
});

it('tahap yang tidak ada di konfigurasi prodi tidak mengunci Sidang TA-II (konfigurasi dua tahap)', function (): void {
    $k = RevisiKelompok::buat();
    $this->actingAs($k['student']);
    $program = (int) DB::table('ta_groups')->where('id', $k['groupId'])->value('study_program_id');
    $period = (int) DB::table('ta_groups')->where('id', $k['groupId'])->value('academic_period_id');
    $sidang2 = Seed::stage($program, $period, 'Sidang TA-II', 2, 'ta_2');

    // Revisi Seminar Proposal belum selesai: Sidang TA-II terkunci oleh Seminar Proposal, bukan oleh Seminar Hasil.
    $halaman = Livewire::test(StudentRevisionPage::class)
        ->call('pilihTahap', $sidang2)
        ->assertSee('Selesaikan revisi Seminar Proposal terlebih dahulu')
        ->assertDontSee('Selesaikan revisi Seminar Hasil');

    $k['revision']->forceFill(['status' => RevisionStatus::Completed, 'completed_at' => now()])->save();

    $halaman->call('pilihTahap', $sidang2)
        ->assertDontSee('belum bisa dilakukan')
        ->assertSee('Belum ada revisi')
        // Tab tahap yang tidak dikonfigurasi (id tampilan negatif) menjelaskan dirinya, bukan terkunci.
        ->call('pilihTahap', -103)
        ->assertSee('tidak termasuk tahapan asesmen pada konfigurasi program studi Anda')
        ->assertDontSee('belum bisa dilakukan');
});

it('lembar feedback dan berita acara dibuka sebagai pratinjau dokumen sungguhan (temuan demo 32)', function (): void {
    $k = RevisiKelompok::buat();
    $this->actingAs($k['student']);

    Livewire::test(StudentRevisionPage::class)
        ->assertSee('Lihat lembar')
        ->assertDontSee('menunggu akses berkas')
        ->assertSeeLivewire(FileLink::class);

    // Mahasiswa anggota kelompok berhak membuka setiap lembar feedback dosen dan berita acara.
    $akses = app(FileAccessService::class);
    $lembar = DB::table('feedback_sheets')->where('ta_group_id', $k['groupId'])->whereNotNull('feedback_file_id')->pluck('feedback_file_id');
    expect($lembar)->not->toBeEmpty();
    foreach ($lembar as $fileId) {
        expect($akses->canView((int) $fileId, $k['student']->id))->toBeTrue();
    }
});

it('berkas revisi yang dipilih dapat ditinjau sebelum dikirim, dan kiriman dapat dibuka lagi (temuan demo 33)', function (): void {
    $k = RevisiKelompok::buat();
    $this->actingAs($k['student']);

    Livewire::test(StudentRevisionPage::class)
        ->assertDontSee('Lihat berkas')
        ->set('berkas', pdfRevisi())
        ->assertSee('revisi.pdf')
        ->assertSee('Lihat berkas')
        ->assertSee('Ganti berkas')
        ->set('tanggapan', RevisiKelompok::tanggapan($k))
        ->call('mintaKonfirmasi')->call('kirim')
        ->assertSeeHtml('kiriman-berkas-');
});

it('tidak menampilkan tombol contoh demo dan tabel feedback memiliki kolom lebar tetap (temuan demo 24, 25)', function (): void {
    $k = RevisiKelompok::buat();
    $this->actingAs($k['student']);

    Livewire::test(StudentRevisionPage::class)
        ->assertDontSee('Isi respon contoh (demo)')
        ->assertDontSee('Gunakan berkas contoh')
        ->assertSee('<col class="w-12">', false)
        ->assertSeeInOrder(['Dosen', 'Lembar feedback', 'Respon &amp; catatan mahasiswa'], false);
});

it('merender halaman penuh bersama tanda pada menu Revisi', function (): void {
    $k = RevisiKelompok::buat();
    $this->actingAs($k['student']);

    $this->get('/revisi')->assertOk()->assertSee('Revisi Pasca Seminar Proposal');
});
