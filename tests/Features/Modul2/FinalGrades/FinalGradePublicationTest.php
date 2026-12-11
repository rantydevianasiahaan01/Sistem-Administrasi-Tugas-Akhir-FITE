<?php

declare(strict_types=1);

use App\Contracts\Modul1\Groups\GroupRole;
use App\Contracts\Modul1\Notifications\NotificationData;
use App\Contracts\Modul1\Notifications\NotificationService;
use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul2\Features\FinalGrades\Livewire\FinalGradeGroupPage;
use App\Modules\Modul2\Features\FinalGrades\Livewire\FinalGradeIndexPage;
use App\Modules\Modul2\Features\FinalGrades\Livewire\StudentFinalGradePage;
use App\Modules\Modul2\Features\FinalGrades\Models\FinalGrade;
use Database\Seeders\Modul2FinalGradeDemoSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\Features\Modul1\Support\Seed;
use Tests\Features\Modul2\Support\NilaiAkhirKelompok;
use Tests\TestCase;

// F10.4: finalisasi dan publikasi nilai akhir (Koordinator) serta halaman Nilai mahasiswa, pada PostgreSQL asli.
uses(TestCase::class, DatabaseTransactions::class);

beforeEach(function (): void {
    Storage::fake(config('modul1.files.disk', 'local'));
    $this->withoutVite();
    $this->pemberitahu = Mockery::spy(NotificationService::class);
    app()->instance(NotificationService::class, $this->pemberitahu);
});

/** Halaman Nilai Akhir kelompok sebagai Koordinator; nilai administrasi TA-I diisi 90 dan 60 bila diminta. */
function halamanFinalisasi(array $k, bool $isiAdministrasi = true): Testable
{
    test()->actingAs($k['koordinator']);
    $halaman = Livewire::test(FinalGradeGroupPage::class, ['kode' => 'TAIF-1']);

    if ($isiAdministrasi) {
        [$a, $b] = $k['mahasiswa'];
        $halaman->set('skor.ta_1', [$a => '90', $b => '60'])->call('simpan', 'ta_1')->assertHasNoErrors();
    }

    return $halaman;
}

it('memfinalisasi nilai akhir lewat dialog konfirmasi dan menguncinya (AC-F10.4-01)', function (): void {
    $k = NilaiAkhirKelompok::buat();
    [$a, $b] = $k['mahasiswa'];

    $halaman = halamanFinalisasi($k)
        ->assertSee('Finalisasi & kunci nilai')
        ->assertDontSee('Belum dapat difinalisasi')
        ->call('bukaDialog', 'finalisasi')
        ->assertSee('Finalisasi nilai akhir?')
        ->assertSee('Mahasiswa belum melihat nilai sampai dipublikasikan.')
        ->call('tutupDialog')
        ->assertDontSee('Finalisasi nilai akhir?')
        ->call('bukaDialog', 'finalisasi')
        ->call('finalisasi')
        ->assertSet('galat', null)
        ->assertSet('dialog', null)
        ->assertSee('Nilai akhir difinalisasi dan dikunci.')
        ->assertSee('Difinalisasi')
        ->assertSee('Publikasikan ke mahasiswa')
        ->assertDontSee('Finalisasi & kunci nilai')
        ->assertDontSee('SHA-256')
        ->assertDontSee('Tanda tangani');

    $nilai = FinalGrade::query()->where('ta_group_id', $k['grup']->id)->get()->keyBy('student_id');
    expect($nilai)->toHaveCount(2)
        ->and($nilai[$a]->status)->toBe('finalized')
        ->and($nilai[$a]->finalized_by)->toBe($k['koordinator']->id)
        ->and($nilai[$a]->finalized_at)->not->toBeNull()
        ->and($nilai[$a]->published_at)->toBeNull()
        ->and((float) $nilai[$a]->final_score)->toBe(84.3)->and($nilai[$a]->letter)->toBe('A')
        ->and($nilai[$b]->letter)->toBe('AB')
        ->and($nilai[$a]->decision_history[0]['action'])->toBe('finalize');

    // Setelah finalisasi, nilai administrasi tidak dapat diubah lagi.
    $halaman->call('ubah', 'ta_1')->assertSet('galat', 'Nilai akhir fase ini sudah difinalisasi, sehingga nilai administrasi tidak dapat diubah.');
    Livewire::test(FinalGradeIndexPage::class)->assertSee('Difinalisasi');
});

it('membekukan angka dan grade setelah finalisasi walau data sumber atau skala berubah', function (): void {
    $k = NilaiAkhirKelompok::buat();
    [$a] = $k['mahasiswa'];
    halamanFinalisasi($k)->call('finalisasi');

    DB::table('administration_scores')->where('student_id', $a)->update(['score' => 0]);
    NilaiAkhirKelompok::aturSkala($k['grup'], [['A', 4.0, 95, 100, false], ['D', 1.0, 0, 94.99, true]]);

    $baris = halamanFinalisasi($k, isiAdministrasi: false)->viewData('group')['gradeRecap']['rows'][$a]['ta_1'];
    expect($baris['display'])->toBe(85)->and($baris['letter'])->toBe('A')->and($baris['raw'])->toBe(84.3);
});

it('menolak finalisasi dan menyebut syarat yang kurang (AC-F10.4-03)', function (): void {
    // Nilai dosen belum terkunci dan nilai administrasi belum diisi.
    $k = NilaiAkhirKelompok::buat(denganNilaiDosen: false);

    halamanFinalisasi($k, isiAdministrasi: false)
        ->assertSee('Belum dapat difinalisasi:')
        ->assertSee('Nilai administrasi TA-I belum terisi.')
        ->call('finalisasi')
        ->assertSet('galat', 'Nilai akhir belum dapat difinalisasi. Nilai administrasi TA-I belum terisi untuk semua mahasiswa. Komponen TA-I belum tersedia: Nilai Sidang, Nilai Bimbingan, Nilai Administrasi.')
        ->assertDontSee('Publikasikan ke mahasiswa');

    // Nilai administrasi terisi, tetapi nilai dosen tetap belum ada.
    halamanFinalisasi($k)
        ->call('finalisasi')
        ->assertSet('galat', 'Nilai akhir belum dapat difinalisasi. Komponen TA-I belum tersedia: Nilai Sidang, Nilai Bimbingan.');

    expect(FinalGrade::query()->where('ta_group_id', $k['grup']->id)->where('status', '!=', 'draft')->count())->toBe(0);
});

it('mempublikasikan nilai yang sudah difinalisasi dan memberi tahu mahasiswa', function (): void {
    $k = NilaiAkhirKelompok::buat();

    $halaman = halamanFinalisasi($k)
        ->call('publikasikan')
        ->assertSet('galat', 'Nilai akhir harus difinalisasi sebelum dipublikasikan.');
    expect(FinalGrade::query()->where('ta_group_id', $k['grup']->id)->where('status', 'published')->count())->toBe(0);

    $halaman->call('finalisasi')
        ->call('bukaDialog', 'publikasi')
        ->assertSee('Publikasikan nilai ke mahasiswa?')
        ->assertSee('Mahasiswa TAIF-1 menerima notifikasi')
        ->call('publikasikan')
        ->assertSet('galat', null)
        ->assertSee('Dipublikasikan ke mahasiswa')
        ->assertDontSee('Publikasikan nilai ke mahasiswa?');

    $nilai = FinalGrade::query()->where('ta_group_id', $k['grup']->id)->get();
    expect($nilai)->toHaveCount(2)
        ->and($nilai->every(fn (FinalGrade $n): bool => $n->status === 'published' && $n->published_at !== null))->toBeTrue()
        ->and(collect($nilai[0]->decision_history)->pluck('action')->all())->toBe(['finalize', 'publish']);

    $this->pemberitahu->shouldHaveReceived('notifyGroup')->withArgs(fn (int $groupId, array $roles, NotificationData $data): bool => $groupId === (int) $k['grup']->id
        && $roles === [GroupRole::Member] && $data->type === 'final_grade_published' && $data->routeName === 'm2.final-grades.mine')->once();

    $halaman->call('publikasikan')->assertSet('galat', 'Nilai akhir kelompok ini sudah dipublikasikan.');
    $halaman->call('finalisasi')->assertSet('galat', 'Nilai akhir belum dapat difinalisasi. Nilai akhir kelompok ini sudah difinalisasi.');
    $this->pemberitahu->shouldHaveReceived('notifyGroup')->once();

    $daftar = Livewire::test(FinalGradeIndexPage::class)->assertSee('Dipublikasikan');
    expect($daftar->viewData('publishedCount'))->toBe(1);
});

it('mengunci halaman Nilai mahasiswa sampai nilai dipublikasikan (AC-F10.4-02)', function (): void {
    $k = NilaiAkhirKelompok::buat();
    [$a, $b] = $k['mahasiswa'];
    $halaman = halamanFinalisasi($k);

    $this->actingAs(User::query()->findOrFail($a));
    Livewire::test(StudentFinalGradePage::class)->assertSee('Menu terkunci')->assertSee('Tersedia setelah nilai dipublikasikan Koordinator.')->assertDontSee('Grade');

    // Finalisasi saja belum membuka nilai bagi mahasiswa.
    $this->actingAs($k['koordinator']);
    $halaman->call('finalisasi');
    $this->actingAs(User::query()->findOrFail($a));
    Livewire::test(StudentFinalGradePage::class)->assertSee('Menu terkunci')->assertDontSee('Nilai Tugas Akhir');

    $this->actingAs($k['koordinator']);
    $halaman->call('publikasikan');

    $this->actingAs(User::query()->findOrFail($a));
    Livewire::test(StudentFinalGradePage::class)
        ->assertDontSee('Menu terkunci')
        ->assertSee('Nilai Tugas Akhir')
        ->assertSee('Nilai akhir TA-I · Sidang TA-I')
        ->assertSee('85')
        ->assertSee('Grade A')
        ->assertSee('Lulus')
        ->assertDontSee('batas lulus tiap fase') // temuan demo 38
        ->assertSee('Nilai terkunci saat finalisasi')
        ->assertDontSee('Nilai Sidang')   // rincian komponen hanya untuk Koordinator dan penilai
        ->assertDontSee('84,3')
        ->assertDontSee('SHA-256');

    $this->actingAs(User::query()->findOrFail($b));
    Livewire::test(StudentFinalGradePage::class)->assertSee('80')->assertSee('Grade AB')->assertDontSee('Grade A ');
});

it('hanya membuka halaman Nilai untuk mahasiswa dan hanya menampilkan nilainya sendiri', function (): void {
    $this->get('/nilai-saya')->assertRedirect('/login');

    $k = NilaiAkhirKelompok::buat();
    halamanFinalisasi($k)->call('finalisasi')->call('publikasikan');

    $this->actingAs($k['koordinator']);
    Livewire::test(StudentFinalGradePage::class)->assertForbidden();
    $this->actingAs(User::query()->findOrFail($k['ruang']['r']['lecturers']['supervisor_1']));
    Livewire::test(StudentFinalGradePage::class)->assertForbidden();

    $this->actingAs(Seed::user(AccountType::Student, $k['grup']->study_program_id));
    Livewire::test(StudentFinalGradePage::class)->assertSee('Menu terkunci')->assertDontSee('Grade A');
});

it('tidak merekap fase yang tidak punya kegiatan sidang, tetapi tetap dapat memfinalisasi fase lainnya', function (): void {
    $k = NilaiAkhirKelompok::buat();
    [$a, $b] = $k['mahasiswa'];
    // Komponen TA-II ada di konfigurasi, tetapi prodi ini tidak punya kegiatan sidang pada fase TA-II.
    Modul2FinalGradeDemoSeeder::komponenAdministrasi((int) $k['grup']->study_program_id, (int) $k['grup']->academic_period_id);

    $halaman = halamanFinalisasi($k)
        ->assertSee('Fase TA-II tidak memiliki kegiatan sidang pada Konfigurasi Prodi, sehingga nilai akhirnya tidak direkap.')
        ->assertSee('Nilai administrasi TA-II belum terisi.')
        ->set('skor.ta_2', [$a => '70', $b => '70'])->call('simpan', 'ta_2')
        ->assertDontSee('Belum dapat difinalisasi')
        ->call('finalisasi')
        ->assertSet('galat', null);

    expect(FinalGrade::query()->where('ta_group_id', $k['grup']->id)->pluck('phase')->map(fn ($p): string => $p->value)->unique()->values()->all())->toBe(['ta_1'])
        ->and(FinalGrade::query()->where('ta_group_id', $k['grup']->id)->where('status', 'finalized')->count())->toBe(2)
        ->and($halaman->viewData('group')['gradeState'])->toBe('finalized');
});
