<?php

declare(strict_types=1);

// Configuration S5 — FR-M01-04 (dokumen wajib per tahap: format, ukuran, cakupan, batas Turnitin/GenAI)
// dan FR-M04-10 (template form resmi MoM/LA/SPM Sempro: unggah DOC/DOCX ≤ 5 MB, versi menggantikan
// yang aktif, daftar + unduh untuk MHS/DSN/KOOR). Acuan: Route API v3 §5, §8.3; BR-36.

use App\Contracts\Modul1\Configuration\ConfigurationReader;
use App\Contracts\Modul1\Files\FileAccessService;
use App\Contracts\Modul1\Files\FileAction;
use App\Models\AccountType;
use App\Modules\Modul1\Contracts\Configuration\ConfigurationSnapshotBuilder;
use App\Modules\Modul1\Features\Configuration\Http\Controllers\FormTemplateDownloadController;
use App\Modules\Modul1\Features\Configuration\Livewire\FormTemplates;
use App\Modules\Modul1\Features\Configuration\Livewire\RequiredDocuments;
use App\Modules\Modul1\Features\Configuration\Services\RequiredDocumentTemplateFileAccess;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use Tests\Features\Modul1\Support\Seed;

/** DOCX asli (arsip ZIP berisi struktur Word minimal) supaya MIME terdeteksi dari isi berkas. */
function realDocx(string $name = 'Template MoM.docx', string $marker = 'v1'): UploadedFile
{
    $path = tempnam(sys_get_temp_dir(), 'docx');
    $zip = new ZipArchive;
    $zip->open($path, ZipArchive::OVERWRITE);
    $zip->addFromString('[Content_Types].xml', '<?xml version="1.0"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/></Types>');
    $zip->addFromString('word/document.xml', "<w:document><w:body><w:p><w:r><w:t>$marker</w:t></w:r></w:p></w:body></w:document>");
    $zip->close();

    return new UploadedFile($path, $name, null, null, true);
}

function cp(object $t, ?int $program = null, ?int $period = null): string
{
    return '/api/v1/config/study-programs/'.($program ?? $t->if).'/periods/'.($period ?? $t->period);
}

function docInput(array $o = []): array
{
    return array_merge([
        'name' => 'Proposal TA', 'allowed_formats' => 'pdf, .DOCX', 'max_size_mb' => 10, 'scope' => 'per_group',
        'is_required' => true, 'turnitin_limit' => 25, 'genai_limit' => 20,
    ], $o);
}

beforeEach(function () {
    Seed::bindRealReaders();
    Storage::fake('local');
    $this->if = Seed::program('IF');
    $this->te = Seed::program('TE');
    $this->period = Seed::period($this->if);
    $this->periodTe = Seed::period($this->te);
    Seed::profile($this->if, $this->period);
    $this->sempro = Seed::stage($this->if, $this->period, 'Seminar Proposal', 1);
    $this->stageTe = Seed::stage($this->te, $this->periodTe, 'Seminar Proposal', 1);

    $this->koor = Seed::user(AccountType::Coordinator, $this->if);
    $this->koorTe = Seed::user(AccountType::Coordinator, $this->te);
    $this->baaf = Seed::user(AccountType::Baaf);
    $this->dosen = Seed::user(AccountType::Lecturer, $this->if);
    $this->mhs = Seed::user(AccountType::Student, $this->if);
    $this->mhsTe = Seed::user(AccountType::Student, $this->te);
});

function versionOf(object $t): int
{
    return (int) DB::table('program_configurations')->where('study_program_id', $t->if)->where('academic_period_id', $t->period)->value('version');
}

describe('dokumen wajib (FR-M01-04)', function () {
    it('Koordinator menambah dokumen dengan format, ukuran, cakupan, batas Turnitin/GenAI (AC1–AC3); versi naik', function () {
        Sanctum::actingAs($this->koor, ['modul1:*']);
        $before = versionOf($this);

        $this->postJson(cp($this)."/stages/{$this->sempro}/required-documents", docInput())->assertCreated()
            ->assertJsonPath('data.allowed_formats', ['pdf', 'docx'])
            ->assertJsonPath('data.max_size_mb', 10)->assertJsonPath('data.scope', 'per_group')
            ->assertJsonPath('data.turnitin_limit', 25)->assertJsonPath('data.genai_limit', 20)
            ->assertJsonPath('data.is_active', true);

        expect(DB::table('required_documents')->where('stage_id', $this->sempro)->value('allowed_formats'))->toBe('pdf,docx')
            ->and(versionOf($this))->toBe($before + 1);
    });

    it('validasi: ukuran > 0, batas 0–100, format dikenal, cakupan, nama unik per tahap (422)', function () {
        Sanctum::actingAs($this->koor, ['modul1:*']);
        $url = cp($this)."/stages/{$this->sempro}/required-documents";

        $this->postJson($url, docInput(['max_size_mb' => 0]))->assertUnprocessable()->assertJsonValidationErrors('max_size_mb');
        $this->postJson($url, docInput(['turnitin_limit' => 101, 'genai_limit' => -1]))->assertUnprocessable()
            ->assertJsonValidationErrors(['turnitin_limit', 'genai_limit']);
        $this->postJson($url, docInput(['allowed_formats' => 'pdf,exe']))->assertUnprocessable()->assertJsonValidationErrors('allowed_formats.1');
        $this->postJson($url, docInput(['scope' => 'per_dosen']))->assertUnprocessable()->assertJsonValidationErrors('scope');
        $this->postJson($url, docInput())->assertCreated();
        $this->postJson($url, docInput(['name' => 'proposal ta']))->assertUnprocessable()->assertJsonValidationErrors('name');
    });

    it('Koordinator prodi lain dan BAAF tidak boleh mengubah (403); tahap prodi lain = 404', function () {
        Sanctum::actingAs($this->koorTe, ['modul1:*']);
        $this->postJson(cp($this)."/stages/{$this->sempro}/required-documents", docInput())->assertForbidden();
        Sanctum::actingAs($this->baaf, ['modul1:*']);
        $this->postJson(cp($this)."/stages/{$this->sempro}/required-documents", docInput())->assertForbidden();
        Sanctum::actingAs($this->koor, ['modul1:*']);
        $this->postJson(cp($this)."/stages/{$this->stageTe}/required-documents", docInput())->assertNotFound();
    });

    it('checklist bisa dilihat Koordinator, BAAF, MHS/DSN prodinya; prodi lain 403', function () {
        Sanctum::actingAs($this->koor, ['modul1:*']);
        $this->postJson(cp($this)."/stages/{$this->sempro}/required-documents", docInput())->assertCreated();

        foreach ([$this->koor, $this->baaf, $this->mhs, $this->dosen] as $u) {
            Sanctum::actingAs($u, ['modul1:*']);
            $this->getJson(cp($this)."/stages/{$this->sempro}/required-documents")->assertOk()->assertJsonCount(1, 'data');
        }
        $this->getJson(cp($this).'/required-documents')->assertOk()->assertJsonPath('data.0.name', 'Proposal TA');
        Sanctum::actingAs($this->mhsTe, ['modul1:*']);
        $this->getJson(cp($this)."/stages/{$this->sempro}/required-documents")->assertForbidden();
        // DEF-M01-001: membuka konfigurasi prodi lain memakai pesan AC6.
        $this->getJson(cp($this).'/stages')->assertForbidden()
            ->assertJsonPath('message', 'Hanya Koordinator TA prodi ini yang dapat mengubah konfigurasi.');
    });

    it('ubah, nonaktifkan, dan ConfigurationReader hanya mengembalikan yang aktif', function () {
        Sanctum::actingAs($this->koor, ['modul1:*']);
        $id = $this->postJson(cp($this)."/stages/{$this->sempro}/required-documents", docInput())->json('data.id');
        $this->putJson(cp($this)."/required-documents/$id", ['max_size_mb' => 20, 'turnitin_limit' => null])->assertOk()
            ->assertJsonPath('data.max_size_mb', 20)->assertJsonPath('data.turnitin_limit', null);

        $group = Seed::group($this->if, $this->period, $this->koor->id, ['version' => 1]);
        $docs = app(ConfigurationReader::class)->requiredDocumentsForStage($group, $this->sempro);
        expect($docs)->toHaveCount(1)->and($docs[0]->allowedFormats)->toBe(['pdf', 'docx'])->and($docs[0]->maxSizeMb)->toBe(20);

        $this->putJson(cp($this)."/required-documents/$id", ['is_active' => false])->assertOk()->assertJsonPath('data.is_active', false);
        expect(app(ConfigurationReader::class)->requiredDocumentsForStage($group, $this->sempro))->toBe([]);
    });

    it('snapshot kelompok memuat dokumen wajib aktif (BR-36)', function () {
        Sanctum::actingAs($this->koor, ['modul1:*']);
        $this->postJson(cp($this)."/stages/{$this->sempro}/required-documents", docInput())->assertCreated();

        $snap = app(ConfigurationSnapshotBuilder::class)->current($this->if, $this->period)->snapshot;
        expect($snap['required_documents'])->toHaveCount(1)
            ->and($snap['required_documents'][0]['turnitin_limit'])->toEqual(25.0);
    });

    it('hapus: dokumen wajib terhapus beserta unggahan kelompoknya, walau periode sudah punya kelompok (13 Des 2026)', function () {
        Sanctum::actingAs($this->koor, ['modul1:*']);
        $a = $this->postJson(cp($this)."/stages/{$this->sempro}/required-documents", docInput(['name' => 'A']))->json('data.id');
        $b = $this->postJson(cp($this)."/stages/{$this->sempro}/required-documents", docInput(['name' => 'B']))->json('data.id');
        $group = Seed::group($this->if, $this->period, $this->koor->id, ['version' => 1]);

        $this->deleteJson(cp($this)."/required-documents/$a")->assertNoContent();
        DB::table('document_submissions')->insert(['ta_group_id' => $group, 'required_document_id' => $b, 'status' => 'draft', 'created_at' => now(), 'updated_at' => now()]);
        $this->deleteJson(cp($this)."/required-documents/$b")->assertNoContent();
        expect(DB::table('required_documents')->where('id', $b)->exists())->toBeFalse()
            ->and(DB::table('document_submissions')->where('required_document_id', $b)->exists())->toBeFalse();
    });

    it('halaman dokumen wajib: Koordinator menambah lewat Livewire; MHS 403', function () {
        $this->actingAs($this->mhs)->get("/konfigurasi/{$this->if}/{$this->period}/dokumen-wajib")->assertForbidden();
        $this->actingAs($this->koor)->get("/konfigurasi/{$this->if}/{$this->period}/dokumen-wajib")->assertOk()->assertSee('Dokumen Wajib');
        $this->actingAs($this->koor)->get('/konfigurasi/dokumen-wajib')->assertRedirect("/konfigurasi/{$this->if}/{$this->period}/dokumen-wajib");

        Livewire::actingAs($this->koor)->test(RequiredDocuments::class, ['studyProgram' => $this->if, 'period' => $this->period])
            ->call('create')
            ->set('name', 'Draf Laporan')->set('formats', ['pdf'])->set('maxSizeMb', 15)->set('turnitinLimit', '30')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('Draf Laporan');
        expect(DB::table('required_documents')->where('name', 'Draf Laporan')->value('turnitin_limit'))->toEqual('30.00');

        Livewire::actingAs($this->koor)->test(RequiredDocuments::class, ['studyProgram' => $this->if, 'period' => $this->period])
            ->call('create')->set('name', '')->set('maxSizeMb', 0)->call('save')
            ->assertHasErrors(['name', 'maxSizeMb']);
    });
});

describe('template form (FR-M04-10)', function () {
    it('Koordinator mengunggah DOCX; versi baru menggantikan yang aktif (AC2–AC3)', function () {
        Sanctum::actingAs($this->koor, ['modul1:*']);
        $first = $this->post(cp($this).'/form-templates', ['type' => 'mom', 'file' => realDocx('MoM v1.docx', 'v1')], ['Accept' => 'application/json'])
            ->assertCreated()->assertJsonPath('data.type', 'mom')->assertJsonPath('data.is_active', true)
            ->assertJsonPath('data.file.original_name', 'MoM v1.docx')->json('data.id');
        $second = $this->post(cp($this).'/form-templates', ['type' => 'mom', 'file' => realDocx('MoM v2.docx', 'v2')], ['Accept' => 'application/json'])
            ->assertCreated()->json('data.id');

        expect(DB::table('form_templates')->where('id', $first)->value('is_active'))->toBeFalse()
            ->and(DB::table('form_templates')->where('type', 'mom')->where('is_active', true)->pluck('id')->all())->toBe([$second]);

        $this->getJson(cp($this).'/form-templates')->assertOk()
            ->assertJsonPath('data.0.type', 'mom')->assertJsonPath('data.0.available', true)
            ->assertJsonPath('data.0.template.id', $second)
            ->assertJsonPath('data.1.available', false)
            ->assertJsonCount(2, 'history');
    });

    it('validasi: hanya DOC/DOCX asli ≤ 5 MB dan jenis dikenal (422); selain Koordinator prodi 403', function () {
        Sanctum::actingAs($this->koor, ['modul1:*']);
        $pdf = tempnam(sys_get_temp_dir(), 'pdf');
        file_put_contents($pdf, "%PDF-1.4\n%%EOF\n");
        $this->post(cp($this).'/form-templates', ['type' => 'la', 'file' => new UploadedFile($pdf, 'la.pdf', null, null, true)], ['Accept' => 'application/json'])
            ->assertUnprocessable()->assertJsonValidationErrors('file');
        $fake = tempnam(sys_get_temp_dir(), 'doc');
        file_put_contents($fake, 'bukan dokumen word');
        $this->post(cp($this).'/form-templates', ['type' => 'la', 'file' => new UploadedFile($fake, 'la.docx', null, null, true)], ['Accept' => 'application/json'])
            ->assertUnprocessable()->assertJsonValidationErrors('file');
        $this->post(cp($this).'/form-templates', ['type' => 'sk', 'file' => realDocx()], ['Accept' => 'application/json'])
            ->assertUnprocessable()->assertJsonValidationErrors('type');
        expect(DB::table('form_templates')->count())->toBe(0);

        foreach ([$this->koorTe, $this->baaf, $this->mhs] as $u) {
            Sanctum::actingAs($u, ['modul1:*']);
            $this->post(cp($this).'/form-templates', ['type' => 'la', 'file' => realDocx()], ['Accept' => 'application/json'])->assertForbidden();
        }
    });

    it('GET /form-templates: template aktif prodi + periode aktif pengguna; available false bila belum ada (AC1, AC4)', function () {
        Sanctum::actingAs($this->koor, ['modul1:*']);
        $tpl = $this->post(cp($this).'/form-templates', ['type' => 'la', 'file' => realDocx('LA.docx')], ['Accept' => 'application/json'])->json('data.id');

        Sanctum::actingAs($this->mhs, ['modul1:*']);
        $this->getJson('/api/v1/form-templates')->assertOk()
            ->assertJsonPath('meta.period_id', $this->period)
            ->assertJsonPath('data.0.type', 'mom')->assertJsonPath('data.0.available', false)
            ->assertJsonPath('data.1.type', 'la')->assertJsonPath('data.1.available', true)
            ->assertJsonPath('data.1.template.id', $tpl);

        Sanctum::actingAs($this->mhsTe, ['modul1:*']);
        $this->getJson('/api/v1/form-templates')->assertOk()->assertJsonPath('data.1.available', false);
        Sanctum::actingAs($this->baaf, ['modul1:*']);
        $this->getJson("/api/v1/form-templates?study_program_id={$this->if}")->assertOk()->assertJsonPath('data.1.available', true);
        $this->getJson('/api/v1/form-templates')->assertStatus(422);
    });

    it('download-url: signed URL DOCX asli untuk prodinya; prodi lain 403; versi lama hanya Koordinator/BAAF', function () {
        Sanctum::actingAs($this->koor, ['modul1:*']);
        $old = $this->post(cp($this).'/form-templates', ['type' => 'spm_sempro', 'file' => realDocx('SPM v1.docx', 'v1')], ['Accept' => 'application/json'])->json('data.id');
        $new = $this->post(cp($this).'/form-templates', ['type' => 'spm_sempro', 'file' => realDocx('SPM v2.docx', 'v2')], ['Accept' => 'application/json'])->json('data.id');

        foreach ([$this->mhs, $this->dosen] as $u) {
            Sanctum::actingAs($u, ['modul1:*']);
            $url = $this->postJson("/api/v1/form-templates/$new/download-url")->assertOk()->json('data.url');
            expect($url)->toContain('/unduh')->toContain('signature=');
            $res = $this->actingAs($u, 'web')->get($url)->assertOk();
            expect($res->headers->get('Content-Disposition'))->toContain('.docx');
        }
        Sanctum::actingAs($this->mhs, ['modul1:*']);
        $this->postJson("/api/v1/form-templates/$old/download-url")->assertForbidden();
        Sanctum::actingAs($this->mhsTe, ['modul1:*']);
        $this->postJson("/api/v1/form-templates/$new/download-url")->assertForbidden();
        Sanctum::actingAs($this->koor, ['modul1:*']);
        $this->postJson("/api/v1/form-templates/$old/download-url")->assertOk();

        $fileId = (int) DB::table('form_templates')->where('id', $new)->value('file_id');
        expect(app(FileAccessService::class)->canDownload($fileId, $this->mhsTe->id))->toBeFalse();
    });

    it('halaman template form Koordinator: unggah lewat Livewire; menu mengarah ke periode aktif', function () {
        $this->actingAs($this->koor)->get('/konfigurasi/template-form')->assertRedirect("/konfigurasi/{$this->if}/{$this->period}/template-form");
        $this->actingAs($this->koor)->get("/konfigurasi/{$this->if}/{$this->period}/template-form")->assertOk()->assertSee('SPM Seminar Proposal');
        $this->actingAs($this->mhs)->get('/konfigurasi/template-form')->assertForbidden();

        Livewire::actingAs($this->koor)->test(FormTemplates::class, ['studyProgram' => $this->if, 'period' => $this->period])
            ->set('uploads.mom', UploadedFile::fake()->createWithContent('MoM.docx', file_get_contents(realDocx()->getRealPath())))
            ->call('unggah', 'mom')
            ->assertHasNoErrors()
            ->assertSee('diperbarui');
        expect(DB::table('form_templates')->where('type', 'mom')->where('is_active', true)->count())->toBe(1);
    });

    it('halaman /kelompok/{group}/template untuk anggota kelompok; mahasiswa lain 403', function () {
        Sanctum::actingAs($this->koor, ['modul1:*']);
        $this->post(cp($this).'/form-templates', ['type' => 'mom', 'file' => realDocx('Form MoM.docx')], ['Accept' => 'application/json'])->assertCreated();
        $group = Seed::group($this->if, $this->period, $this->koor->id, ['version' => 1]);
        DB::table('group_members')->insert([
            'ta_group_id' => $group, 'student_id' => $this->mhs->id, 'is_active' => true, 'joined_at' => now(),
            'ta_registration_id' => Seed::registration($this->mhs->id, $this->period, [], 'eligible'),
        ]);
        $other = Seed::user(AccountType::Student, $this->if);

        $this->actingAs($this->mhs)->get("/kelompok/$group/template")->assertOk()
            ->assertSee('Form MoM.docx')->assertSee('Template bawaan sistem');
        $this->actingAs($other)->get("/kelompok/$group/template")->assertForbidden();
    });

    it('unduh template: template prodi bila ada, selain itu template bawaan sistem (masukan 8 Des 2026)', function () {
        $group = Seed::group($this->if, $this->period, $this->koor->id, ['version' => 1]);
        DB::table('group_members')->insert([
            'ta_group_id' => $group, 'student_id' => $this->mhs->id, 'is_active' => true, 'joined_at' => now(),
            'ta_registration_id' => Seed::registration($this->mhs->id, $this->period, [], 'eligible'),
        ]);

        // Belum ada template prodi → berkas bawaan .docx untuk semua jenis.
        foreach (['mom', 'la', 'spm_sempro'] as $jenis) {
            $res = $this->actingAs($this->mhs)->get("/template-form/$jenis/unduh?kelompok=$group")->assertOk();
            expect($res->headers->get('Content-Disposition'))->toContain(FormTemplateDownloadController::NAMA_BAWAAN[$jenis]);
            expect(is_file(FormTemplateDownloadController::berkasBawaan($jenis)))->toBeTrue();
        }

        // MoM, LA, dan SPM Sempro bawaan = template resmi TA 2026/2027 (diserahkan 9 Des 2026).
        $isi = function (string $jenis): string {
            $zip = new ZipArchive;
            $zip->open(FormTemplateDownloadController::berkasBawaan($jenis));
            $xml = (string) $zip->getFromName('word/document.xml');
            $zip->close();

            return strip_tags($xml);
        };
        expect($isi('mom'))->toContain('Minutes of Meeting')
            ->and($isi('la'))->toContain('Rincian Kegiatan Mingguan')
            ->and($isi('spm_sempro'))->toContain('SURAT PERNYATAAN SIAP MAJU SEMINAR PROPOSAL');

        // Template prodi diunggah → diarahkan ke unduhan bertanda tangan berkas prodi.
        Sanctum::actingAs($this->koor, ['modul1:*']);
        $this->post(cp($this).'/form-templates', ['type' => 'spm_sempro', 'file' => realDocx('SPM Prodi.docx')], ['Accept' => 'application/json'])->assertCreated();
        $this->actingAs($this->mhs)->get("/template-form/spm_sempro/unduh?kelompok=$group")
            ->assertRedirect()->assertRedirectContains('signature=');
        // ?bawaan=1 tetap memberi berkas bawaan; jenis tak dikenal 404; kelompok orang lain 403.
        $this->actingAs($this->mhs)->get('/template-form/spm_sempro/unduh?bawaan=1')->assertOk();
        $this->actingAs($this->mhs)->get('/template-form/lembar_bimbingan/unduh')->assertNotFound(); // formulir bimbingan tidak dipakai lagi
        $this->actingAs($this->mhs)->get('/template-form/rahasia/unduh')->assertNotFound();
        $this->actingAs(Seed::user(AccountType::Student, $this->if))->get("/template-form/mom/unduh?kelompok=$group")->assertForbidden();
    });
});

it('template dokumen wajib: Koordinator mengunggah, mengganti, dan menghapus; mahasiswa prodi yang sama boleh mengunduh (13 Des 2026)', function () {
    $panel = ['studyProgram' => $this->if, 'period' => $this->period, 'stageId' => $this->sempro, 'tertanam' => true];
    $lw = Livewire::actingAs($this->koor)->test(RequiredDocuments::class, $panel)
        ->call('create')->set('name', 'Proposal TA')->set('formats', ['pdf'])->set('maxSizeMb', 10)
        ->set('template', UploadedFile::fake()->createWithContent('Template Proposal.docx', file_get_contents(realDocx()->getRealPath())))->call('save')->assertHasNoErrors()->assertSee('Ada template');
    $doc = DB::table('required_documents')->where('stage_id', $this->sempro)->where('name', 'Proposal TA')->first();
    expect($doc->template_file_id)->not->toBeNull();

    // Akses unduh: mahasiswa/dosen prodi yang sama dan BAAF boleh; prodi lain tidak.
    $akses = app(RequiredDocumentTemplateFileAccess::class);
    $f = (int) $doc->template_file_id;
    expect($akses->resolve($f, $this->mhs->id, FileAction::View))->toBeTrue()
        ->and($akses->resolve($f, $this->dosen->id, FileAction::View))->toBeTrue()
        ->and($akses->resolve($f, $this->baaf->id, FileAction::View))->toBeTrue()
        ->and($akses->resolve($f, $this->mhsTe->id, FileAction::View))->toBeFalse();

    // Ubah: nama template tampil; centang Hapus template mengosongkannya; berkas yang salah format ditolak.
    $lw->call('edit', $doc->id)->assertSet('templateNama', 'Template Proposal.docx')
        ->set('template', UploadedFile::fake()->create('virus.exe', 5))->call('save')->assertHasErrors('template');
    $lw->call('edit', $doc->id)->set('hapusTemplate', true)->call('save')->assertHasNoErrors();
    expect(DB::table('required_documents')->where('id', $doc->id)->value('template_file_id'))->toBeNull();
});
