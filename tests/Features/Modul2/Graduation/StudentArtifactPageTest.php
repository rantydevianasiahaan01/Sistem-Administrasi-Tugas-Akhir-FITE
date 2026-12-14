<?php

declare(strict_types=1);

use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\Files\FileAccessService;
use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul1\Features\Files\Livewire\FileLink;
use App\Modules\Modul2\Features\Graduation\Livewire\StudentArtifactPage;
use App\Modules\Modul2\Features\Graduation\Models\FinalArtifact;
use App\Modules\Modul2\Features\Graduation\Services\ArtifactWorkspace;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Features\Modul1\Support\Seed;
use Tests\Features\Modul2\Support\KelulusanKelompok;
use Tests\TestCase;

// F11.1/F11.2: halaman Artefak Akhir mahasiswa pada PostgreSQL asli (skema dari schema/), Figma M11.
uses(TestCase::class, DatabaseTransactions::class);

beforeEach(function (): void {
    Storage::fake(config('modul1.files.disk', 'local'));
    $this->withoutVite();
});

function pdfArtefak(string $name): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF\n".$name);
}

/** Semua butir checklist kelompok terisi (berkas/tautan nyata) lalu dikirim ke pembimbing; kembalikan artefaknya. */
function kirimSemuaArtefak(array $k): array
{
    test()->actingAs($k['student']);
    KelulusanKelompok::isiSemuaArtefak(Livewire::test(StudentArtifactPage::class))->call('mintaKirim')->call('kirim');

    return FinalArtifact::query()->where('ta_group_id', $k['groupId'])->orderBy('id')->get()->all();
}

it('mengarahkan tamu ke login dan menolak selain mahasiswa anggota kelompok', function (): void {
    $this->get('/artefak-akhir')->assertRedirect('/login');

    $k = KelulusanKelompok::buat();
    $this->actingAs(User::query()->findOrFail($k['lecturers']['supervisor_1']))->get('/artefak-akhir')->assertForbidden();
    $this->actingAs(Seed::user(AccountType::Baaf))->get('/artefak-akhir')->assertForbidden();

    // Mahasiswa yang belum dipetakan ke kelompok tidak bisa membuka isi halaman.
    $this->actingAs(Seed::user(AccountType::Student, $k['programId']));
    Livewire::test(StudentArtifactPage::class)->assertForbidden();
});

it('melayani halaman lewat HTTP dan membaca checklist dari konfigurasi prodi', function (): void {
    $k = KelulusanKelompok::buat();

    $this->actingAs($k['student'])->get('/artefak-akhir')->assertOk()
        ->assertSee('Artefak Akhir')
        ->assertSee('Unggah artefak sesuai checklist prodi. Pembimbing menyetujui, lalu BAAF memverifikasi per item.')
        ->assertSee('Checklist artefak akhir · '.$k['programCode'])
        ->assertSee('Item dibaca dari konfigurasi prodi, bukan ditanam di kode')
        ->assertSee('0/6 diunggah')
        ->assertSee('Laporan TA final')->assertSee('PDF · maks 10 MB')
        ->assertSee('Artikel ilmiah')->assertSee('PDF · format jurnal prodi')
        ->assertSee('ZIP · maks 10 MB')
        ->assertSee('Tautan · maks 5 menit')
        ->assertSee('Belum diunggah')
        ->assertSee('Lengkapi 6 item lagi.');
});

it('mengikuti perubahan konfigurasi prodi tanpa mengubah kode', function (): void {
    $k = KelulusanKelompok::buat();
    $stage = (int) DB::table('stages')->where('study_program_id', $k['programId'])->where('academic_period_id', $k['periodId'])->where('name', 'Artefak Akhir')->value('id');
    DB::table('required_documents')->insert([
        'stage_id' => $stage, 'name' => 'Lembar persetujuan', 'allowed_formats' => 'pdf,docx', 'max_size_mb' => 5, 'scope' => 'per_student',
        'is_required' => true, 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
    ]);
    DB::table('required_documents')->where('stage_id', $stage)->where('name', 'like', 'Poster TA%')->update(['is_active' => false]);

    $this->actingAs($k['student']);
    Livewire::test(StudentArtifactPage::class)
        ->assertSee('Lembar persetujuan')->assertSee('PDF/DOCX · maks 5 MB')
        ->assertDontSee('Poster TA')
        ->assertSee('0/6 diunggah');
});

it('menampilkan keterangan bila checklist prodi belum dikonfigurasi', function (): void {
    $k = KelulusanKelompok::buat(checklist: false);
    $this->actingAs($k['student']);

    Livewire::test(StudentArtifactPage::class)
        ->assertSee('Checklist artefak akhir prodi belum dikonfigurasi.')
        ->assertDontSee('Kirim ke pembimbing');
});

it('mengunggah berkas dan tautan per butir lalu dapat menggantinya', function (): void {
    $k = KelulusanKelompok::buat();
    $laporan = KelulusanKelompok::butir($k, 'Laporan TA final');
    $video = KelulusanKelompok::butir($k, 'Video demo sistem');
    $this->actingAs($k['student']);

    $page = Livewire::test(StudentArtifactPage::class)
        ->set("berkas.$laporan", pdfArtefak('Laporan_TA_TAIF-1_final.pdf'))
        ->assertHasNoErrors()
        ->assertSee('Laporan_TA_TAIF-1_final.pdf')
        ->assertSee('Diunggah')
        ->assertSee('Ganti')
        ->assertSee('1/6 diunggah')
        ->call('bukaTautan', $video)
        ->set('tautan', 'bukan tautan')
        ->call('simpanTautan')
        ->assertHasErrors('tautan')
        ->set('tautan', 'https://youtu.be/sita-taif1-demo')
        ->call('simpanTautan')
        ->assertHasNoErrors()
        ->assertSee('https://youtu.be/sita-taif1-demo')
        ->assertSee('2/6 diunggah');

    $artefak = FinalArtifact::query()->where('required_document_id', $laporan)->firstOrFail();
    expect($artefak->status)->toBe('uploaded')
        ->and($artefak->file_id)->not->toBeNull()
        ->and($artefak->lastAction())->toBe(FinalArtifact::ACTION_UPLOAD);
    expect(FinalArtifact::query()->where('required_document_id', $video)->value('link_url'))->toBe('https://youtu.be/sita-taif1-demo');

    // Ganti: baris yang sama, berkas baru.
    $page->set("berkas.$laporan", pdfArtefak('Laporan_TA_v2.pdf'))->assertSee('Laporan_TA_v2.pdf');
    $artefak->refresh();
    expect($artefak->lastAction())->toBe(FinalArtifact::ACTION_REPLACE)
        ->and(FinalArtifact::query()->where('required_document_id', $laporan)->count())->toBe(1);
});

it('menolak berkas yang formatnya tidak sesuai konfigurasi', function (): void {
    $k = KelulusanKelompok::buat();
    $kode = KelulusanKelompok::butir($k, 'Kode sumber');
    $this->actingAs($k['student']);

    Livewire::test(StudentArtifactPage::class)
        ->set("berkas.$kode", pdfArtefak('Source.pdf'))
        ->assertHasErrors("berkas.$kode")
        ->assertSee('0/6 diunggah');

    expect(FinalArtifact::query()->count())->toBe(0);
});

it('tanpa fitur contoh; berkas dan tautan yang diunggah dapat ditinjau sebelum dikirim (temuan demo 39)', function (): void {
    $k = KelulusanKelompok::buat();
    $this->actingAs($k['student']);

    KelulusanKelompok::isiSemuaArtefak(Livewire::test(StudentArtifactPage::class)->assertDontSee('Isi semua contoh (demo)')->assertDontSeeHtml('>Contoh<'))
        ->assertSee('6/6 diunggah')
        ->assertSeeHtml('artefak-berkas-')
        ->assertSee('Buka tautan')
        ->assertSeeLivewire(FileLink::class);

    $berkas = FinalArtifact::query()->where('ta_group_id', $k['groupId'])->whereNotNull('file_id')->value('file_id');
    expect(app(FileAccessService::class)->canView((int) $berkas, $k['student']->id))->toBeTrue();
});

it('memblokir kirim ke pembimbing selama masih ada butir yang belum diunggah', function (): void {
    $k = KelulusanKelompok::buat();
    $this->actingAs($k['student']);

    Livewire::test(StudentArtifactPage::class)
        ->set('berkas.'.KelulusanKelompok::butir($k, 'Laporan TA final'), pdfArtefak('Laporan_final.pdf'))
        ->assertSee('Lengkapi 5 item lagi.')
        ->call('mintaKirim')
        ->assertSet('konfirmasi', false)
        ->assertSee('Lengkapi 5 item lagi sebelum mengirim.')
        ->assertDontSee('Kirim artefak ke pembimbing?');

    $workspace = app(ArtifactWorkspace::class);
    $group = app(GroupAccessGate::class)->summary($k['groupId']);
    expect(fn () => $workspace->submit($group, $k['student']->id, $workspace->items($group)))->toThrow(RuleViolationException::class);
});

it('mengirim artefak lengkap ke Pembimbing 1 lewat modal konfirmasi', function (): void {
    $k = KelulusanKelompok::buat();
    $this->actingAs($k['student']);

    $page = KelulusanKelompok::isiSemuaArtefak(Livewire::test(StudentArtifactPage::class))
        ->assertSee('6/6 diunggah')
        ->assertSee('Semua item lengkap.')
        ->call('mintaKirim')
        ->assertSet('konfirmasi', true)
        ->assertSee('Kirim artefak ke pembimbing?')
        ->assertSee('Pembimbing 1 memeriksa, lalu BAAF memverifikasi per item.')
        ->assertSee('Batal')
        ->call('batalKirim')
        ->assertDontSee('Kirim artefak ke pembimbing?')
        ->call('mintaKirim')
        ->call('kirim')
        ->assertSet('konfirmasi', false)
        ->assertSee('Diperiksa pembimbing')
        ->assertSee('6/6 diunggah')
        ->assertDontSee('Kirim ke pembimbing')
        ->assertDontSee('Ganti')
        ->assertSeeHtml('aria-current="step"');

    expect($page->viewData('stage')->label())->toBe('Pembimbing');
    expect(FinalArtifact::query()->where('ta_group_id', $k['groupId'])->get()->every(fn (FinalArtifact $a) => $a->lastAction() === FinalArtifact::ACTION_SUBMIT))->toBeTrue();

    // Unggah ulang setelah dikirim ditolak.
    $page->set('berkas.'.KelulusanKelompok::butir($k, 'Poster TA'), pdfArtefak('Poster_baru.pdf'))->assertForbidden();
});

it('menampilkan Menunggu verifikasi BAAF lalu Diterima BAAF dengan stepper selesai', function (): void {
    $k = KelulusanKelompok::buat();
    $artefak = kirimSemuaArtefak($k);
    $workspace = app(ArtifactWorkspace::class);

    foreach ($artefak as $a) {
        $workspace->approve($a, $k['lecturers']['supervisor_1']);
    }
    $page = Livewire::test(StudentArtifactPage::class)->assertSee('Menunggu verifikasi BAAF');
    expect($page->viewData('stage')->label())->toBe('BAAF');

    $baaf = Seed::user(AccountType::Baaf);
    foreach ($artefak as $a) {
        $workspace->acceptByBaaf($a->refresh(), $baaf->id);
    }

    $page = Livewire::test(StudentArtifactPage::class)->assertSee('Diterima BAAF')->assertDontSee('Menunggu verifikasi BAAF')->assertSee('6/6 diunggah');
    expect(collect($page->viewData('steps'))->pluck('state')->all())->toBe(['done', 'done', 'done', 'done']);
});

it('mengembalikan butir dengan catatan wajib dan hanya butir itu yang diunggah ulang', function (): void {
    $k = KelulusanKelompok::buat();
    $artefak = kirimSemuaArtefak($k);
    $workspace = app(ArtifactWorkspace::class);
    $poster = collect($artefak)->firstWhere('required_document_id', KelulusanKelompok::butir($k, 'Poster TA'));

    expect(fn () => $workspace->returnForFix($poster, $k['lecturers']['supervisor_1'], '  '))->toThrow(RuleViolationException::class);
    $workspace->returnForFix($poster, $k['lecturers']['supervisor_1'], 'Ukuran poster harus A1.');

    $page = Livewire::test(StudentArtifactPage::class)
        ->assertSee('Perlu perbaikan')
        ->assertSee('Ukuran poster harus A1.')
        ->assertSee('Unggah ulang')
        ->assertSee('Lengkapi 1 item lagi.');
    expect($page->viewData('stage')->label())->toBe('Unggah');

    $page->set('berkas.'.$poster->required_document_id, pdfArtefak('Poster_A1.pdf'))
        ->assertSee('Semua item lengkap.')
        ->call('mintaKirim')->call('kirim')
        ->assertDontSee('Perlu perbaikan');

    $poster->refresh();
    expect($poster->round)->toBe(2)->and($poster->lastAction())->toBe(FinalArtifact::ACTION_SUBMIT);
    // Butir lain tetap pada putaran pertama.
    expect(FinalArtifact::query()->where('ta_group_id', $k['groupId'])->where('id', '!=', $poster->id)->pluck('round')->unique()->all())->toBe([1]);
});

it('memisahkan artefak antar kelompok dan berbagi butir kelompok antar anggota', function (): void {
    $a = KelulusanKelompok::buat();
    $b = KelulusanKelompok::buat();
    $laporanA = KelulusanKelompok::butir($a, 'Laporan TA final');

    $this->actingAs($a['student']);
    Livewire::test(StudentArtifactPage::class)->set("berkas.$laporanA", pdfArtefak('Laporan_Kelompok_A.pdf'));

    $this->actingAs($b['student']);
    Livewire::test(StudentArtifactPage::class)->assertDontSee('Laporan_Kelompok_A.pdf')->assertSee('0/6 diunggah');

    // Butir milik checklist kelompok A tidak dapat diubah dari kelompok B.
    Livewire::test(StudentArtifactPage::class)->set("berkas.$laporanA", pdfArtefak('Laporan_B.pdf'))->assertNotFound();

    // Anggota lain kelompok A melihat butir per kelompok yang sama.
    $this->actingAs(KelulusanKelompok::anggotaBaru($a));
    Livewire::test(StudentArtifactPage::class)->assertSee('Laporan_Kelompok_A.pdf')->assertSee('1/6 diunggah');
});

it('memberi lencana menu Artefak Akhir selama artefak masih harus diunggah atau dikirim', function (): void {
    $k = KelulusanKelompok::buat();
    $workspace = app(ArtifactWorkspace::class);

    expect($workspace->needsActionFor($k['student']))->toBe(1);
    kirimSemuaArtefak($k);
    expect($workspace->needsActionFor($k['student']))->toBe(0);

    $tanpaChecklist = KelulusanKelompok::buat(checklist: false);
    expect($workspace->needsActionFor($tanpaChecklist['student']))->toBe(0);
});

it('menyediakan mode simulasi tanpa menulis ke basis data', function (string $simulasi, array $terlihat, array $tidak): void {
    $k = KelulusanKelompok::buat(checklist: false); // simulasi memakai checklist contoh Figma bila prodi belum mengonfigurasi
    $this->actingAs($k['student']);

    $page = Livewire::withQueryParams(['simulasi' => $simulasi])->test(StudentArtifactPage::class);
    foreach ($terlihat as $teks) {
        $page->assertSee($teks);
    }
    foreach ($tidak as $teks) {
        $page->assertDontSee($teks);
    }

    expect(FinalArtifact::query()->count())->toBe(0);
})->with([
    'belum' => ['belum', ['0/6 diunggah', 'Belum diunggah', 'Lengkapi 6 item lagi.'], ['Diperiksa pembimbing', 'Isi semua contoh (demo)', '>Contoh<']],
    'siap-kirim' => ['siap-kirim', ['6/6 diunggah', 'Laporan_TA_TAIF-1_final.pdf', 'https://youtu.be/sita-taif1-demo', 'Ganti', 'Semua item lengkap.'], ['Belum diunggah']],
    'diperiksa-pembimbing' => ['diperiksa-pembimbing', ['Diperiksa pembimbing', '6/6 diunggah', 'Source_TAIF-1.zip'], ['Kirim ke pembimbing', 'Ganti']],
    'diterima-baaf' => ['diterima-baaf', ['Diterima BAAF', 'Abstrak_TAIF-1.pdf'], ['Kirim ke pembimbing', 'Diperiksa pembimbing']],
]);

it('menjalankan alur simulasi siap-kirim sampai diperiksa pembimbing tanpa basis data', function (): void {
    $k = KelulusanKelompok::buat(checklist: false);
    $this->actingAs($k['student']);

    Livewire::withQueryParams(['simulasi' => 'siap-kirim'])->test(StudentArtifactPage::class)
        ->assertSee('6/6 diunggah')
        ->call('mintaKirim')
        ->assertSee('Kirim artefak ke pembimbing?')
        ->call('kirim')
        ->assertSet('simulasi', 'diperiksa-pembimbing')
        ->assertSee('Diperiksa pembimbing');

    expect(FinalArtifact::query()->count())->toBe(0)->and(DB::table('files')->where('uploaded_by', $k['student']->id)->count())->toBe(0);
});

it('mengabaikan parameter simulasi di luar local dan testing', function (): void {
    $k = KelulusanKelompok::buat();
    $this->actingAs($k['student']);
    $env = app()->environment();
    app()['env'] = 'production';

    try {
        Livewire::withQueryParams(['simulasi' => 'diterima-baaf'])->test(StudentArtifactPage::class)
            ->assertSet('simulasi', '')
            ->assertSee('Belum diunggah')
            ->assertDontSee('Diterima BAAF')
            ->assertDontSee('Isi semua contoh (demo)');
    } finally {
        app()['env'] = $env;
    }
});
