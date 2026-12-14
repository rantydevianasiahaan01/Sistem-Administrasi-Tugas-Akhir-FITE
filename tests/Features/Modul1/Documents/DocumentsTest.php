<?php

declare(strict_types=1);

// Documents — FR-M05-01 (pengumpulan per tahap: per kelompok / per mahasiswa, jendela timeline, validasi
// berkas), FR-M05-03 (review pembimbing + riwayat), FR-M05-04 (Turnitin & GenAI + validasi Koordinator),
// kontrak publik DocumentReader. Acuan: Route API v3 §9; Spesifikasi Kontrak §3.10.

use App\Contracts\Modul1\Common\NotAuthorizedException;
use App\Contracts\Modul1\Documents\DocumentReader;
use App\Contracts\Modul1\Documents\SubmissionStatus;
use App\Contracts\Modul1\Files\FileAccessService;
use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Models\AccountType;
use App\Modules\Modul1\Contracts\Configuration\ConfigurationSnapshotBuilder;
use App\Modules\Modul1\Features\Configuration\Livewire\RequiredDocuments;
use App\Modules\Modul1\Features\Documents\Livewire\GroupDocuments;
use App\Modules\Modul1\Features\Documents\Livewire\LaMomValidationQueue;
use App\Modules\Modul1\Features\Documents\Livewire\SimilarityChecks;
use App\Modules\Modul1\Features\Documents\Livewire\SimilarityValidationQueue;
use App\Modules\Modul1\Features\Documents\Livewire\SubmissionShow;
use App\Modules\Modul1\Features\Documents\Models\DocumentSubmission;
use App\Modules\Modul1\Features\Documents\Services\DatabaseDocumentReader;
use App\Modules\Modul1\Features\Documents\Services\DocumentSubmissionService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use Tests\Features\Modul1\Support\Seed;

const DOC_PDF = "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF\n";

function docPdf(string $name = 'proposal.pdf', string $extra = ''): UploadedFile
{
    $path = tempnam(sys_get_temp_dir(), 'doc');
    file_put_contents($path, DOC_PDF.$extra);

    return new UploadedFile($path, $name, null, null, true);
}

function docsUrl(object $t): string
{
    return "/api/v1/groups/{$t->group}/stages/{$t->sempro}/documents";
}

function as_($user): void
{
    Sanctum::actingAs($user, ['modul1:*']);
}

/** Unggah Proposal sebagai anggota pertama; kembalikan id pengumpulan. */
function uploadProposal($test, string $extra = 'v1'): int
{
    as_($test->mhs[0]);

    return (int) $test->post(docsUrl($test), ['required_document_id' => $test->proposal, 'file' => docPdf('Proposal.pdf', $extra)], ['Accept' => 'application/json'])
        ->assertCreated()->json('data.id');
}

function similarityPayload($test, int $submissionId, float $turnitin, float $genai): array
{
    return [
        'document_submission_id' => $submissionId, 'turnitin_percent' => $turnitin, 'genai_percent' => $genai,
        'turnitin_proof' => docPdf('turnitin.pdf', (string) $turnitin), 'genai_proof' => docPdf('genai.pdf', (string) $genai),
    ];
}

beforeEach(function () {
    Seed::bindRealReaders();
    Storage::fake('local');
    $this->if = Seed::program('IF');
    $this->te = Seed::program('TE');
    $this->period = Seed::period($this->if);
    Seed::profile($this->if, $this->period);
    $this->sempro = Seed::stage($this->if, $this->period, 'Seminar Proposal', 1);

    $doc = fn (string $name, string $scope, ?float $t, ?float $g, string $formats = 'pdf') => (int) DB::table('required_documents')->insertGetId([
        'stage_id' => $this->sempro, 'name' => $name, 'allowed_formats' => $formats, 'max_size_mb' => 1, 'scope' => $scope,
        'is_required' => true, 'turnitin_limit' => $t, 'genai_limit' => $g, 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
    ]);
    $this->proposal = $doc('Proposal TA', 'per_group', 25, 20);
    $this->lembar = $doc('Lembar persetujuan', 'per_student', null, null);

    $this->koor = Seed::user(AccountType::Coordinator, $this->if);
    $this->koorTe = Seed::user(AccountType::Coordinator, $this->te);
    $this->baaf = Seed::user(AccountType::Baaf);
    $this->p1 = Seed::user(AccountType::Lecturer, $this->if);
    $this->p2 = Seed::user(AccountType::Lecturer, $this->if);
    $this->penguji = Seed::user(AccountType::Lecturer, $this->if);
    $this->dosenLain = Seed::user(AccountType::Lecturer, $this->if);
    $this->mhs = [Seed::user(AccountType::Student, $this->if, '11s22001'), Seed::user(AccountType::Student, $this->if, '11s22002')];
    $this->lain = Seed::user(AccountType::Student, $this->if);

    $snapshot = app(ConfigurationSnapshotBuilder::class)->current($this->if, $this->period)->snapshot;
    $this->group = Seed::group($this->if, $this->period, $this->koor->id, $snapshot);
    foreach ($this->mhs as $m) {
        DB::table('group_members')->insert([
            'ta_group_id' => $this->group, 'student_id' => $m->id, 'is_active' => true, 'joined_at' => now(),
            'ta_registration_id' => Seed::registration($m->id, $this->period, [], 'eligible'),
        ]);
    }
    foreach (['supervisor_1' => $this->p1, 'supervisor_2' => $this->p2, 'examiner_1' => $this->penguji] as $role => $u) {
        DB::table('group_lecturers')->insert([
            'ta_group_id' => $this->group, 'lecturer_id' => $u->id, 'role' => $role, 'assigned_by' => $this->koor->id,
            'assigned_at' => now(), 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }
    DB::table('ta_groups')->where('id', $this->group)->update(['is_published' => true, 'published_at' => now(), 'room_stage' => 'c']);
});

describe('pengumpulan (FR-M05-01)', function () {
    it('checklist: satu item per kelompok + satu per anggota untuk per_student, status awal belum diunggah (AC1–AC2)', function () {
        as_($this->mhs[0]);
        $this->getJson(docsUrl($this))->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.name', 'Proposal TA')->assertJsonPath('data.0.student', null)
            ->assertJsonPath('data.0.status', 'not_uploaded')->assertJsonPath('data.0.turnitin_limit', 25)
            ->assertJsonPath('data.1.student.id', $this->mhs[0]->id)->assertJsonPath('data.2.student.id', $this->mhs[1]->id)
            ->assertJsonPath('window', null)->assertJsonPath('can_upload', true);

        foreach ([$this->p1, $this->koor, $this->baaf, $this->penguji] as $u) {
            as_($u);
            $this->getJson(docsUrl($this))->assertOk()->assertJsonPath('can_upload', false);
        }
        foreach ([$this->lain, $this->koorTe, $this->dosenLain] as $u) {
            as_($u);
            $this->getJson(docsUrl($this))->assertForbidden();
        }
    });

    it('unggah: per_group oleh satu anggota, per_student milik pengunggah; unggah ulang menggantikan berkas; pembimbing diberi notifikasi', function () {
        $id = uploadProposal($this);
        $first = DB::table('document_submissions')->where('id', $id)->value('file_id');
        expect(DB::table('document_submissions')->where('id', $id)->value('status'))->toBe('pending_review')
            ->and(DB::table('notifications')->where('notifiable_id', $this->p1->id)->value('type'))->toBe('m1.document_uploaded');

        as_($this->mhs[1]);
        $again = $this->post(docsUrl($this), ['required_document_id' => $this->proposal, 'file' => docPdf('Proposal v2.pdf', 'v2')], ['Accept' => 'application/json'])
            ->assertCreated()->assertJsonPath('data.file.original_name', 'Proposal v2.pdf')->json('data.id');
        expect($again)->toBe($id)->and(DB::table('document_submissions')->where('id', $id)->value('file_id'))->not->toBe($first);

        $mine = $this->post(docsUrl($this), ['required_document_id' => $this->lembar, 'file' => docPdf('lembar.pdf')], ['Accept' => 'application/json'])
            ->assertCreated()->assertJsonPath('data.student.id', $this->mhs[1]->id)->json('data.id');
        expect(DB::table('document_submissions')->where('ta_group_id', $this->group)->count())->toBe(2);
        expect($mine)->not->toBe($id);
    });

    it('validasi: format/MIME/ukuran dari dokumen wajib (422), dokumen bukan tahap ini (422), bukan anggota (403)', function () {
        as_($this->mhs[0]);
        $docx = tempnam(sys_get_temp_dir(), 'doc');
        file_put_contents($docx, 'bukan pdf');
        $this->post(docsUrl($this), ['required_document_id' => $this->proposal, 'file' => new UploadedFile($docx, 'p.pdf', null, null, true)], ['Accept' => 'application/json'])
            ->assertUnprocessable()->assertJsonValidationErrors('file');
        $this->post(docsUrl($this), ['required_document_id' => $this->proposal, 'file' => docPdf('besar.pdf', str_repeat('0', 1024 * 1024 + 10))], ['Accept' => 'application/json'])
            ->assertUnprocessable()->assertJsonValidationErrors('file');
        $this->post(docsUrl($this), ['required_document_id' => 999999, 'file' => docPdf()], ['Accept' => 'application/json'])
            ->assertUnprocessable()->assertJsonValidationErrors('required_document_id');

        foreach ([$this->p1, $this->koor, $this->lain] as $u) {
            as_($u);
            $this->post(docsUrl($this), ['required_document_id' => $this->proposal, 'file' => docPdf()], ['Accept' => 'application/json'])->assertForbidden();
        }
    });

    it('jendela timeline tahap (R7): di luar jendela 409; sebelum pembimbing dipublikasikan 409', function () {
        DB::table('timeline_activities')->insert([
            'academic_period_id' => $this->period, 'stage_id' => $this->sempro, 'activity_type' => 'ta_activity', 'name' => 'Pengumpulan proposal',
            'week_number' => 5, 'normal_open_at' => now()->subDays(10), 'normal_close_at' => now()->subDay(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        as_($this->mhs[0]);
        $this->getJson(docsUrl($this))->assertJsonPath('window.open', false)->assertJsonPath('window.name', 'Pengumpulan proposal');
        $this->post(docsUrl($this), ['required_document_id' => $this->proposal, 'file' => docPdf()], ['Accept' => 'application/json'])->assertStatus(409);

        DB::table('timeline_activities')->delete();
        DB::table('ta_groups')->where('id', $this->group)->update(['is_published' => false]);
        $this->post(docsUrl($this), ['required_document_id' => $this->proposal, 'file' => docPdf()], ['Accept' => 'application/json'])
            ->assertStatus(409)->assertJsonPath('reasons.0.code', 'room_locked');
    });

    it('tahap bukan milik periode kelompok = 404; detail pengumpulan sesuai peran', function () {
        $stageTe = Seed::stage($this->te, Seed::period($this->te), 'Lain', 1);
        as_($this->mhs[0]);
        $this->getJson("/api/v1/groups/{$this->group}/stages/$stageTe/documents")->assertNotFound();

        $id = uploadProposal($this);
        foreach ([$this->mhs[1], $this->p2, $this->koor, $this->baaf, $this->penguji] as $u) {
            as_($u);
            $this->getJson("/api/v1/document-submissions/$id")->assertOk()->assertJsonPath('data.status', 'pending_review');
        }
        as_($this->lain);
        $this->getJson("/api/v1/document-submissions/$id")->assertForbidden();

        // Berkas dokumen: semua peran kelompok boleh unduh; orang luar tidak.
        $fileId = (int) DB::table('document_submissions')->where('id', $id)->value('file_id');
        $files = app(FileAccessService::class);
        expect($files->canDownload($fileId, $this->penguji->id))->toBeTrue()
            ->and($files->canDownload($fileId, $this->lain->id))->toBeFalse();
    });
});

describe('review pembimbing (FR-M05-03)', function () {
    it('revisi wajib berkomentar (422); keputusan mengubah status; riwayat tersimpan; anggota diberi notifikasi', function () {
        $id = uploadProposal($this);
        as_($this->p1);
        $this->postJson("/api/v1/document-submissions/$id/reviews", ['decision' => 'revision_needed'])->assertUnprocessable()->assertJsonValidationErrors('comment');
        $this->postJson("/api/v1/document-submissions/$id/reviews", ['decision' => 'revision_needed', 'comment' => 'Perbaiki Bab 2.'])
            ->assertCreated()->assertJsonPath('data.decision', 'revision_needed');
        expect(DB::table('document_submissions')->where('id', $id)->value('status'))->toBe('revision_needed')
            ->and(DB::table('notifications')->where('notifiable_id', $this->mhs[0]->id)->value('type'))->toBe('m1.document_reviewed');
        $this->postJson("/api/v1/document-submissions/$id/reviews", ['decision' => 'approved'])->assertStatus(409); // tidak sedang menunggu review

        uploadProposal($this, 'v2'); // unggah ulang → kembali pending_review
        as_($this->p2);
        $this->postJson("/api/v1/document-submissions/$id/reviews", ['decision' => 'approved'])->assertCreated();
        $this->getJson("/api/v1/document-submissions/$id/reviews")->assertOk()->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.comment', 'Perbaiki Bab 2.')->assertJsonPath('data.1.decision', 'approved');

        // Dokumen yang disetujui terkunci.
        as_($this->mhs[0]);
        $this->post(docsUrl($this), ['required_document_id' => $this->proposal, 'file' => docPdf('x.pdf', 'v3')], ['Accept' => 'application/json'])
            ->assertStatus(409)->assertJsonPath('reasons.0.code', 'document_approved');
    });

    it('hanya pembimbing kelompok yang mereview; riwayat untuk anggota/pembimbing/Koordinator saja', function () {
        $id = uploadProposal($this);
        foreach ([$this->koor, $this->penguji, $this->dosenLain, $this->mhs[0]] as $u) {
            as_($u);
            $this->postJson("/api/v1/document-submissions/$id/reviews", ['decision' => 'approved'])->assertForbidden();
        }
        foreach ([$this->mhs[0], $this->p1, $this->koor] as $u) {
            as_($u);
            $this->getJson("/api/v1/document-submissions/$id/reviews")->assertOk();
        }
        foreach ([$this->penguji, $this->baaf] as $u) {
            as_($u);
            $this->getJson("/api/v1/document-submissions/$id/reviews")->assertForbidden();
        }
    });
});

describe('Kelola dokumen wajib dari tab Dokumen (12 Des 2026)', function () {
    it('Koordinator TA menambah dan menonaktifkan dokumen wajib langsung dari tab Dokumen; mahasiswa dan dosen tidak', function () {
        Livewire::actingAs($this->mhs[0])->test(GroupDocuments::class, ['groupId' => $this->group])->assertDontSee('Kelola dokumen');
        Livewire::actingAs($this->p1)->test(GroupDocuments::class, ['groupId' => $this->group])->assertDontSee('Kelola dokumen');
        Livewire::actingAs($this->koor)->test(GroupDocuments::class, ['groupId' => $this->group])
            ->assertSee('Kelola dokumen')->assertSee('Kelola dokumen wajib · Seminar Proposal');

        // Periode sudah punya kelompok: tambah, nonaktifkan, dan hapus (dokumen tanpa unggahan) boleh.
        $panel = ['studyProgram' => $this->if, 'period' => $this->period, 'stageId' => $this->sempro, 'tertanam' => true];
        Livewire::actingAs($this->koor)->test(RequiredDocuments::class, $panel)
            ->assertDontSee('dinonaktifkan, bukan dihapus')
            ->call('create')->assertDispatched('buka-modal', 'form-dokumen-wajib')
            ->set('name', 'Surat Pernyataan Orisinalitas')->set('formats', ['pdf'])->set('maxSizeMb', 5)->call('save')
            ->assertHasNoErrors()->assertDispatched('dokumen-wajib-berubah')->assertSee('Surat Pernyataan Orisinalitas')
            ->call('toggleActive', $this->lembar)->assertSee('Dokumen dinonaktifkan.');

        Livewire::actingAs($this->mhs[0])->test(GroupDocuments::class, ['groupId' => $this->group])
            ->assertSee('Surat Pernyataan Orisinalitas')->assertDontSee('Lembar persetujuan');
    });
});

describe('Turnitin & GenAI (FR-M05-04)', function () {
    it('hasil yang dikirim menyalakan lencana merah menu Validasi Dokumen Koordinator TA', function () {
        $id = uploadProposal($this);
        $this->post("/api/v1/groups/{$this->group}/similarity-checks", similarityPayload($this, $id, 12.5, 4), ['Accept' => 'application/json'])->assertCreated();

        $this->actingAs($this->koor);
        expect($this->getJson(route('m1.menu.badges'))->json())->toMatchArray(['m1.validasi-dokumen.index' => 1]);
        $this->get(route('m1.validasi-dokumen.index'))->assertOk()->assertSee('Menunggu validasi (1)')->assertSee('Proposal TA')->assertSee('12.5%');

        // Diputuskan langsung dari antrean: Tolak wajib catatan, lalu Terima.
        $checkId = (int) DB::table('similarity_checks')->value('id');
        Livewire::actingAs($this->koor)->test(SimilarityValidationQueue::class)
            ->call('bukaTolak', $checkId)->call('tolak')->assertHasErrors('catatan')
            ->call('terima', $checkId)->assertHasNoErrors()->assertSee('diterima.')->assertSee('Menunggu validasi (0)');
        expect(DB::table('similarity_checks')->where('id', $checkId)->value('status'))->toBe('passed');
    });

    it('kirim hasil: di bawah batas tersimpan pending; satu hasil per dokumen (409); dokumen tanpa batas 422', function () {
        $id = uploadProposal($this);
        $this->post("/api/v1/groups/{$this->group}/similarity-checks", similarityPayload($this, $id, 12.5, 4), ['Accept' => 'application/json'])
            ->assertCreated()->assertJsonPath('data.status', 'pending')->assertJsonPath('data.validation', 'pending')
            ->assertJsonPath('data.exceeds_limit', false)->assertJsonPath('data.turnitin_passed', true);
        expect(DB::table('notifications')->where('notifiable_id', $this->koor->id)->value('type'))->toBe('m1.similarity_submitted');
        $this->post("/api/v1/groups/{$this->group}/similarity-checks", similarityPayload($this, $id, 10, 3), ['Accept' => 'application/json'])
            ->assertStatus(409)->assertJsonPath('reasons.0.code', 'similarity_exists');

        $lembar = $this->post(docsUrl($this), ['required_document_id' => $this->lembar, 'file' => docPdf('l.pdf')], ['Accept' => 'application/json'])->json('data.id');
        $this->post("/api/v1/groups/{$this->group}/similarity-checks", similarityPayload($this, $lembar, 1, 1), ['Accept' => 'application/json'])
            ->assertUnprocessable()->assertJsonValidationErrors('document_submission_id');
        $this->post("/api/v1/groups/{$this->group}/similarity-checks", similarityPayload($this, $id, 101, -1), ['Accept' => 'application/json'])
            ->assertUnprocessable()->assertJsonValidationErrors(['turnitin_percent', 'genai_percent']);
    });

    it('di atas batas: tersimpan + peringatan (AC3) + pembimbing diberi notifikasi', function () {
        $id = uploadProposal($this);
        $this->post("/api/v1/groups/{$this->group}/similarity-checks", similarityPayload($this, $id, 31, 4), ['Accept' => 'application/json'])
            ->assertCreated()->assertJsonPath('data.exceeds_limit', true)->assertJsonPath('data.turnitin_passed', false)->assertJsonPath('data.genai_passed', true);
        expect(DB::table('similarity_checks')->where('document_submission_id', $id)->value('supervisor_notified_at'))->not->toBeNull()
            ->and(DB::table('notifications')->where('notifiable_id', $this->p1->id)->where('type', 'm1.similarity_exceeds')->exists())->toBeTrue();
    });

    it('validasi Koordinator (AC1, AC4): tolak wajib catatan, PBB 403, sudah divalidasi 409, ditolak boleh kirim ulang', function () {
        $id = uploadProposal($this);
        $checkId = $this->post("/api/v1/groups/{$this->group}/similarity-checks", similarityPayload($this, $id, 30, 25), ['Accept' => 'application/json'])->json('data.id');

        foreach ([$this->p1, $this->koorTe, $this->mhs[0], $this->baaf] as $u) {
            as_($u);
            $this->postJson("/api/v1/similarity-checks/$checkId/validate", ['result' => 'pass'])->assertForbidden();
        }
        as_($this->koor);
        $this->postJson("/api/v1/similarity-checks/$checkId/validate", ['result' => 'fail'])->assertUnprocessable()->assertJsonValidationErrors('note');
        $this->postJson("/api/v1/similarity-checks/$checkId/validate", ['result' => 'fail', 'note' => 'Bukti Turnitin tidak terbaca.'])
            ->assertOk()->assertJsonPath('data.status', 'failed')->assertJsonPath('data.validation', 'fail');
        $this->postJson("/api/v1/similarity-checks/$checkId/validate", ['result' => 'pass'])->assertStatus(409);
        expect(DB::table('similarity_checks')->where('id', $checkId)->value('validated_by'))->toBe($this->koor->id);

        as_($this->mhs[1]);
        $this->post("/api/v1/groups/{$this->group}/similarity-checks", similarityPayload($this, $id, 20, 10), ['Accept' => 'application/json'])
            ->assertCreated()->assertJsonPath('data.id', $checkId)->assertJsonPath('data.status', 'pending')->assertJsonPath('data.exceeds_limit', false);
        as_($this->koor);
        $this->postJson("/api/v1/similarity-checks/$checkId/validate", ['result' => 'pass'])->assertOk()->assertJsonPath('data.status', 'passed');
        $this->getJson("/api/v1/groups/{$this->group}/similarity-checks")->assertOk()
            ->assertJsonPath('data.0.document_name', 'Proposal TA')->assertJsonCount(4, 'data.0.history');

        as_($this->penguji);
        $this->getJson("/api/v1/groups/{$this->group}/similarity-checks")->assertForbidden();
    });
});

describe('kontrak DocumentReader', function () {
    it('memakai implementasi asli; item checklist + status + similarity', function () {
        $reader = app(DocumentReader::class);
        expect($reader)->toBeInstanceOf(DatabaseDocumentReader::class);

        $id = uploadProposal($this);
        $this->post("/api/v1/groups/{$this->group}/similarity-checks", similarityPayload($this, $id, 12, 4), ['Accept' => 'application/json'])->assertCreated();

        $items = $reader->forStage($this->group, $this->sempro);
        expect($items)->toHaveCount(3)
            ->and($items[0]->status)->toBe(SubmissionStatus::PendingReview)
            ->and($items[0]->fileId)->not->toBeNull()
            ->and($items[0]->similarity?->validation)->toBe('pending')
            ->and($items[1]->status)->toBe(SubmissionStatus::NotUploaded)
            ->and($items[1]->studentId)->toBe($this->mhs[0]->id)
            ->and($reader->forStage(999999, $this->sempro))->toBe([]);
    });
});

describe('halaman web', function () {
    it('akses halaman per peran; fitur Dokumen terbuka di ruang kelompok', function () {
        $this->actingAs($this->mhs[0])->get("/kelompok/{$this->group}/dokumen")->assertOk()->assertSee('Proposal TA')->assertSee('Lembar persetujuan');
        $this->actingAs($this->penguji)->get("/kelompok/{$this->group}/dokumen")->assertOk();
        $this->actingAs($this->lain)->get("/kelompok/{$this->group}/dokumen")->assertForbidden();
        $this->actingAs($this->koor)->get("/kelompok/{$this->group}/similarity")->assertOk()->assertSee('Similarity');
        $this->actingAs($this->penguji)->get("/kelompok/{$this->group}/similarity")->assertForbidden();

        as_($this->mhs[0]);
        $features = collect($this->getJson("/api/v1/groups/{$this->group}/workspace")->json('data.features'))->keyBy('key');
        expect($features['documents']['url'])->toBe(route('m1.groups.documents', $this->group))
            ->and($features['similarity']['url'])->toBe(route('m1.groups.similarity', $this->group));
    });

    it('alur Livewire: anggota simpan draf → kirim → pembimbing review revisi → anggota unggah ulang → setujui; similarity divalidasi Koordinator', function () {
        $pdf = fn (string $n) => UploadedFile::fake()->createWithContent($n, DOC_PDF.$n);

        // Prototipe v6: unggahan tersimpan sebagai draf; pembimbing belum melihatnya sampai dikirim.
        Livewire::actingAs($this->mhs[0])->test(GroupDocuments::class, ['groupId' => $this->group])
            ->assertSee('Belum diunggah')
            ->set("uploads.{$this->proposal}", $pdf('proposal.pdf'))->call('unggah', $this->proposal)
            ->assertHasNoErrors()->assertSee('Draf · belum dikirim')->assertSee('Kirim 1 draf');
        $id = (int) DB::table('document_submissions')->where('required_document_id', $this->proposal)->value('id');
        Livewire::actingAs($this->p1)->test(GroupDocuments::class, ['groupId' => $this->group])->assertDontSee('proposal.pdf')->assertDontSee('Tinjau');
        Livewire::actingAs($this->mhs[0])->test(GroupDocuments::class, ['groupId' => $this->group])
            ->call('kirim', $id)->assertHasNoErrors()->assertSee('Menunggu review')->assertSee('Tarik ke draf');

        $this->actingAs($this->p1)->get("/kelompok/{$this->group}/dokumen/$id")->assertOk()->assertSee('Keputusan pembimbing')->assertSee('Setujui dokumen');
        Livewire::actingAs($this->p1)->test(SubmissionShow::class, ['groupId' => $this->group, 'submissionId' => $id])
            ->set('decision', 'revision_needed')->call('review')->assertHasErrors('comment')
            ->set('comment', 'Tambah metodologi.')->call('review')->assertHasNoErrors()->assertSee('Tambah metodologi.');

        Livewire::actingAs($this->mhs[1])->test(GroupDocuments::class, ['groupId' => $this->group])
            ->assertSee('Tambah metodologi.')
            ->set("uploads.{$this->proposal}", $pdf('proposal-v2.pdf'))->call('unggah', $this->proposal)->assertHasNoErrors()
            ->call('kirimSemua')->assertSee('1 dokumen terkirim');
        Livewire::actingAs($this->p2)->test(SubmissionShow::class, ['groupId' => $this->group, 'submissionId' => $id])
            ->set('decision', 'approved')->call('review')->assertHasNoErrors();
        expect(DB::table('document_submissions')->where('id', $id)->value('status'))->toBe('approved');

        Livewire::actingAs($this->mhs[0])->test(SimilarityChecks::class, ['groupId' => $this->group])
            ->set('submissionId', $id)->set('turnitin', '40')->set('genai', '5')
            ->set('turnitinProof', $pdf('t.pdf'))->set('genaiProof', $pdf('g.pdf'))
            ->call('submit')->assertHasNoErrors()->assertSee('Melewati batas');
        $checkId = (int) DB::table('similarity_checks')->where('document_submission_id', $id)->value('id');

        Livewire::actingAs($this->p1)->test(SimilarityChecks::class, ['groupId' => $this->group])->assertDontSee('Terima');
        Livewire::actingAs($this->koor)->test(SimilarityChecks::class, ['groupId' => $this->group])
            ->call('validateCheck', $checkId, 'fail')->assertHasErrors("notes.$checkId")
            ->set("notes.$checkId", 'Turnitin di atas 25%.')->call('validateCheck', $checkId, 'fail')->assertHasNoErrors()->assertSee('Ditolak');
    });
});

describe('prototipe v6: draf dan validasi Koordinator untuk LA MoM per kegiatan', function () {
    it('dokumen bertanda: disetujui pembimbing → menunggu Koordinator → divalidasi; kontrak publik tetap 4 status', function () {
        DB::table('required_documents')->where('id', $this->proposal)->update(['requires_coordinator_validation' => true]);
        $id = uploadProposal($this);
        $sub = DocumentSubmission::query()->findOrFail($id);
        $svc = app(DocumentSubmissionService::class);

        $svc->review($sub, $this->p1, 'approved', null);
        expect($sub->fresh()->status)->toBe('pending_coordinator');
        $reader = fn () => collect(app(DatabaseDocumentReader::class)->forStage($this->group, $this->sempro))->firstWhere('id', $id);
        expect($reader()->status)->toBe(SubmissionStatus::PendingReview)
            ->and(fn () => $svc->coordinatorDecide($sub->fresh(), $this->p1, true, null))->toThrow(NotAuthorizedException::class);

        // Divalidasi di tab Dokumen asesmen halaman Validasi Dokumen (muncul hanya bila ada yang menunggu); lencana menu ikut menyala.
        $this->actingAs($this->koor)->get(route('m1.validasi-dokumen.index', ['tab' => 'asesmen']))->assertOk()->assertSee('Dokumen asesmen')->assertSee('Proposal TA')->assertDontSee('LA MoM');
        expect($this->getJson(route('m1.menu.badges'))->json())->toMatchArray(['m1.validasi-dokumen.index' => 1]);
        Livewire::actingAs($this->koor)->test(LaMomValidationQueue::class)
            ->assertSee('Menunggu validasi (1)')->assertSee('Proposal TA')
            ->call('buka', $id)->call('kembalikan')->assertHasErrors('catatan')
            ->call('validasi', $id)->assertSee('Dokumen divalidasi.')->assertSee('Tervalidasi');
        expect($sub->fresh()->status)->toBe('approved')->and($reader()->status)->toBe(SubmissionStatus::Approved);
    });

    it('draf tidak terlihat dari luar (DocumentReader: belum diunggah, tanpa berkas) dan dapat ditarik kembali setelah dikirim', function () {
        $svc = app(DocumentSubmissionService::class);
        $gate = app(GroupAccessGate::class);
        $row = $svc->upload($gate->summary($this->group), $this->sempro, $this->proposal, docPdf('draf.pdf'), $this->mhs[0], draft: true);
        $reader = fn () => collect(app(DatabaseDocumentReader::class)->forStage($this->group, $this->sempro))->firstWhere('id', $row->id);
        expect($row->status)->toBe('draft')->and($reader()->status)->toBe(SubmissionStatus::NotUploaded)->and($reader()->fileId)->toBeNull();

        $svc->submit($row, $this->mhs[1]);
        expect($row->fresh()->status)->toBe('pending_review');
        $svc->withdraw($row->fresh(), $this->mhs[0]);
        expect($row->fresh()->status)->toBe('draft');
        $svc->discardDraft($row->fresh(), $this->mhs[0]);
        expect($row->fresh()->status)->toBe('not_uploaded')->and($row->fresh()->file_id)->toBeNull();
    });
});

it('lencana merah: menu Kelompok Bimbingan dosen dan tab Dokumen menghitung dokumen menunggu review (13 Des 2026)', function () {
    uploadProposal($this);

    $this->actingAs($this->p1);
    expect($this->getJson(route('m1.menu.badges'))->json())->toMatchArray(['m1.lecturer.supervised' => 1]);
    $this->get(route('m1.groups.documents', ['group' => $this->group]))->assertOk()
        ->assertSee('1 perlu tindakan');
});

it('halaman Anak Bimbingan menandai kelompok yang perlu tindakan pembimbing (13 Des 2026)', function () {
    uploadProposal($this);
    $this->actingAs($this->p1)->get(route('m1.lecturer.supervised'))->assertOk()->assertSee('1 perlu tindakan');
});
