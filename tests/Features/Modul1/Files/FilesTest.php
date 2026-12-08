<?php

declare(strict_types=1);

// Files — FR-M00-05 (penyimpanan aman, signed URL 5 menit, checksum, hak unduh lewat resolver)
// dan FR-M05-05 (validasi ekstensi/MIME asli/ukuran, nama NIM_Tahap_Jenis_vN, versi).
// Acuan: Route API v3 §4.4, §4.6, §8 "Validasi file"; architect.md "File"; BR-42; AS-05.

use App\Contracts\Modul1\Common\NotAuthorizedException;
use App\Contracts\Modul1\Common\ResourceNotFoundException;
use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\Files\FileAccessResolver;
use App\Contracts\Modul1\Files\FileAccessService;
use App\Contracts\Modul1\Files\FileAction;
use App\Contracts\Modul1\Files\FileRule;
use App\Contracts\Modul1\Files\FileStorageService;
use App\Contracts\Modul1\Files\FileStoreRequest;
use App\Models\AccountType;
use App\Modules\Modul1\Features\Files\Livewire\FileLink;
use App\Modules\Modul1\Features\Files\Services\DatabaseFileAccessService;
use App\Modules\Modul1\Features\Files\Services\DatabaseFileStorageService;
use App\Shared\Validation\ValidUploadedFile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Sanctum;
use Tests\Features\Modul1\Support\Seed;

const PDF_BYTES = "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF\n";

/** UploadedFile asli (bukan Testing\File) supaya MIME dibaca dari ISI berkas, seperti produksi. */
function realUpload(string $name, string $content): UploadedFile
{
    $path = tempnam(sys_get_temp_dir(), 'm1f');
    file_put_contents($path, $content);

    return new UploadedFile($path, $name, null, null, true);
}

beforeEach(function () {
    Seed::bindRealReaders();
    Storage::fake('local');

    $this->if = Seed::program('IF');
    $this->te = Seed::program('TE');
    $this->period = Seed::period($this->if);
    $this->sempro = Seed::stage($this->if, $this->period, 'Seminar Proposal', 1, 'ta_1');

    $this->koor = Seed::user(AccountType::Coordinator, $this->if);
    $this->koorTe = Seed::user(AccountType::Coordinator, $this->te);
    $this->baaf = Seed::user(AccountType::Baaf);
    $this->mhs = Seed::user(AccountType::Student, $this->if, '11s22001');
    $this->mhs2 = Seed::user(AccountType::Student, $this->if, '11s22002');

    $this->storage = app(FileStorageService::class);
    $this->access = app(FileAccessService::class);

    // Bukti syarat kelayakan: resolver asli ProofFileAccess (fitur Registration) mengenali file ini.
    $req = Seed::requirement($this->if, $this->period, 'Sertifikat bahasa Inggris');
    $this->reg = Seed::registration($this->mhs->id, $this->period, [$req => '480']);
    $this->proof = $this->storage->store(
        realUpload('Sertifikat TOEFL.pdf', PDF_BYTES),
        new FileStoreRequest(uploadedBy: $this->mhs->id, kind: 'bukti toefl', rule: FileRule::pdfOnly(), stageId: $this->sempro),
    );
    DB::table('registration_requirement_items')->where('ta_registration_id', $this->reg)->update(['proof_file_id' => $this->proof->id]);
});

it('memakai implementasi asli, bukan Fake', function () {
    expect($this->storage)->toBeInstanceOf(DatabaseFileStorageService::class)
        ->and($this->access)->toBeInstanceOf(DatabaseFileAccessService::class);
});

describe('FileStorageService (M00-05, M05-05)', function () {
    it('menyimpan di disk privat dengan nama NIM_Tahap_Jenis_vN dan checksum SHA-256', function () {
        $row = DB::table('files')->find($this->proof->id);

        expect($this->proof->storedName)->toBe('11s22001_SeminarProposal_bukti_toefl_v1.pdf')
            ->and($this->proof->originalName)->toBe('Sertifikat TOEFL.pdf')
            ->and($this->proof->mimeType)->toBe('application/pdf')
            ->and($this->proof->version)->toBe(1)
            ->and($this->proof->isActive)->toBeTrue()
            ->and($this->proof->checksumSha256)->toBe(hash('sha256', PDF_BYTES))
            ->and($row->path)->toStartWith('modul1/files/')->not->toContain('TOEFL');
        Storage::disk('local')->assertExists($row->path);
        expect(Storage::disk('local')->get($row->path))->toBe(PDF_BYTES);
    });

    it('memakai nama Umum bila tanpa tahap dan pemilik bila diisi', function () {
        $meta = $this->storage->store(realUpload('a.pdf', PDF_BYTES), new FileStoreRequest(
            uploadedBy: $this->koor->id, kind: 'SPM Siap-Maju', rule: FileRule::pdfOnly(), ownerUserId: $this->mhs2->id,
        ));

        expect($meta->storedName)->toBe('11s22002_Umum_spm_siap_maju_v1.pdf')->and($meta->uploadedBy)->toBe($this->koor->id);
    });

    it('unggahan kedua pada rangkaian yang sama menjadi v2', function () {
        $again = $this->storage->store(realUpload('lagi.pdf', PDF_BYTES.'x'), new FileStoreRequest(
            uploadedBy: $this->mhs->id, kind: 'bukti toefl', rule: FileRule::pdfOnly(), stageId: $this->sempro,
        ));

        expect($again->storedName)->toBe('11s22001_SeminarProposal_bukti_toefl_v2.pdf')->and($again->version)->toBe(2);
    });

    it('replace membuat versi baru dan menonaktifkan versi lama', function () {
        $new = $this->storage->replace($this->proof->id, realUpload('revisi.pdf', PDF_BYTES.'%rev'), $this->mhs->id);

        expect($new->version)->toBe(2)->and($new->isActive)->toBeTrue()
            ->and($new->storedName)->toBe('11s22001_SeminarProposal_bukti_toefl_v2.pdf')
            ->and($new->stageId)->toBe($this->sempro)
            ->and(DB::table('files')->where('id', $this->proof->id)->value('is_active'))->toBeFalse();

        // Versi lama tidak bisa diganti lagi (409).
        expect(fn () => $this->storage->replace($this->proof->id, realUpload('x.pdf', PDF_BYTES), $this->mhs->id))
            ->toThrow(RuleViolationException::class);
    });

    it('replace ditolak untuk bukan pengunggah, diizinkan untuk anggota kelompok file', function () {
        expect(fn () => $this->storage->replace($this->proof->id, realUpload('x.pdf', PDF_BYTES), $this->mhs2->id))
            ->toThrow(NotAuthorizedException::class);

        $group = Seed::group($this->if, $this->period, $this->koor->id, ['version' => 1]);
        $regs = [$this->mhs->id => $this->reg, $this->mhs2->id => Seed::registration($this->mhs2->id, $this->period, [], 'eligible')];
        foreach ($regs as $studentId => $regId) {
            DB::table('group_members')->insert([
                'ta_group_id' => $group, 'student_id' => $studentId, 'ta_registration_id' => $regId,
                'is_active' => true, 'joined_at' => now(),
            ]);
        }
        $doc = $this->storage->store(realUpload('proposal.pdf', PDF_BYTES), new FileStoreRequest(
            uploadedBy: $this->mhs->id, kind: 'proposal', rule: FileRule::pdfOnly(), groupId: $group, stageId: $this->sempro,
        ));

        $new = $this->storage->replace($doc->id, realUpload('proposal2.pdf', PDF_BYTES.'2'), $this->mhs2->id);
        expect($new->version)->toBe(2)->and($new->groupId)->toBe($group)->and($new->uploadedBy)->toBe($this->mhs2->id);
    });

    it('replace file yang tidak ada = ResourceNotFoundException', function () {
        expect(fn () => $this->storage->replace(999999, realUpload('x.pdf', PDF_BYTES), $this->mhs->id))
            ->toThrow(ResourceNotFoundException::class);
    });

    it('replace wajib format yang sama dengan versi lama', function () {
        expect(fn () => $this->storage->replace($this->proof->id, realUpload('x.png', "\x89PNG\r\n\x1a\n".str_repeat("\0", 32)), $this->mhs->id))
            ->toThrow(ValidationException::class);
    });

    it('menolak ekstensi, MIME asli, dan ukuran yang tidak sesuai (422 di kolom file)', function (string $name, string $content, FileRule $rule, string $message) {
        try {
            $this->storage->store(realUpload($name, $content), new FileStoreRequest(uploadedBy: $this->mhs->id, kind: 'x', rule: $rule));
            $this->fail('Seharusnya ValidationException');
        } catch (ValidationException $e) {
            expect($e->errors()['file'][0])->toContain($message);
        }
        expect(DB::table('files')->where('uploaded_by', $this->mhs->id)->count())->toBe(1); // hanya file beforeEach
    })->with([
        'ekstensi' => ['virus.exe', 'MZ', FileRule::pdfOnly(), 'Format file harus: pdf'],
        'MIME palsu' => ['palsu.pdf', 'hanya teks biasa', FileRule::pdfOnly(), 'Isi file tidak sesuai format .pdf'],
        'ukuran' => ['besar.pdf', PDF_BYTES.str_repeat('0', 1024 * 1024), FileRule::pdfOnly(1), 'Ukuran file maksimal 1 MB'],
        'allowed_formats' => ['catatan.docx', PDF_BYTES, FileRule::fromAllowedFormats('pdf, .DOCX', 10), 'Isi file tidak sesuai format .docx'],
    ]);

    it('rule ValidUploadedFile bisa dipakai langsung di validator fitur', function () {
        $ok = Validator::make(['file' => realUpload('a.pdf', PDF_BYTES)], ['file' => [new ValidUploadedFile(FileRule::pdfOnly())]]);
        $bad = Validator::make(['file' => 'bukan berkas'], ['file' => [new ValidUploadedFile(FileRule::pdfOnly())]]);

        expect($ok->passes())->toBeTrue()->and($bad->fails())->toBeTrue();
    });
});

describe('FileAccessService dan API /files (M00-05)', function () {
    it('metadata: pemilik, Koordinator prodi, BAAF boleh; lainnya 403', function () {
        foreach ([$this->mhs, $this->koor, $this->baaf] as $u) {
            Sanctum::actingAs($u, ['modul1:*']);
            $this->getJson("/api/v1/files/{$this->proof->id}")->assertOk()
                ->assertJsonPath('data.stored_name', '11s22001_SeminarProposal_bukti_toefl_v1.pdf')
                ->assertJsonPath('data.checksum_sha256', hash('sha256', PDF_BYTES))
                ->assertJsonPath('data.stage.name', 'Seminar Proposal')
                ->assertJsonPath('data.uploaded_by.username', '11s22001')
                ->assertJsonPath('data.active_version_id', $this->proof->id)
                ->assertJsonPath('data.can_download', true)
                ->assertJsonMissingPath('data.path');
        }
        foreach ([$this->mhs2, $this->koorTe] as $u) {
            Sanctum::actingAs($u, ['modul1:*']);
            $this->getJson("/api/v1/files/{$this->proof->id}")->assertForbidden();
            $this->postJson("/api/v1/files/{$this->proof->id}/download-url")->assertForbidden();
        }
    });

    it('menampilkan riwayat versi dan versi aktif', function () {
        $new = $this->storage->replace($this->proof->id, realUpload('r.pdf', PDF_BYTES.'r'), $this->mhs->id);
        DB::table('registration_requirement_items')->where('proof_file_id', $this->proof->id)->update(['proof_file_id' => $new->id]);

        Sanctum::actingAs($this->mhs, ['modul1:*']);
        $this->getJson("/api/v1/files/{$new->id}")->assertOk()
            ->assertJsonPath('data.version', 2)
            ->assertJsonPath('data.active_version_id', $new->id)
            ->assertJsonCount(2, 'data.versions');
        // Versi lama tidak lagi dirujuk fitur mana pun → tidak dikenali → 404.
        $this->getJson("/api/v1/files/{$this->proof->id}")->assertNotFound();
    });

    it('404 untuk file yang tidak ada atau tidak dikenali resolver mana pun; 401 tanpa login', function () {
        $orphan = $this->storage->store(realUpload('o.pdf', PDF_BYTES), new FileStoreRequest(uploadedBy: $this->mhs->id, kind: 'lain', rule: FileRule::pdfOnly()));

        $this->getJson("/api/v1/files/{$this->proof->id}")->assertUnauthorized();

        Sanctum::actingAs($this->baaf, ['modul1:*']);
        $this->getJson('/api/v1/files/999999')->assertNotFound();
        $this->getJson("/api/v1/files/{$orphan->id}")->assertNotFound();
        $this->postJson("/api/v1/files/{$orphan->id}/download-url")->assertNotFound();
    });

    it('resolver pertama yang mengenali file menentukan; akun nonaktif selalu ditolak', function () {
        app()->bind('test.resolver', fn () => new class implements FileAccessResolver
        {
            public function resolve(int $fileId, int $userId, FileAction $action): ?bool
            {
                return $action === FileAction::View ? true : null; // hanya mengizinkan lihat
            }
        });
        app()->tag(['test.resolver'], 'modul1.file_access');
        $orphan = $this->storage->store(realUpload('o.pdf', PDF_BYTES), new FileStoreRequest(uploadedBy: $this->mhs->id, kind: 'lain', rule: FileRule::pdfOnly()));

        expect($this->access->canView($orphan->id, $this->mhs2->id))->toBeTrue()
            ->and($this->access->canDownload($orphan->id, $this->mhs2->id))->toBeFalse();

        DB::table('users')->where('id', $this->mhs->id)->update(['is_active' => false]);
        expect($this->access->canView($this->proof->id, $this->mhs->id))->toBeFalse();
    });

    it('download-url: signed URL berlaku 5 menit (AC3) dan mengunduh isi yang sama (AC4)', function () {
        $this->freezeTime();
        Sanctum::actingAs($this->mhs, ['modul1:*']);
        $res = $this->postJson("/api/v1/files/{$this->proof->id}/download-url")->assertOk();
        $url = $res->json('data.url');

        expect($url)->toContain("/file/{$this->proof->id}/unduh")->toContain('signature=')
            ->and($res->json('data.expires_at'))->toBe(now()->addMinutes(5)->toImmutable()->format(DATE_ATOM));

        $download = $this->actingAs($this->mhs, 'web')->get($url)->assertOk();
        expect($download->streamedContent())->toBe(PDF_BYTES)
            ->and($download->headers->get('Content-Disposition'))->toContain('attachment')->toContain('11s22001_SeminarProposal_bukti_toefl_v1.pdf')
            ->and($download->headers->get('X-Content-Type-Options'))->toBe('nosniff');
    });

    it('signed URL kedaluwarsa atau diubah = 403; dipakai akun lain = 403', function () {
        $url = $this->access->downloadUrl($this->proof->id, $this->mhs->id)->url;

        $this->actingAs($this->mhs2, 'web')->get($url)->assertForbidden();
        $this->actingAs($this->mhs, 'web')->get($url.'x')->assertForbidden();
        $this->actingAs($this->mhs, 'web')->get(str_replace("/file/{$this->proof->id}/", '/file/999/', $url))->assertForbidden();

        $this->travel(6)->minutes();
        $this->actingAs($this->mhs, 'web')->get($url)->assertForbidden();
    });

    it('signed URL tanpa login diarahkan ke halaman login', function () {
        $url = $this->access->downloadUrl($this->proof->id, $this->mhs->id)->url;

        $this->get($url)->assertRedirect('/login');
    });

    it('checksum diperiksa ulang saat unduh (AS-05): berkas berubah = 409', function () {
        $url = $this->access->downloadUrl($this->proof->id, $this->mhs->id)->url;
        Storage::disk('local')->put(DB::table('files')->where('id', $this->proof->id)->value('path'), 'dirusak');

        $this->actingAs($this->mhs, 'web')->get($url)->assertStatus(409);
    });

    it('pratinjau PDF tampil inline (M05-06)', function () {
        Sanctum::actingAs($this->koor, ['modul1:*']);
        $url = $this->postJson("/api/v1/files/{$this->proof->id}/preview-url")->assertOk()->json('data.url');

        $res = $this->actingAs($this->koor, 'web')->get($url)->assertOk();
        expect($res->headers->get('Content-Disposition'))->toStartWith('inline')
            ->and($res->headers->get('Content-Type'))->toBe('application/pdf');
    });
});

it('files:prune-orphans menghapus berkas yatim yang lebih tua dari masa tenggang saja', function () {
    $disk = Storage::disk('local');
    $known = DB::table('files')->where('id', $this->proof->id)->value('path');
    $disk->put('modul1/files/2026/01/yatim-lama.pdf', 'x');
    $disk->put('modul1/files/2026/01/yatim-baru.pdf', 'x');
    $old = now()->subHours(25)->getTimestamp();
    touch($disk->path('modul1/files/2026/01/yatim-lama.pdf'), $old);
    touch($disk->path($known), $old);

    $this->artisan('files:prune-orphans')->assertSuccessful();

    $disk->assertMissing('modul1/files/2026/01/yatim-lama.pdf');
    $disk->assertExists('modul1/files/2026/01/yatim-baru.pdf');
    $disk->assertExists($known);
});

it('komponen file-link mengarahkan ke signed URL atau menampilkan pesan bila tidak berhak', function () {
    Livewire\Livewire::actingAs($this->mhs)
        ->test(FileLink::class, ['fileId' => $this->proof->id])
        ->call('open')
        ->assertRedirectContains("/file/{$this->proof->id}/unduh");

    // Mode pratinjau tidak mengunduh: membuka jendela pratinjau di halaman yang sama.
    Livewire\Livewire::actingAs($this->mhs)
        ->test(FileLink::class, ['fileId' => $this->proof->id, 'preview' => true])
        ->call('open')
        ->assertNoRedirect()
        ->assertSet('previewKind', 'pdf')
        ->assertSee("/file/{$this->proof->id}/pratinjau", false)
        ->call('closePreview')
        ->assertSet('previewUrl', null);

    Livewire\Livewire::actingAs($this->mhs2)
        ->test(FileLink::class, ['fileId' => $this->proof->id, 'preview' => true])
        ->call('open')
        ->assertNoRedirect()
        ->assertSee('Anda tidak berhak membuka file ini.');
});

it('pratinjau DOCX (lembar bimbingan/MoM/LA dari template Word) dirender di peramban, bukan "tidak bisa dipratinjau"', function () {
    DB::table('files')->where('id', $this->proof->id)->update([
        'mime_type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'stored_name' => 'lembar-bimbingan.docx',
    ]);

    Livewire\Livewire::actingAs($this->mhs)
        ->test(FileLink::class, ['fileId' => $this->proof->id, 'preview' => true])
        ->call('open')
        ->assertSet('previewKind', 'docx')
        ->assertSee('pratinjauDocx', false)
        ->assertDontSee('tidak bisa dipratinjau');
});
