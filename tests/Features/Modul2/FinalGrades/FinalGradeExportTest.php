<?php

declare(strict_types=1);

use App\Contracts\Modul1\Notifications\NotificationService;
use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul2\Features\FinalGrades\Livewire\FinalGradeGroupPage;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use OpenSpout\Reader\XLSX\Reader;
use Tests\Features\Modul1\Support\Seed;
use Tests\Features\Modul2\Support\NilaiAkhirKelompok;
use Tests\TestCase;

// F10.5: ekspor nilai akhir final ke Excel (PostgreSQL asli, berkas dibaca ulang dengan OpenSpout).
uses(TestCase::class, DatabaseTransactions::class);

beforeEach(function (): void {
    Storage::fake(config('modul1.files.disk', 'local'));
    $this->withoutVite();
    app()->instance(NotificationService::class, Mockery::spy(NotificationService::class));
});

/** Isi nilai administrasi TA-I (90 dan 60) lalu finalisasi; publikasikan bila diminta. */
function finalkanNilai(array $k, bool $publikasi = false): void
{
    [$a, $b] = $k['mahasiswa'];
    test()->actingAs($k['koordinator']);
    $halaman = Livewire::test(FinalGradeGroupPage::class, ['kode' => 'TAIF-1'])
        ->set('skor.ta_1', [$a => '90', $b => '60'])->call('simpan', 'ta_1')->call('finalisasi')->assertSet('galat', null);
    if ($publikasi) {
        $halaman->call('publikasikan');
    }
}

/** Baris data setelah baris judul kolom. */
function barisData(array $baris): array
{
    $kepala = collect($baris)->search(fn (array $r): bool => ($r[0] ?? null) === 'No');

    return array_slice($baris, $kepala + 1);
}

/** @return list<list<mixed>> */
function bacaXlsx(string $path): array
{
    $reader = new Reader;
    $reader->open($path);
    $rows = [];
    foreach ($reader->getSheetIterator() as $sheet) {
        foreach ($sheet->getRowIterator() as $row) {
            $rows[] = $row->toArray();
        }
    }
    $reader->close();

    return $rows;
}

it('mengunduh Excel nilai final prodi Koordinator per periode (AC-F10.5-01)', function (): void {
    $k = NilaiAkhirKelompok::buat();
    finalkanNilai($k);
    [$a, $b] = $k['mahasiswa'];

    $respons = $this->actingAs($k['koordinator'])->get('/nilai-akhir/ekspor?periode='.$k['grup']->academic_period_id);

    $respons->assertOk()->assertDownload();
    expect($respons->headers->get('content-type'))->toContain('spreadsheetml');

    $baris = bacaXlsx($respons->baseResponse->getFile()->getPathname());
    expect($baris[0][0])->toContain('Nilai Akhir Tugas Akhir')
        ->and(collect($baris)->firstWhere(0, 'No'))->toBe(['No', 'NIM', 'Nama', 'Kelompok', 'Judul', 'Nilai TA-I', 'Grade TA-I', 'Nilai asli TA-I', 'Nilai TA-II', 'Grade TA-II', 'Nilai asli TA-II', 'Status']);

    $data = collect(barisData($baris))->keyBy(1);
    $nimA = User::query()->findOrFail($a)->username;
    $nimB = User::query()->findOrFail($b)->username;
    expect($data)->toHaveCount(2)
        ->and($data[$nimA][3])->toBe('TAIF-1')
        ->and($data[$nimA][5])->toBe(85)->and($data[$nimA][6])->toBe('A')->and((float) $data[$nimA][7])->toBe(84.3)
        ->and($data[$nimA][8])->toBe('')
        ->and($data[$nimA][11])->toBe('Difinalisasi')
        ->and($data[$nimB][5])->toBe(80)->and($data[$nimB][6])->toBe('AB');

    expect(DB::table('report_exports')->where('requested_by', $k['koordinator']->id)->first())
        ->type->toBe('final_grades')->status->toBe('done')
        ->study_program_id->toBe((int) $k['grup']->study_program_id)->academic_period_id->toBe((int) $k['grup']->academic_period_id);
});

it('memakai periode aktif bila periode tidak dipilih dan menandai nilai yang dipublikasikan', function (): void {
    $k = NilaiAkhirKelompok::buat();
    finalkanNilai($k, publikasi: true);

    $respons = $this->actingAs($k['koordinator'])->get('/nilai-akhir/ekspor')->assertOk()->assertDownload();
    expect(collect(barisData(bacaXlsx($respons->baseResponse->getFile()->getPathname())))->pluck(11)->unique()->all())->toBe(['Dipublikasikan']);
});

it('tidak mengekspor nilai draf dan menampilkan keterangan data kosong (AC-F10.5-03)', function (): void {
    $k = NilaiAkhirKelompok::buat();
    [$a, $b] = $k['mahasiswa'];
    $this->actingAs($k['koordinator']);
    Livewire::test(FinalGradeGroupPage::class, ['kode' => 'TAIF-1'])->set('skor.ta_1', [$a => '90', $b => '60'])->call('simpan', 'ta_1'); // hanya draf

    $this->from('/ekspor')->get('/nilai-akhir/ekspor?periode='.$k['grup']->academic_period_id)
        ->assertRedirect('/ekspor')
        ->assertSessionHas('error', fn (string $pesan): bool => str_contains($pesan, 'Belum ada nilai final pada periode'));

    $this->get('/ekspor')->assertSee('Belum ada nilai final pada periode');
    expect(DB::table('report_exports')->where('requested_by', $k['koordinator']->id)->count())->toBe(0);
});

it('menolak BAAF, dosen, mahasiswa, dan periode prodi lain (AC-F10.5-02)', function (): void {
    $this->get('/nilai-akhir/ekspor')->assertRedirect('/login');

    $k = NilaiAkhirKelompok::buat();
    finalkanNilai($k);
    $url = '/nilai-akhir/ekspor?periode='.$k['grup']->academic_period_id;

    $this->actingAs(Seed::user(AccountType::Baaf))->get($url)->assertForbidden();
    $this->actingAs(User::query()->findOrFail($k['ruang']['r']['lecturers']['supervisor_1']))->get($url)->assertForbidden();
    $this->actingAs(User::query()->findOrFail($k['mahasiswa'][0]))->get($url)->assertForbidden();

    $lain = Seed::program('XE'.random_int(100, 999));
    Seed::period($lain);
    $this->actingAs(Seed::user(AccountType::Coordinator, $lain))->get($url)->assertNotFound();
});

it('menyediakan tombol ekspor setelah finalisasi dan kartu Nilai akhir di halaman Ekspor', function (): void {
    $k = NilaiAkhirKelompok::buat();
    $this->actingAs($k['koordinator']);
    Livewire::test(FinalGradeGroupPage::class, ['kode' => 'TAIF-1'])->assertDontSee('Ekspor Excel untuk BAA');

    finalkanNilai($k);
    Livewire::test(FinalGradeGroupPage::class, ['kode' => 'TAIF-1'])->assertSee('Ekspor Excel untuk BAA')->assertSee('nilai-akhir/ekspor?periode=');

    // Pintu masuk harus berupa form biasa yang mengirim periode; tidak boleh ada direktif Blade yang lolos mentah ke HTML.
    $html = (string) $this->get('/ekspor')->assertOk()->assertSee('Nilai akhir')->assertSee('TA-I, TA-II, grade')->getContent();
    expect($html)->toContain('action="'.route('m2.final-grades.export').'"')
        ->toContain('name="periode"')
        ->toContain('value="'.$k['grup']->academic_period_id.'" selected')
        ->toContain('type="submit"')
        ->not->toContain('@js(')
        ->not->toContain('@selected');
});
