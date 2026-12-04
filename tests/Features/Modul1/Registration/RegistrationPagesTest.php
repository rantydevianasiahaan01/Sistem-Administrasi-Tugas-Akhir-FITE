<?php

declare(strict_types=1);

// Pendaftaran TA lewat web (FR-M02-01…04): mahasiswa mengisi syarat + bukti, menyimpan draf, mengajukan;
// Koordinator memverifikasi (Layak / Perlu perbaikan / Tidak layak); mahasiswa mengajukan ulang;
// BAAF hanya melihat lintas prodi.

use App\Models\AccountType;
use App\Modules\Modul1\Features\Registration\Livewire\StudentRegistration;
use App\Modules\Modul1\Features\Registration\Livewire\VerificationQueue;
use App\Modules\Modul1\Features\Registration\Models\TaRegistration;
use App\Modules\Modul1\Features\Registration\Services\RegistrationSubmissionService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Features\Modul1\Support\Seed;
use Tests\TestCase;

uses(TestCase::class, DatabaseTransactions::class);

beforeEach(function () {
    Seed::bindRealReaders();
    Storage::fake('local');
    $this->if = Seed::program('IF');
    $this->period = Seed::period($this->if);
    $this->sks = Seed::requirement($this->if, $this->period, 'Jumlah sks lulus', 'number', '110');
    $this->perilaku = Seed::requirement($this->if, $this->period, 'Nilai Perilaku', 'letter', 'B');
    DB::table('eligibility_requirements')->whereIn('id', [$this->sks, $this->perilaku])->update(['requires_proof' => false]);
    $this->mhs = Seed::user(AccountType::Student, $this->if);
    $this->koor = Seed::user(AccountType::Coordinator, $this->if);
    $this->baaf = Seed::user(AccountType::Baaf);
});

function isiPendaftaran($test, array $values): void
{
    $test->actingAs($test->mhs);
    Livewire::test(StudentRegistration::class)
        ->call('saveDraft')
        ->set("values.{$test->sks}.value", $values[0])
        ->set("values.{$test->perilaku}.value", $values[1])
        ->call('submit')
        ->assertHasNoErrors()
        ->assertSee('diajukan');
}

it('mahasiswa membuat draf, mengajukan; Koordinator menyatakan Layak; mahasiswa melihat hasil', function () {
    isiPendaftaran($this, ['118', 'ab']);
    $r = TaRegistration::query()->where('student_id', $this->mhs->id)->firstOrFail();
    expect($r->status)->toBe('pending')->and($r->items()->where('eligibility_requirement_id', $this->perilaku)->value('value'))->toBe('AB');

    $this->actingAs($this->koor)->get('/verifikasi-pendaftaran')->assertOk()->assertSee($this->mhs->name);
    $this->actingAs($this->koor);
    Livewire::test(VerificationQueue::class)
        ->call('open', $r->id)
        ->assertSet("checks.{$this->sks}.check_result", 'met')       // saran otomatis 118 ≥ 110
        ->assertSet('decision', 'eligible')
        ->call('decide')
        ->assertSee('Layak');
    expect($r->refresh()->status)->toBe('eligible');

    $this->actingAs($this->mhs)->get('/pendaftaran')->assertOk()->assertSee('Status &amp; Riwayat Kelayakan', false)->assertSee('Keputusan Koordinator TA');
});

it('isian wajib lengkap dan sesuai jenis sebelum diajukan', function () {
    $this->actingAs($this->mhs);
    Livewire::test(StudentRegistration::class)->call('saveDraft')
        ->set("values.{$this->sks}.value", 'banyak')
        ->call('submit')
        ->assertHasErrors(["items.{$this->sks}.value", "items.{$this->perilaku}.value"]);
    expect(TaRegistration::query()->where('student_id', $this->mhs->id)->value('status'))->toBe('draft');
});

it('Perlu perbaikan: alasan + item ditandai, lalu mahasiswa mengajukan ulang', function () {
    isiPendaftaran($this, ['100', 'C']);
    $r = TaRegistration::query()->where('student_id', $this->mhs->id)->firstOrFail();

    $this->actingAs($this->koor);
    Livewire::test(VerificationQueue::class)->call('open', $r->id)
        ->assertSet('decision', 'needs_fix')
        ->set("checks.{$this->sks}.needs_fix", true)
        ->call('decide')->assertSet('problem', fn ($p) => str_contains((string) $p, 'Alasan wajib'))
        ->set('reason', 'Transkrip belum memenuhi 110 sks, unggah transkrip terbaru.')
        ->call('decide')->assertSee('Perlu perbaikan');
    expect($r->refresh()->status)->toBe('needs_fix');

    $this->actingAs($this->mhs);
    Livewire::test(StudentRegistration::class)->assertSee('Transkrip belum memenuhi 110 sks')
        ->set("values.{$this->sks}.value", '112')->set("values.{$this->perilaku}.value", 'B')
        ->call('submit')->assertSee('diajukan ulang');
    expect($r->refresh()->status)->toBe('pending')
        ->and(collect($r->decision_history)->pluck('event')->all())->toBe(['submitted', 'decided', 'resubmitted']);
});

it('bukti wajib diunggah bila diminta; berkas bukti tersimpan lewat fitur Files', function () {
    DB::table('eligibility_requirements')->where('id', $this->sks)->update(['requires_proof' => true]);
    $service = app(RegistrationSubmissionService::class);
    $r = $service->currentFor($this->mhs);
    $service->save($r, $this->mhs, [$this->sks => ['value' => '120'], $this->perilaku => ['value' => 'A']]);
    expect(fn () => $service->submit($r->refresh(), $this->mhs))->toThrow(ValidationException::class);

    $path = tempnam(sys_get_temp_dir(), 'reg');
    file_put_contents($path, "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF\n");
    $service->save($r, $this->mhs, [$this->sks => ['value' => '120', 'proof' => new UploadedFile($path, 'transkrip.pdf', null, null, true)]]);
    expect($service->submit($r->refresh(), $this->mhs)->status)->toBe('pending')
        ->and(DB::table('files')->where('id', $r->items()->where('eligibility_requirement_id', $this->sks)->value('proof_file_id'))->value('original_name'))->toBe('transkrip.pdf');
});

it('hak akses: BAAF hanya melihat, mahasiswa tidak bisa membuka antrean, Koordinator prodi lain tidak bisa memutuskan', function () {
    isiPendaftaran($this, ['118', 'A']);
    $r = TaRegistration::query()->where('student_id', $this->mhs->id)->firstOrFail();

    $this->actingAs($this->baaf)->get('/pendaftaran-ta')->assertOk()->assertSee('hanya melihat')->assertSee($this->mhs->name);
    $this->actingAs($this->mhs)->get('/verifikasi-pendaftaran')->assertForbidden();

    $koorTe = Seed::user(AccountType::Coordinator, Seed::program('TE'));
    $this->actingAs($koorTe);
    Livewire::test(VerificationQueue::class)->assertDontSee($this->mhs->name)->call('open', $r->id)->assertForbidden();
});
