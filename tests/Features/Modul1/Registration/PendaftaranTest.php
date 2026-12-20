<?php

declare(strict_types=1);

// Registration S5 — FR-M01-05 (syarat kelayakan + alternatif), FR-M02-01 (draf, ajukan, jendela R7,
// satu pendaftaran per periode), FR-M02-02 (unggah bukti), FR-M02-04 (ajukan ulang + riwayat).
// Acuan: Route API v3 §5 (`CP/eligibility-requirements`), §6; BR-38 (jendela timeline).

use App\Contracts\Modul1\Files\FileAccessService;
use App\Models\AccountType;
use App\Modules\Modul1\Features\Registration\Livewire\EligibilityRequirements;
use App\Modules\Modul1\Features\Registration\Livewire\RegistrationForm;
use App\Modules\Modul1\Features\Registration\Livewire\VerificationShow;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use Tests\Features\Modul1\Support\Seed;

const REG_PDF = "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF\n";

function regPdf(string $name = 'bukti.pdf', string $extra = ''): UploadedFile
{
    $path = tempnam(sys_get_temp_dir(), 'reg');
    file_put_contents($path, REG_PDF.$extra);

    return new UploadedFile($path, $name, null, null, true);
}

function eligUrl(object $t, ?int $program = null, ?int $period = null): string
{
    return '/api/v1/config/study-programs/'.($program ?? $t->if).'/periods/'.($period ?? $t->period).'/eligibility-requirements';
}

/** Kegiatan timeline "Pendaftaran TA" dengan jendela Normal relatif terhadap sekarang (hari). */
function regWindow(object $t, int $openDays, int $closeDays, ?array $extra = null): void
{
    DB::table('timeline_activities')->insert([
        'academic_period_id' => $t->period, 'activity_type' => 'ta_activity', 'name' => 'Pendaftaran TA', 'week_number' => 1,
        'normal_open_at' => now()->addDays($openDays), 'normal_close_at' => now()->addDays($closeDays),
        'extra_open_at' => $extra ? now()->addDays($extra[0]) : null, 'extra_close_at' => $extra ? now()->addDays($extra[1]) : null,
        'created_at' => now(), 'updated_at' => now(),
    ]);
}

function myRegistration($test)
{
    Sanctum::actingAs($test->mhs, ['modul1:*']);

    return $test->getJson('/api/v1/me/registration');
}

beforeEach(function () {
    Seed::bindRealReaders();
    Storage::fake('local');
    $this->if = Seed::program('IF');
    $this->te = Seed::program('TE');
    $this->period = Seed::period($this->if);
    $this->periodTe = Seed::period($this->te);

    $this->koor = Seed::user(AccountType::Coordinator, $this->if);
    $this->koorTe = Seed::user(AccountType::Coordinator, $this->te);
    $this->baaf = Seed::user(AccountType::Baaf);
    $this->dosen = Seed::user(AccountType::Lecturer, $this->if);
    $this->mhs = Seed::user(AccountType::Student, $this->if, '11s22001');
    $this->mhs2 = Seed::user(AccountType::Student, $this->if);

    // Syarat asli lewat API Koordinator (FR-M01-05).
    Sanctum::actingAs($this->koor, ['modul1:*']);
    $this->sks = (int) $this->postJson(eligUrl($this), ['name' => 'SKS lulus', 'value_type' => 'number', 'min_value' => '110'])
        ->assertCreated()->json('data.id');
    $this->eng = (int) $this->postJson(eligUrl($this), [
        'name' => 'Sertifikat bahasa Inggris', 'value_type' => 'number',
        'alternatives' => [['name' => 'TOEFL ITP', 'min_value' => '450'], ['name' => 'IELTS', 'min_value' => '5.5']],
    ])->assertCreated()->json('data.id');
    $this->krs = (int) $this->postJson(eligUrl($this), ['name' => 'KRS semester berjalan', 'value_type' => 'file_only'])
        ->assertCreated()->json('data.id');
});

describe('syarat kelayakan (FR-M01-05)', function () {
    it('tipe nilai, minimum, alternatif (AC3); berkas saja selalu wajib bukti', function () {
        $this->getJson(eligUrl($this))->assertOk()->assertJsonCount(3, 'data')
            ->assertJsonPath('data.1.alternatives.1', ['name' => 'IELTS', 'min_value' => '5.5'])
            ->assertJsonPath('data.1.min_value', null)
            ->assertJsonPath('data.2.requires_proof', true);

        $this->postJson(eligUrl($this), ['name' => 'Nilai Metodologi', 'value_type' => 'letter', 'min_value' => 'bc', 'requires_proof' => false])
            ->assertCreated()->assertJsonPath('data.min_value', 'BC')->assertJsonPath('data.requires_proof', false);
    });

    it('validasi 422: nama ganda, minimum wajib, huruf tidak dikenal, alternatif tanpa minimum, berkas saja tanpa minimum', function () {
        $this->postJson(eligUrl($this), ['name' => 'sks LULUS', 'value_type' => 'number', 'min_value' => '100'])->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->postJson(eligUrl($this), ['name' => 'IPK', 'value_type' => 'number'])->assertUnprocessable()->assertJsonValidationErrors('min_value');
        $this->postJson(eligUrl($this), ['name' => 'Huruf', 'value_type' => 'letter', 'min_value' => 'F'])->assertUnprocessable()->assertJsonValidationErrors('min_value');
        $this->postJson(eligUrl($this), ['name' => 'Alt', 'value_type' => 'number', 'alternatives' => [['name' => 'X']]])
            ->assertUnprocessable()->assertJsonValidationErrors('alternatives.0.min_value');
        $this->postJson(eligUrl($this), ['name' => 'Berkas', 'value_type' => 'file_only', 'min_value' => '1'])->assertUnprocessable()->assertJsonValidationErrors('min_value');
    });

    it('hanya Koordinator prodi yang mengubah; MHS/DSN prodinya hanya melihat yang aktif; prodi lain 403', function () {
        foreach ([$this->koorTe, $this->baaf, $this->mhs] as $u) {
            Sanctum::actingAs($u, ['modul1:*']);
            $this->postJson(eligUrl($this), ['name' => 'X', 'value_type' => 'file_only'])->assertForbidden();
        }
        Sanctum::actingAs($this->koor, ['modul1:*']);
        $this->patchJson(eligUrl($this)."/{$this->krs}/status", ['is_active' => false])->assertOk()->assertJsonPath('data.is_active', false);

        Sanctum::actingAs($this->dosen, ['modul1:*']);
        $this->getJson(eligUrl($this))->assertOk()->assertJsonCount(2, 'data');
        Sanctum::actingAs($this->baaf, ['modul1:*']);
        $this->getJson(eligUrl($this))->assertOk()->assertJsonCount(3, 'data');
        Sanctum::actingAs($this->koorTe, ['modul1:*']);
        $this->getJson(eligUrl($this))->assertForbidden();
        Sanctum::actingAs($this->koor, ['modul1:*']);
        $this->getJson(eligUrl($this, $this->if, $this->periodTe))->assertNotFound();
    });

    it('ubah dan hapus; hapus 409 bila sudah dipakai pendaftaran', function () {
        $this->putJson(eligUrl($this)."/{$this->sks}", ['min_value' => '112'])->assertOk()->assertJsonPath('data.min_value', '112');

        Sanctum::actingAs($this->mhs, ['modul1:*']);
        $this->postJson('/api/v1/registrations')->assertCreated();

        Sanctum::actingAs($this->koor, ['modul1:*']);
        $this->deleteJson(eligUrl($this)."/{$this->sks}")->assertStatus(409)->assertJsonPath('reasons.0.code', 'requirement_in_use');
        $extra = (int) $this->postJson(eligUrl($this), ['name' => 'Tambahan', 'value_type' => 'file_only'])->json('data.id');
        $this->deleteJson(eligUrl($this)."/$extra")->assertNoContent();
    });
});

describe('pendaftaran mahasiswa (FR-M02-01, -02, -04)', function () {
    it('GET /me/registration: null sebelum mendaftar + syarat aktif + jendela; draf berisi satu item per syarat', function () {
        myRegistration($this)->assertOk()->assertJsonPath('data', null)
            ->assertJsonCount(3, 'meta.requirements')->assertJsonPath('meta.window.configured', false)->assertJsonPath('meta.window.open', true);

        $this->postJson('/api/v1/registrations')->assertCreated()
            ->assertJsonPath('data.status', 'draft')->assertJsonCount(3, 'data.items')->assertJsonPath('data.can_submit', true);
        $this->postJson('/api/v1/registrations')->assertStatus(409)->assertJsonPath('reasons.0.code', 'registration_exists');
        myRegistration($this)->assertJsonPath('data.status', 'draft');
    });

    it('hanya mahasiswa aktif yang mendaftar; 401 tanpa login', function () {
        app('auth')->forgetGuards(); // lepas login Sanctum dari beforeEach
        $this->postJson('/api/v1/registrations')->assertUnauthorized();
        foreach ([$this->koor, $this->dosen, $this->baaf] as $u) {
            Sanctum::actingAs($u, ['modul1:*']);
            $this->postJson('/api/v1/registrations')->assertForbidden();
        }
    });

    it('jendela pendaftaran (R7): tutup 409 dengan tanggal; jendela Tambahan tetap terbuka', function () {
        regWindow($this, -10, -1);
        Sanctum::actingAs($this->mhs, ['modul1:*']);
        $this->postJson('/api/v1/registrations')->assertStatus(409)->assertJsonPath('reasons.0.code', 'window_closed');
        myRegistration($this)->assertJsonPath('meta.window.configured', true)->assertJsonPath('meta.window.open', false);

        DB::table('timeline_activities')->update(['extra_open_at' => now()->subDay(), 'extra_close_at' => now()->addDays(2)]);
        $this->postJson('/api/v1/registrations')->assertCreated();
        myRegistration($this)->assertJsonPath('meta.window.phase', 'extra');
    });

    it('simpan draf: validasi nilai angka, alternatif dikenal, item milik pendaftaran', function () {
        Sanctum::actingAs($this->mhs, ['modul1:*']);
        $id = $this->postJson('/api/v1/registrations')->json('data.id');

        $this->putJson("/api/v1/registrations/$id", ['items' => [['eligibility_requirement_id' => $this->sks, 'value' => 'seratus']]])
            ->assertUnprocessable()->assertJsonValidationErrors('items.0.value');
        $this->putJson("/api/v1/registrations/$id", ['items' => [['eligibility_requirement_id' => $this->eng, 'value' => '480', 'selected_alternative' => 'Duolingo']]])
            ->assertUnprocessable()->assertJsonValidationErrors('items.0.selected_alternative');
        $this->putJson("/api/v1/registrations/$id", ['items' => [['eligibility_requirement_id' => 999999, 'value' => '1']]])
            ->assertUnprocessable();
        $this->putJson("/api/v1/registrations/$id", ['items' => [
            ['eligibility_requirement_id' => $this->sks, 'value' => '118'],
            ['eligibility_requirement_id' => $this->eng, 'value' => '480', 'selected_alternative' => 'TOEFL ITP'],
        ]])->assertOk()->assertJsonPath('data.items.0.value', '118')->assertJsonPath('data.items.0.suggested_result', 'not_met'); // bukti belum ada

        Sanctum::actingAs($this->mhs2, ['modul1:*']);
        $this->putJson("/api/v1/registrations/$id", ['items' => [['eligibility_requirement_id' => $this->sks, 'value' => '1']]])->assertForbidden();
    });

    it('bukti (FR-M02-02): PDF/JPG/PNG ≤ 5 MB, menggantikan bukti lama, hak lihat pemilik + Koordinator + BAAF', function () {
        Sanctum::actingAs($this->mhs, ['modul1:*']);
        $id = $this->postJson('/api/v1/registrations')->json('data.id');

        $first = $this->post("/api/v1/registrations/$id/evidences", ['eligibility_requirement_id' => $this->sks, 'value' => '118', 'file' => regPdf('Transkrip.pdf')], ['Accept' => 'application/json'])
            ->assertCreated()->assertJsonPath('data.value', '118')->assertJsonPath('data.proof.original_name', 'Transkrip.pdf')
            ->assertJsonPath('data.suggested_result', 'met')->json('data.proof_file_id');
        $second = $this->post("/api/v1/registrations/$id/evidences", ['eligibility_requirement_id' => $this->sks, 'file' => regPdf('Transkrip v2.pdf', '2')], ['Accept' => 'application/json'])
            ->assertCreated()->json('data.proof_file_id');
        expect($second)->not->toBe($first);

        $txt = tempnam(sys_get_temp_dir(), 'reg');
        file_put_contents($txt, 'teks');
        $this->post("/api/v1/registrations/$id/evidences", ['eligibility_requirement_id' => $this->krs, 'file' => new UploadedFile($txt, 'krs.pdf', null, null, true)], ['Accept' => 'application/json'])
            ->assertUnprocessable()->assertJsonValidationErrors('file');

        $files = app(FileAccessService::class);
        expect($files->canDownload($second, $this->mhs->id))->toBeTrue()
            ->and($files->canDownload($second, $this->koor->id))->toBeTrue()
            ->and($files->canDownload($second, $this->baaf->id))->toBeTrue()
            ->and($files->canDownload($second, $this->mhs2->id))->toBeFalse()
            ->and($files->canDownload($second, $this->koorTe->id))->toBeFalse();

        $itemId = DB::table('registration_requirement_items')->where('ta_registration_id', $id)->where('eligibility_requirement_id', $this->sks)->value('id');
        $this->deleteJson("/api/v1/registrations/$id/evidences/$itemId")->assertNoContent();
        expect(DB::table('registration_requirement_items')->where('id', $itemId)->value('proof_file_id'))->toBeNull();
    });

    it('ajukan (AC1): 422 bila item wajib kosong; lengkap → pending + riwayat + notifikasi Koordinator; terkunci setelahnya', function () {
        Sanctum::actingAs($this->mhs, ['modul1:*']);
        $id = $this->postJson('/api/v1/registrations')->json('data.id');
        $this->postJson("/api/v1/registrations/$id/submit")->assertUnprocessable()
            ->assertJsonValidationErrors(["items.{$this->sks}", "items.{$this->eng}", "items.{$this->krs}"]);

        submitComplete($this, $id);

        expect(DB::table('ta_registrations')->where('id', $id)->value('status'))->toBe('pending')
            ->and(DB::table('notifications')->where('notifiable_id', $this->koor->id)->value('type'))->toBe('m1.registration_submitted')
            ->and(DB::table('notifications')->where('notifiable_id', $this->koorTe->id)->count())->toBe(0);
        $this->getJson("/api/v1/registrations/$id/history")->assertOk()
            ->assertJsonPath('data.0.event', 'created')->assertJsonPath('data.1.event', 'submitted');
        $this->putJson("/api/v1/registrations/$id", ['items' => [['eligibility_requirement_id' => $this->sks, 'value' => '120']]])
            ->assertStatus(409)->assertJsonPath('reasons.0.code', 'registration_locked');
        $this->postJson("/api/v1/registrations/$id/submit")->assertStatus(409);
    });

    it('perlu perbaikan → hanya item bertanda bisa diubah; ajukan ulang 422 bila belum diganti (AC1), sukses setelah diganti (AC3)', function () {
        Sanctum::actingAs($this->mhs, ['modul1:*']);
        $id = $this->postJson('/api/v1/registrations')->json('data.id');
        submitComplete($this, $id);

        Sanctum::actingAs($this->koor, ['modul1:*']);
        $this->postJson("/api/v1/registrations/$id/verify", [
            'decision' => 'needs_fix', 'reason' => 'Sertifikat sudah kedaluwarsa.',
            'items' => [
                ['eligibility_requirement_id' => $this->sks, 'check_result' => 'met'],
                ['eligibility_requirement_id' => $this->eng, 'check_result' => 'not_met', 'needs_fix' => true],
                ['eligibility_requirement_id' => $this->krs, 'check_result' => 'met'],
            ],
        ])->assertOk();

        Sanctum::actingAs($this->mhs, ['modul1:*']);
        myRegistration($this)->assertJsonPath('data.status', 'needs_fix')->assertJsonPath('data.can_resubmit', true)
            ->assertJsonPath('data.decision_reason', 'Sertifikat sudah kedaluwarsa.');
        $this->putJson("/api/v1/registrations/$id", ['items' => [['eligibility_requirement_id' => $this->sks, 'value' => '130']]])
            ->assertUnprocessable()->assertJsonValidationErrors('items.0');
        $this->postJson("/api/v1/registrations/$id/resubmit")->assertUnprocessable()->assertJsonValidationErrors('items');

        $this->post("/api/v1/registrations/$id/evidences", ['eligibility_requirement_id' => $this->eng, 'value' => '500', 'selected_alternative' => 'TOEFL ITP', 'file' => regPdf('TOEFL baru.pdf', 'new')], ['Accept' => 'application/json'])
            ->assertCreated();
        $this->postJson("/api/v1/registrations/$id/resubmit")->assertOk()->assertJsonPath('data.status', 'pending');
        $this->getJson("/api/v1/registrations/$id/history")->assertOk()
            ->assertJsonPath('data.2.event', 'decided')->assertJsonPath('data.2.reason', 'Sertifikat sudah kedaluwarsa.')
            ->assertJsonPath('data.3.event', 'resubmitted');

        Sanctum::actingAs($this->koor, ['modul1:*']);
        $this->getJson('/api/v1/registrations')->assertOk()->assertJsonPath('data.0.id', $id);
    });

    it('riwayat hanya untuk pemilik, Koordinator prodi, BAAF', function () {
        Sanctum::actingAs($this->mhs, ['modul1:*']);
        $id = $this->postJson('/api/v1/registrations')->json('data.id');

        foreach ([$this->koor, $this->baaf] as $u) {
            Sanctum::actingAs($u, ['modul1:*']);
            $this->getJson("/api/v1/registrations/$id/history")->assertOk();
        }
        foreach ([$this->mhs2, $this->koorTe] as $u) {
            Sanctum::actingAs($u, ['modul1:*']);
            $this->getJson("/api/v1/registrations/$id/history")->assertForbidden();
        }
    });

    it('syarat yang ditambah/nonaktifkan Koordinator disinkronkan selama draf', function () {
        Sanctum::actingAs($this->mhs, ['modul1:*']);
        $this->postJson('/api/v1/registrations')->assertCreated();

        Sanctum::actingAs($this->koor, ['modul1:*']);
        $this->patchJson(eligUrl($this)."/{$this->krs}/status", ['is_active' => false])->assertOk();
        $this->postJson(eligUrl($this), ['name' => 'Surat rekomendasi', 'value_type' => 'file_only'])->assertCreated();

        myRegistration($this)->assertJsonCount(3, 'data.items')->assertJsonPath('data.items.2.name', 'Surat rekomendasi');
    });
});

/** Isi semua syarat + bukti lalu ajukan (sebagai mahasiswa yang sedang login). */
function submitComplete($test, int $id): void
{
    $test->post("/api/v1/registrations/$id/evidences", ['eligibility_requirement_id' => $test->sks, 'value' => '118', 'file' => regPdf('transkrip.pdf', 'a')], ['Accept' => 'application/json'])->assertCreated();
    $test->post("/api/v1/registrations/$id/evidences", ['eligibility_requirement_id' => $test->eng, 'value' => '480', 'selected_alternative' => 'TOEFL ITP', 'file' => regPdf('toefl.pdf', 'b')], ['Accept' => 'application/json'])->assertCreated();
    $test->post("/api/v1/registrations/$id/evidences", ['eligibility_requirement_id' => $test->krs, 'file' => regPdf('krs.pdf', 'c')], ['Accept' => 'application/json'])->assertCreated();
    $test->postJson("/api/v1/registrations/$id/submit")->assertOk()->assertJsonPath('data.status', 'pending');
}

describe('halaman web', function () {
    it('akses halaman per peran', function () {
        app('auth')->forgetGuards(); // lepas login Sanctum dari beforeEach
        $this->get('/pendaftaran')->assertRedirect('/login');
        $this->actingAs($this->mhs)->get('/pendaftaran')->assertOk()->assertSee('Pendaftaran TA')->assertSee('SKS lulus');
        $this->actingAs($this->mhs)->get('/pendaftaran/riwayat')->assertOk()->assertSee('Belum ada riwayat');
        $this->actingAs($this->koor)->get('/pendaftaran')->assertForbidden();
        $this->actingAs($this->mhs)->get('/verifikasi-kelayakan')->assertForbidden();
        $this->actingAs($this->koor)->get('/verifikasi-kelayakan')->assertOk()->assertSee('Verifikasi Kelayakan');
        $this->actingAs($this->baaf)->get('/verifikasi-kelayakan')->assertOk();
        $this->actingAs($this->koor)->get('/konfigurasi/syarat-kelayakan')->assertRedirect("/konfigurasi/{$this->if}/{$this->period}/syarat-kelayakan");
        $this->actingAs($this->koor)->get("/konfigurasi/{$this->if}/{$this->period}/syarat-kelayakan")->assertOk()->assertSee('TOEFL ITP');
        $this->actingAs($this->koorTe)->get("/konfigurasi/{$this->if}/{$this->period}/syarat-kelayakan")->assertForbidden();
    });

    it('alur Livewire: mahasiswa membuat draf, mengisi, mengunggah, mengajukan; Koordinator memutuskan Layak', function () {
        $pdf = fn (string $n) => UploadedFile::fake()->createWithContent($n, REG_PDF.$n);

        $c = Livewire::actingAs($this->mhs)->test(RegistrationForm::class)->call('createDraft')->assertSee('Draf pendaftaran dibuat');
        $c->set("values.{$this->sks}", '120')
            ->set("alternatives.{$this->eng}", 'IELTS')->set("values.{$this->eng}", '6')
            ->set("uploads.{$this->sks}", $pdf('transkrip.pdf'))
            ->set("uploads.{$this->eng}", $pdf('ielts.pdf'))
            ->call('submit')
            ->assertSee('belum diisi'); // KRS belum ada bukti
        expect(DB::table('ta_registrations')->where('student_id', $this->mhs->id)->value('status'))->toBe('draft')
            ->and(DB::table('registration_requirement_items')->whereNotNull('proof_file_id')->count())->toBe(2); // isian tetap tersimpan

        $c->set("uploads.{$this->krs}", $pdf('krs.pdf'))->call('submit')->assertSee('Pendaftaran diajukan');
        $id = (int) DB::table('ta_registrations')->where('student_id', $this->mhs->id)->value('id');
        expect(DB::table('ta_registrations')->where('id', $id)->value('status'))->toBe('pending');

        $this->actingAs($this->koor)->get("/verifikasi-kelayakan/$id")->assertOk()->assertSee('IELTS');
        // Figma K-01b: tiap item mulai "belum diperiksa"; Terima baru bisa setelah semua ditandai Memenuhi.
        $c = Livewire::actingAs($this->koor)->test(VerificationShow::class, ['registrationId' => $id])
            ->assertSet("results.{$this->sks}", null)->assertSee('item belum diperiksa')
            ->call('terima')->assertHasErrors('items');
        foreach (array_keys($c->get('results')) as $rid) {
            $c->set("results.$rid", 'met');
        }
        $c->call('terima')->assertHasNoErrors()->assertSee('Keputusan disimpan');
        expect(DB::table('ta_registrations')->where('id', $id)->value('status'))->toBe('eligible');

        Livewire::actingAs($this->baaf)->test(VerificationShow::class, ['registrationId' => $id])->call('verify')->assertForbidden();
    });

    it('halaman syarat kelayakan: Koordinator menambah syarat beralternatif lewat Livewire', function () {
        Livewire::actingAs($this->koor)->test(EligibilityRequirements::class, ['studyProgram' => $this->if, 'period' => $this->period])
            ->call('create')
            ->set('name', 'Nilai Bahasa Indonesia')->set('valueType', 'letter')->set('minValue', 'C')
            ->call('save')->assertHasNoErrors()->assertSee('Nilai Bahasa Indonesia')
            ->call('create')->set('name', '')->call('save')->assertHasErrors('name');
    });
});

describe('verifikasi Livewire (Figma K-01b/K-01c)', function () {
    it('Perlu Perbaikan wajib catatan; item Tidak Memenuhi otomatis ditandai perlu diganti', function () {
        $pdf = fn (string $n) => UploadedFile::fake()->createWithContent($n, REG_PDF.$n);
        Livewire::actingAs($this->mhs)->test(RegistrationForm::class)->call('createDraft')
            ->set("values.{$this->sks}", '120')
            ->set("alternatives.{$this->eng}", 'IELTS')->set("values.{$this->eng}", '6')
            ->set("uploads.{$this->sks}", $pdf('transkrip.pdf'))->set("uploads.{$this->eng}", $pdf('ielts.pdf'))
            ->set("uploads.{$this->krs}", $pdf('krs.pdf'))
            ->call('submit');
        $id = (int) DB::table('ta_registrations')->where('student_id', $this->mhs->id)->value('id');

        $c = Livewire::actingAs($this->koor)->test(VerificationShow::class, ['registrationId' => $id]);
        foreach (array_keys($c->get('results')) as $rid) {
            $c->set("results.$rid", (int) $rid === $this->eng ? 'not_met' : 'met');
        }
        $c->call('kembalikan')->assertHasErrors(['reason' => 'Catatan perbaikan wajib diisi.']);
        $c->set('reason', 'Sertifikat IELTS terpotong.')->call('kembalikan')->assertHasNoErrors()->assertSee('Perlu Perbaikan');

        expect(DB::table('ta_registrations')->where('id', $id)->value('status'))->toBe('needs_fix')
            ->and(DB::table('registration_requirement_items')->where('ta_registration_id', $id)->where('needs_fix', true)
                ->pluck('eligibility_requirement_id')->all())->toBe([$this->eng]);
        $this->actingAs($this->koor)->get("/verifikasi-kelayakan/$id")->assertOk()
            ->assertSee('Keputusan sudah ditetapkan')->assertSee('Item ditandai: ', false);
    });

    it('DEF-M02-003: pengajuan pertama yang masih Menunggu Verifikasi lalu diajukan lagi ditolak dengan pesan draf', function () {
        $pdf = fn (string $n) => UploadedFile::fake()->createWithContent($n, REG_PDF.$n);
        $form = Livewire::actingAs($this->mhs)->test(RegistrationForm::class)->call('createDraft')
            ->set("values.{$this->sks}", '120')
            ->set("alternatives.{$this->eng}", 'IELTS')->set("values.{$this->eng}", '6')
            ->set("uploads.{$this->sks}", $pdf('transkrip.pdf'))->set("uploads.{$this->eng}", $pdf('ielts.pdf'))
            ->set("uploads.{$this->krs}", $pdf('krs.pdf'))
            ->call('submit')->assertSee('Pendaftaran diajukan');

        $form->call('submit')->assertSee('Hanya draf yang dapat diajukan.')
            ->assertDontSee('Hanya pendaftaran berstatus Perlu perbaikan yang dapat diajukan ulang.');
        expect(DB::table('ta_registrations')->where('student_id', $this->mhs->id)->value('status'))->toBe('pending');
    });
});
