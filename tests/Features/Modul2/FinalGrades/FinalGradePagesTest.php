<?php

declare(strict_types=1);

use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul2\Features\FinalGrades\Livewire\FinalGradeGroupPage;
use App\Modules\Modul2\Features\FinalGrades\Livewire\FinalGradeIndexPage;
use App\Modules\Modul2\Features\FinalGrades\Models\AdministrationScore;
use App\Modules\Modul2\Features\FinalGrades\Services\FinalGradeWorkspace;
use Database\Seeders\Modul2FinalGradeDemoResetSeeder;
use Database\Seeders\Modul2FinalGradeDemoSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\Features\Modul1\Support\Seed;
use Tests\Features\Modul2\Support\RuangRubrik;
use Tests\TestCase;

// F10.1: halaman Nilai Akhir Koordinator TA pada PostgreSQL asli (skema dari schema/).
uses(TestCase::class, DatabaseTransactions::class);

beforeEach(function (): void {
    Storage::fake(config('modul1.files.disk', 'local'));
    $this->withoutVite();
});

/**
 * Kelompok TAIF-1 dengan satu kegiatan (Sidang TA-I, fase TA-I), dua mahasiswa, dan komponen administrasi TA-I serta TA-II.
 *
 * @return array{ruang: array, grup: object, koordinator: User, mahasiswa: list<int>}
 */
function kelompokNilaiAkhir(bool $selesai = true): array
{
    $ruang = RuangRubrik::buat();
    $grup = DB::table('ta_groups')->where('id', $ruang['r']['groupId'])->first();
    Modul2FinalGradeDemoSeeder::komponenAdministrasi((int) $grup->study_program_id, (int) $grup->academic_period_id);

    if ($selesai) {
        tutupSidangNilaiAkhir($ruang);
    }

    return [
        'ruang' => $ruang,
        'grup' => $grup,
        'koordinator' => User::query()->findOrFail(Seed::user(AccountType::Coordinator, $grup->study_program_id)->id),
        'mahasiswa' => $ruang['students'],
    ];
}

/** Keputusan "Lulus Tanpa Perbaikan" pada jadwal ruang uji. */
function tutupSidangNilaiAkhir(array $ruang): void
{
    $r = $ruang['r'];
    $berkas = (int) DB::table('files')->insertGetId([
        'original_name' => 'ba.pdf', 'stored_name' => 'ba.pdf', 'path' => 'ba-'.$r['scheduleId'].'.pdf', 'mime_type' => 'application/pdf',
        'size' => 10, 'checksum_sha256' => str_repeat('c', 64), 'uploaded_by' => $r['lecturers']['supervisor_1'], 'uploaded_at' => now(),
    ]);
    $nomor = 'BA-UJI-'.$r['scheduleId'];
    $beritaAcara = (int) DB::table('minutes_submissions')->insertGetId([
        'assessment_schedule_id' => $r['scheduleId'], 'version' => 1, 'minutes_number' => $nomor, 'outcome' => 'passed_without_revision',
        'file_id' => $berkas, 'submitted_by' => $r['lecturers']['supervisor_1'], 'submitted_at' => now(),
    ]);
    DB::table('assessment_results')->insert([
        'assessment_schedule_id' => $r['scheduleId'], 'outcome' => 'passed_without_revision', 'minutes_number' => $nomor,
        'decided_by' => $r['lecturers']['supervisor_1'], 'decided_at' => now(), 'minutes_submission_id' => $beritaAcara,
    ]);
}

function halamanKelompok(array $k): Testable
{
    test()->actingAs($k['koordinator']);

    return Livewire::test(FinalGradeGroupPage::class, ['kode' => 'TAIF-1']);
}

it('mengarahkan tamu ke login dan menolak selain Koordinator TA', function (): void {
    $this->get('/nilai-akhir')->assertRedirect('/login');
    $this->get('/nilai-akhir/TAIF-1')->assertRedirect('/login');

    $k = kelompokNilaiAkhir();
    $this->actingAs(User::query()->findOrFail($k['ruang']['r']['lecturers']['supervisor_1']));

    Livewire::test(FinalGradeIndexPage::class)->assertForbidden();
    Livewire::test(FinalGradeGroupPage::class, ['kode' => 'TAIF-1'])->assertForbidden();
});

it('melayani kedua halaman lewat HTTP untuk Koordinator dan menolak peran lain', function (): void {
    $k = kelompokNilaiAkhir();

    $this->actingAs($k['koordinator'])->get('/nilai-akhir')->assertOk()->assertSee('Daftar kelompok TA')->assertSee('TAIF-1');
    $this->get('/nilai-akhir/taif-1')->assertOk()->assertSee('Nilai Akhir · TAIF-1')->assertSee('1 · Nilai administrasi');
    $this->get('/nilai-akhir/TAIF-99')->assertNotFound();

    $this->actingAs($k['ruang']['r']['student'])->get('/nilai-akhir')->assertForbidden();
    $this->actingAs(Seed::user(AccountType::Baaf))->get('/nilai-akhir')->assertForbidden();
});

it('mendaftar kelompok prodi beserta kemajuan dan status nilainya', function (): void {
    $k = kelompokNilaiAkhir();
    $this->actingAs($k['koordinator']);

    Livewire::test(FinalGradeIndexPage::class)
        ->assertSee('Nilai Akhir ·')
        ->assertSee('Selesai Sidang TA-I')
        ->assertSee('TAIF-1')
        ->assertSee('Sidang TA-I selesai')
        ->assertSee('Siap input nilai')
        ->assertSee('Pratinjau')
        ->assertDontSee('Belum dapat diproses');

    expect(app(FinalGradeWorkspace::class)->readyCount((int) $k['grup']->study_program_id))->toBe(1);
});

it('menandai kelompok yang belum menyelesaikan kegiatan terakhir sebagai belum dapat diproses', function (): void {
    $k = kelompokNilaiAkhir(selesai: false);
    $this->actingAs($k['koordinator']);

    Livewire::test(FinalGradeIndexPage::class)
        ->assertSee('Sidang TA-I · Terjadwal')
        ->assertSee('Belum dapat diproses')
        ->assertDontSee('Siap input nilai');

    halamanKelompok($k)
        ->assertSee('Kelompok belum menyelesaikan Sidang TA-I')
        ->assertSee('Terkunci: nilai administrasi dapat diinput setelah kelompok menyelesaikan Sidang TA-I.')
        ->assertDontSee('Simpan nilai administrasi')
        ->set('skor.ta_1', array_fill_keys($k['mahasiswa'], 80))
        ->call('simpan', 'ta_1')
        ->assertSet('galat', 'Nilai administrasi dapat diinput setelah kelompok menyelesaikan kegiatan asesmen terakhir.');

    expect(AdministrationScore::query()->where('ta_group_id', $k['grup']->id)->count())->toBe(0);
});

it('menyimpan nilai administrasi dan catatan per mahasiswa untuk satu fase (AC-F10.1-01)', function (): void {
    $k = kelompokNilaiAkhir();
    [$a, $b] = $k['mahasiswa'];

    halamanKelompok($k)
        ->assertSee('Kelompok sudah menyelesaikan Sidang TA-I. Nilai akhir dapat diproses.')
        ->assertSee('Simpan nilai administrasi TA-I')
        ->assertSee('Simpan nilai administrasi TA-II')
        ->set("skor.ta_1.{$a}", '85')->set("catatan.ta_1.{$a}", 'Berkas lengkap dan tepat waktu.')
        ->set("skor.ta_1.{$b}", '82.5')
        ->call('simpan', 'ta_1')
        ->assertHasNoErrors()
        ->assertSet('berhasil', 'Nilai administrasi TA-I tersimpan.')
        ->assertSee('Berkas lengkap dan tepat waktu.')
        ->assertSee('82,5')
        ->assertSee('Ubah nilai administrasi TA-I')
        ->assertDontSee('Skor administrasi TA-I untuk') // form TA-I berganti menjadi tabel tersimpan
        ->assertSee('Simpan nilai administrasi TA-II');

    $baris = AdministrationScore::query()->where('ta_group_id', $k['grup']->id)->orderBy('student_id')->get()->keyBy('student_id');
    expect($baris)->toHaveCount(2)
        ->and((float) $baris[$a]->score)->toBe(85.0)
        ->and($baris[$a]->note)->toBe('Berkas lengkap dan tepat waktu.')
        ->and($baris[$a]->phase->value)->toBe('ta_1')
        ->and($baris[$a]->entered_by)->toBe($k['koordinator']->id)
        ->and((float) $baris[$b]->score)->toBe(82.5)
        ->and($baris[$b]->note)->toBeNull();
});

it('menolak skor di luar rentang atau kosong tanpa menyimpan apa pun (AC-F10.1-02)', function (): void {
    $k = kelompokNilaiAkhir();
    [$a, $b] = $k['mahasiswa'];

    halamanKelompok($k)
        ->set("skor.ta_1.{$a}", '101')
        ->call('simpan', 'ta_1')
        ->assertHasErrors(["skor.ta_1.{$a}", "skor.ta_1.{$b}"])
        ->assertSee('Skor administrasi harus di antara 0 dan 100.')
        ->assertSee('Skor administrasi wajib diisi.')
        ->set("skor.ta_1.{$a}", '-5')->set("skor.ta_1.{$b}", '70')
        ->call('simpan', 'ta_1')
        ->assertHasErrors(["skor.ta_1.{$a}"])
        ->assertHasNoErrors(["skor.ta_1.{$b}"]);

    expect(AdministrationScore::query()->where('ta_group_id', $k['grup']->id)->count())->toBe(0);
});

it('membolehkan perubahan nilai administrasi selama nilai akhir belum difinalisasi (AC-F10.1-03)', function (): void {
    $k = kelompokNilaiAkhir();
    [$a, $b] = $k['mahasiswa'];

    halamanKelompok($k)
        ->set('skor.ta_2', [$a => '80', $b => '75'])
        ->call('simpan', 'ta_2')
        ->call('ubah', 'ta_2')
        ->assertSet("skor.ta_2.{$a}", '80')
        ->assertSee('Batal')
        ->set("skor.ta_2.{$a}", '90')->set("catatan.ta_2.{$a}", 'Koreksi setelah berkas dilengkapi.')
        ->call('simpan', 'ta_2')
        ->assertHasNoErrors()
        ->assertSee('Koreksi setelah berkas dilengkapi.');

    $baris = AdministrationScore::query()->where('ta_group_id', $k['grup']->id)->where('phase', 'ta_2')->get()->keyBy('student_id');
    expect($baris)->toHaveCount(2)
        ->and((float) $baris[$a]->score)->toBe(90.0)
        ->and((float) $baris[$b]->score)->toBe(75.0);
});

it('menolak perubahan setelah nilai akhir fase tersebut difinalisasi (AC-F10.1-03)', function (): void {
    $k = kelompokNilaiAkhir();
    [$a, $b] = $k['mahasiswa'];
    $halaman = halamanKelompok($k)->set('skor.ta_1', [$a => '80', $b => '75'])->call('simpan', 'ta_1');

    // Menyimpan nilai administrasi sudah membuat baris draf (F10.2); di sini baris itu difinalisasi.
    DB::table('final_grades')->updateOrInsert(
        ['student_id' => $a, 'phase' => 'ta_1'],
        ['ta_group_id' => $k['grup']->id, 'academic_period_id' => $k['grup']->academic_period_id,
            'final_score' => 80, 'letter' => 'AB', 'status' => 'finalized', 'finalized_by' => $k['koordinator']->id, 'finalized_at' => now()],
    );

    $halaman->call('ubah', 'ta_1')
        ->assertSet('galat', 'Nilai akhir fase ini sudah difinalisasi, sehingga nilai administrasi tidak dapat diubah.')
        ->assertSee('nilai administrasi tidak dapat diubah')
        ->assertDontSee('Ubah nilai administrasi TA-I')
        ->set("skor.ta_1.{$a}", '10')
        ->call('simpan', 'ta_1');

    expect((float) AdministrationScore::query()->where('student_id', $a)->where('phase', 'ta_1')->value('score'))->toBe(80.0);
});

it('menandai nilai administrasi terisi setelah semua fase tersimpan', function (): void {
    $k = kelompokNilaiAkhir();
    [$a, $b] = $k['mahasiswa'];

    halamanKelompok($k)
        ->set('skor.ta_1', [$a => '80', $b => '75'])->call('simpan', 'ta_1')
        ->set('skor.ta_2', [$a => '85', $b => '70'])->call('simpan', 'ta_2')
        ->assertDontSee('Simpan nilai administrasi');

    Livewire::test(FinalGradeIndexPage::class)->assertSee('Nilai administrasi terisi')->assertDontSee('Siap input nilai');
    expect(app(FinalGradeWorkspace::class)->readyCount((int) $k['grup']->study_program_id))->toBe(0);
});

it('memberi tahu bila komponen administrasi suatu fase belum dikonfigurasi', function (): void {
    $k = kelompokNilaiAkhir();
    DB::table('assessment_components')->where('study_program_id', $k['grup']->study_program_id)->where('phase', 'ta_2')->where('responsible_role', 'coordinator')->delete();

    halamanKelompok($k)
        ->assertSee('Komponen nilai administrasi TA-II belum dikonfigurasi pada Konfigurasi Prodi')
        ->assertSee('Simpan nilai administrasi TA-I')
        ->assertDontSee('Simpan nilai administrasi TA-II')
        ->set('skor.ta_2', array_fill_keys($k['mahasiswa'], 80))
        ->call('simpan', 'ta_2')
        ->assertSet('galat', 'Komponen nilai administrasi fase ini belum dikonfigurasi pada Konfigurasi Prodi.');
});

it('membatasi Koordinator pada kelompok prodinya sendiri', function (): void {
    $k = kelompokNilaiAkhir();
    $prodiLain = Seed::program('XL'.random_int(100, 999));
    Seed::period($prodiLain);
    $this->actingAs(User::query()->findOrFail(Seed::user(AccountType::Coordinator, $prodiLain)->id));

    Livewire::test(FinalGradeIndexPage::class)->assertDontSee('TAIF-1')->assertSee('Belum ada kelompok TA pada periode aktif prodi ini.');
    Livewire::test(FinalGradeGroupPage::class, ['kode' => 'TAIF-1'])->assertNotFound();
});

it('menampilkan komponen sidang (NS, NB, nilai sementara) dari nilai dosen yang terkunci', function (): void {
    $ruang = RuangRubrik::buat();
    foreach (['supervisor_1' => 80, 'supervisor_2' => 80, 'examiner_1' => 90, 'examiner_2' => 90] as $peran => $nilai) {
        RuangRubrik::kirimNilai($ruang, $peran, $nilai);
    }
    tutupSidangNilaiAkhir($ruang);
    $grup = DB::table('ta_groups')->where('id', $ruang['r']['groupId'])->first();
    $this->actingAs(User::query()->findOrFail(Seed::user(AccountType::Coordinator, $grup->study_program_id)->id));

    Livewire::test(FinalGradeGroupPage::class, ['kode' => 'TAIF-1'])
        ->assertSee('Komponen Sidang TA-I')
        ->assertSee('Bimbingan TA-I')
        ->assertSee('Nilai sementara')
        ->assertSee('87'); // NS = 0,15·80·2 + 0,35·90·2 = 87
});

it('menyiapkan dan membatalkan data contoh lewat seeder', function (): void {
    $k = kelompokNilaiAkhir(selesai: false);
    DB::table('assessment_components')->where('study_program_id', $k['grup']->study_program_id)->where('responsible_role', 'coordinator')->delete();

    (new Modul2FinalGradeDemoSeeder)->run((int) $k['grup']->id);

    expect(DB::table('assessment_components')->where('study_program_id', $k['grup']->study_program_id)->where('responsible_role', 'coordinator')->count())->toBe(2)
        ->and((float) DB::table('assessment_components')->where('study_program_id', $k['grup']->study_program_id)->where('phase', 'ta_1')->whereNull('parent_id')->sum('weight'))->toBe(100.0)
        ->and(DB::table('assessment_results')->where('assessment_schedule_id', $k['ruang']['r']['scheduleId'])->value('outcome'))->toBe('passed_without_revision');

    [$a, $b] = $k['mahasiswa'];
    halamanKelompok($k)->set('skor.ta_1', [$a => '85', $b => '82'])->set('catatan.ta_1', [$a => 'Berkas lengkap dan tepat waktu.'])
        ->call('simpan', 'ta_1')->assertHasNoErrors()->assertSee('Berkas lengkap dan tepat waktu.');

    (new Modul2FinalGradeDemoResetSeeder)->run((int) $k['grup']->id);

    expect(DB::table('assessment_results')->where('assessment_schedule_id', $k['ruang']['r']['scheduleId'])->exists())->toBeFalse()
        ->and(AdministrationScore::query()->where('ta_group_id', $k['grup']->id)->count())->toBe(0)
        ->and(DB::table('assessment_submissions')->where('ta_group_id', $k['grup']->id)->value('status'))->toBe('scheduled');
});

it('daftar kelompok: Kemajuan asesmen satu baris dan kolom berlebar tetap (temuan demo 34)', function (): void {
    $k = kelompokNilaiAkhir();
    $this->actingAs($k['koordinator']);

    $html = Livewire::test(FinalGradeIndexPage::class)->html();

    expect($html)->toContain('table-fixed')
        ->and($html)->toContain('flex-nowrap items-center gap-x-3 whitespace-nowrap')
        ->and($html)->not->toContain('flex flex-wrap items-center gap-x-3 gap-y-1');
});

it('nilai administrasi: nama + NIM, tanpa Isi contoh, konfirmasi sebelum simpan, tombol Ubah jelas (temuan demo 35-37)', function (): void {
    $k = kelompokNilaiAkhir();
    [$a, $b] = $k['mahasiswa'];
    $nim = User::query()->findOrFail($a)->username;

    $halaman = halamanKelompok($k)
        ->assertSee($nim)
        ->assertDontSee('Isi contoh (demo)')
        ->set('skor.ta_1', [$a => '80', $b => '75'])
        ->call('mintaSimpan', 'ta_1')
        ->assertHasNoErrors()
        ->assertSet('konfirmasiSimpan', 'ta_1')
        ->assertSee('Simpan nilai administrasi TA-I?')
        ->call('batalSimpan')
        ->assertSet('konfirmasiSimpan', null);

    expect(AdministrationScore::query()->where('ta_group_id', $k['grup']->id)->count())->toBe(0);

    // Isian tidak sah tidak membuka dialog.
    $halaman->set('skor.ta_1', [$a => '150', $b => '75'])->call('mintaSimpan', 'ta_1')
        ->assertHasErrors()->assertSet('konfirmasiSimpan', null);

    $html = $halaman->set('skor.ta_1', [$a => '80', $b => '75'])->call('mintaSimpan', 'ta_1')->call('simpan', 'ta_1')
        ->assertSet('konfirmasiSimpan', null)
        ->assertSee('Nilai administrasi TA-I tersimpan.')
        ->assertSee('Ubah nilai administrasi TA-I')
        ->html();

    // Tombol bergaris yang jelas, bukan teks tautan.
    expect(preg_match('/<button[^>]*wire:click="ubah\(\'ta_1\'\)"[^>]*>/', $html, $m))->toBe(1)
        ->and($m[0])->toContain('rounded-lg border border-fite-primary');

    expect(AdministrationScore::query()->where('ta_group_id', $k['grup']->id)->where('phase', 'ta_1')->count())->toBe(2);
});
