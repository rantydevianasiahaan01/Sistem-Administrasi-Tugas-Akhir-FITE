<?php

declare(strict_types=1);

// Documents M05-01, -03, -04 (+ M05-08 tampilan): unggah dokumen per tahap, review pembimbing, Turnitin & GenAI
// divalidasi Koordinator, halaman Dokumen dan Kesiapan ruang kelompok.

use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\Documents\DocumentReader;
use App\Contracts\Modul1\Documents\SubmissionStatus;
use App\Contracts\Modul1\Files\FileAction;
use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul1\Contracts\Configuration\ConfigurationSnapshotBuilder;
use App\Modules\Modul1\Contracts\Workspace\RoomActor;
use App\Modules\Modul1\Features\Documents\Livewire\DocumentRoom;
use App\Modules\Modul1\Features\Documents\Models\DocumentSubmission;
use App\Modules\Modul1\Features\Documents\Services\DocumentFileAccess;
use App\Modules\Modul1\Features\Documents\Services\DocumentService;
use App\Modules\Modul1\Features\Documents\Services\SimilarityService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Features\Modul1\Support\Seed;
use Tests\TestCase;

uses(TestCase::class, DatabaseTransactions::class);

const DOK_PDF = "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF\n";

function dokPdf(string $name = 'Proposal.pdf'): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, DOK_PDF.$name);
}

function dokActor($test, User $user): RoomActor
{
    $gate = app(GroupAccessGate::class);

    return RoomActor::of($gate, $gate->summary($test->group), $user);
}

beforeEach(function () {
    Seed::bindRealReaders();
    Storage::fake('local');

    $this->if = Seed::program('IF');
    $this->period = Seed::period($this->if);
    $this->koor = Seed::user(AccountType::Coordinator, $this->if);
    $this->p1 = Seed::user(AccountType::Lecturer, $this->if);
    $this->p2 = Seed::user(AccountType::Lecturer, $this->if);
    $this->penguji = Seed::user(AccountType::Lecturer, $this->if);
    $this->mhs1 = Seed::user(AccountType::Student, $this->if);
    $this->mhs2 = Seed::user(AccountType::Student, $this->if);
    $this->mhsLain = Seed::user(AccountType::Student, $this->if);

    Seed::profile($this->if, $this->period);
    $this->stage = Seed::stage($this->if, $this->period, 'Seminar Proposal');
    $this->proposal = (int) DB::table('required_documents')->insertGetId([
        'stage_id' => $this->stage, 'name' => 'Proposal TA', 'allowed_formats' => 'pdf', 'scope' => 'per_group',
        'turnitin_limit' => 20, 'genai_limit' => 10, 'created_at' => now(), 'updated_at' => now(),
    ]);
    $this->lembar = (int) DB::table('required_documents')->insertGetId([
        'stage_id' => $this->stage, 'name' => 'Lembar Bimbingan', 'allowed_formats' => 'pdf', 'scope' => 'per_student',
        'max_size_mb' => 5, 'created_at' => now(), 'updated_at' => now(),
    ]);
    $snapshot = app(ConfigurationSnapshotBuilder::class)->current($this->if, $this->period)->snapshot;
    $this->group = Seed::group($this->if, $this->period, $this->koor->id, $snapshot, 'TAIF-4');
    foreach ([$this->mhs1, $this->mhs2] as $s) {
        DB::table('group_members')->insert([
            'ta_group_id' => $this->group, 'student_id' => $s->id, 'is_active' => true, 'joined_at' => now(),
            'ta_registration_id' => Seed::registration($s->id, $this->period, [], 'eligible'),
        ]);
    }
    foreach (['supervisor_1' => $this->p1, 'supervisor_2' => $this->p2, 'examiner_1' => $this->penguji] as $role => $l) {
        DB::table('group_lecturers')->insert([
            'ta_group_id' => $this->group, 'lecturer_id' => $l->id, 'role' => $role, 'assigned_by' => $this->koor->id,
            'assigned_at' => now(), 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }
    DB::table('ta_groups')->where('id', $this->group)->update(['is_published' => true, 'published_at' => now(), 'room_stage' => 'c']);
});

it('checklist: dokumen per_group satu baris, per_student satu per anggota (M05-01 AC1–AC2)', function () {
    $c = app(DocumentService::class)->checklist(dokActor($this, $this->mhs1));

    expect($c)->toHaveCount(1)->and($c[0]['items'])->toHaveCount(3)
        ->and(collect($c[0]['items'])->where('doc.id', $this->lembar)->pluck('student_id')->sort()->values()->all())
        ->toBe(collect([$this->mhs1->id, $this->mhs2->id])->sort()->values()->all())
        ->and($c[0]['window']['open'])->toBeTrue();
});

it('unggah: anggota saja; format dan ukuran dari konfigurasi; unggah ulang menggantikan; dokumen disetujui terkunci', function () {
    $svc = app(DocumentService::class);
    expect(fn () => $svc->upload(dokActor($this, $this->p1), $this->stage, $this->proposal, dokPdf()))->toThrow(RuleViolationException::class)
        ->and(fn () => $svc->upload(dokActor($this, $this->mhs1), $this->stage, $this->proposal, UploadedFile::fake()->createWithContent('a.docx', 'PK')))
        ->toThrow(ValidationException::class);

    $a = $svc->upload(dokActor($this, $this->mhs1), $this->stage, $this->proposal, dokPdf());
    $b = $svc->upload(dokActor($this, $this->mhs2), $this->stage, $this->proposal, dokPdf('Proposal-v2.pdf'));
    expect($b->id)->toBe($a->id)->and($b->status)->toBe('pending_review')->and($b->student_id)->toBeNull()
        ->and(DocumentSubmission::query()->where('ta_group_id', $this->group)->count())->toBe(1);

    $own = $svc->upload(dokActor($this, $this->mhs2), $this->stage, $this->lembar, dokPdf('Lembar.pdf'));
    expect($own->student_id)->toBe($this->mhs2->id);

    $svc->review(dokActor($this, $this->p2), $b->fresh(), 'approved', '');
    expect(fn () => $svc->upload(dokActor($this, $this->mhs1), $this->stage, $this->proposal, dokPdf('v3.pdf')))->toThrow(RuleViolationException::class);
});

it('jendela unggah: kegiatan "Pengumpulan dokumen" di timeline yang sudah tutup menolak unggahan (409)', function () {
    DB::table('timeline_activities')->insert([
        'academic_period_id' => $this->period, 'stage_id' => $this->stage,
        'activity_type' => 'ta_activity', 'name' => 'Pengumpulan dokumen Seminar Proposal', 'week_number' => 2,
        'normal_open_at' => now()->subDays(20), 'normal_close_at' => now()->subDays(10), 'created_at' => now(), 'updated_at' => now(),
    ]);

    expect(app(DocumentService::class)->window($this->group, $this->stage)['open'])->toBeFalse()
        ->and(fn () => app(DocumentService::class)->upload(dokActor($this, $this->mhs1), $this->stage, $this->proposal, dokPdf()))
        ->toThrow(RuleViolationException::class);
});

it('review: pembimbing 1/2 saja, revisi wajib komentar, riwayat tercatat (M05-03)', function () {
    $svc = app(DocumentService::class);
    $sub = $svc->upload(dokActor($this, $this->mhs1), $this->stage, $this->proposal, dokPdf());

    expect(fn () => $svc->review(dokActor($this, $this->koor), $sub, 'approved', ''))->toThrow(RuleViolationException::class)
        ->and(fn () => $svc->review(dokActor($this, $this->p1), $sub, 'revision_needed', ''))->toThrow(ValidationException::class);

    $svc->review(dokActor($this, $this->p1), $sub, 'revision_needed', 'Perbaiki Bab 2');
    expect($sub->fresh()->status)->toBe('revision_needed')->and($sub->reviews()->count())->toBe(1);

    $svc->upload(dokActor($this, $this->mhs1), $this->stage, $this->proposal, dokPdf('v2.pdf'));
    $svc->review(dokActor($this, $this->p1), $sub->fresh(), 'approved', 'Oke');
    expect($sub->fresh()->status)->toBe('approved')
        ->and(collect(app(DocumentReader::class)->forStage($this->group, $this->stage))->firstWhere('requiredDocumentId', $this->proposal)->status)
        ->toBe(SubmissionStatus::Approved);
});

it('Turnitin & GenAI: 0–100 + dua bukti; di atas batas tetap tersimpan; Koordinator memvalidasi (PBB ditolak); Tidak lolos wajib catatan lalu unggah ulang (M05-04)', function () {
    $sub = app(DocumentService::class)->upload(dokActor($this, $this->mhs1), $this->stage, $this->proposal, dokPdf());
    $svc = app(SimilarityService::class);

    expect(fn () => $svc->submit(dokActor($this, $this->mhs1), $sub->id, '120', dokPdf('t.pdf'), '5', dokPdf('g.pdf')))->toThrow(ValidationException::class)
        ->and(fn () => $svc->submit(dokActor($this, $this->mhs1), $sub->id, '10', null, '5', dokPdf('g.pdf')))->toThrow(ValidationException::class);

    $c = $svc->submit(dokActor($this, $this->mhs1), $sub->id, '24,5', dokPdf('t.pdf'), '6', dokPdf('g.pdf'));
    expect((float) $c->turnitin_percent)->toBe(24.5)->and($c->status)->toBe('pending')
        ->and(fn () => $svc->submit(dokActor($this, $this->mhs2), $sub->id, '10', dokPdf('t2.pdf'), '5', dokPdf('g2.pdf')))->toThrow(RuleViolationException::class)
        ->and(fn () => $svc->validate(dokActor($this, $this->p1), $c, 'pass', ''))->toThrow(RuleViolationException::class)
        ->and(fn () => $svc->validate(dokActor($this, $this->koor), $c, 'fail', ''))->toThrow(ValidationException::class);

    $svc->validate(dokActor($this, $this->koor), $c, 'fail', 'Turnitin melebihi batas');
    expect($c->fresh()->status)->toBe('failed')->and($c->fresh()->turnitin_passed)->toBeFalse();

    $c2 = $svc->submit(dokActor($this, $this->mhs2), $sub->id, '15', dokPdf('t3.pdf'), '6', dokPdf('g3.pdf'));
    expect($c2->id)->toBe($c->id)->and($c2->status)->toBe('pending')->and($c2->validation_history)->toHaveCount(3);

    $svc->validate(dokActor($this, $this->koor), $c2->fresh(), 'pass', '');
    expect($c2->fresh()->status)->toBe('passed')->and($c2->fresh()->turnitin_passed)->toBeTrue()
        ->and(DB::table('similarity_checks')->where('id', $c->id)->value('validator_account_type'))->toBe('coordinator');

    $sim = collect(app(DocumentReader::class)->forStage($this->group, $this->stage))->firstWhere('requiredDocumentId', $this->proposal)->similarity;
    expect($sim->validation)->toBe('pass')->and($sim->exceedsLimit)->toBeFalse();
});

it('dokumen tanpa batas tidak menerima Turnitin & GenAI', function () {
    $sub = app(DocumentService::class)->upload(dokActor($this, $this->mhs1), $this->stage, $this->lembar, dokPdf('L.pdf'));

    expect(fn () => app(SimilarityService::class)->submit(dokActor($this, $this->mhs1), $sub->id, '1', dokPdf('t.pdf'), '1', dokPdf('g.pdf')))
        ->toThrow(ValidationException::class);
});

it('halaman Dokumen: anggota, pembimbing, Koordinator, penguji (lihat) 200; mahasiswa lain 403; Kesiapan untuk penguji 403', function () {
    foreach ([$this->mhs1, $this->p1, $this->koor, $this->penguji] as $u) {
        $this->actingAs($u)->get("/kelompok/{$this->group}/dokumen")->assertOk()->assertSee('Dokumen per kegiatan asesmen');
    }
    $this->actingAs($this->penguji)->get("/kelompok/{$this->group}/dokumen")->assertDontSee('Unggah bukti Turnitin')->assertDontSee('Formulir bimbingan TA-I');
    $this->actingAs($this->mhsLain)->get("/kelompok/{$this->group}/dokumen")->assertForbidden();

    $this->actingAs($this->mhs1)->get("/kelompok/{$this->group}/kesiapan")->assertOk()->assertSee('Seminar Proposal')->assertSee('Belum siap');
    $this->actingAs($this->penguji)->get("/kelompok/{$this->group}/kesiapan")->assertForbidden();
});

it('Livewire: anggota mengunggah Proposal, Pembimbing 1 menyetujui', function () {
    $this->actingAs($this->mhs1);
    Livewire::test(DocumentRoom::class, ['groupId' => $this->group])
        ->call('bukaUnggah', $this->stage, $this->proposal)->set('berkas', dokPdf())
        ->call('unggah')->assertHasNoErrors()->assertSee('Menunggu Review');

    $sub = DocumentSubmission::query()->where('ta_group_id', $this->group)->firstOrFail();
    $this->actingAs($this->p1);
    Livewire::test(DocumentRoom::class, ['groupId' => $this->group])
        ->call('bukaReview', $sub->id, 'approved')->call('review')->assertHasNoErrors()->assertSee('Keputusan review tercatat.');
    expect($sub->fresh()->status)->toBe('approved');
});

it('file dokumen: penguji boleh melihat dokumen kerja tetapi tidak bukti Turnitin', function () {
    $sub = app(DocumentService::class)->upload(dokActor($this, $this->mhs1), $this->stage, $this->proposal, dokPdf());
    $c = app(SimilarityService::class)->submit(dokActor($this, $this->mhs1), $sub->id, '10', dokPdf('t.pdf'), '5', dokPdf('g.pdf'));
    $access = app(DocumentFileAccess::class);
    $view = FileAction::View;

    expect($access->resolve($sub->fresh()->file_id, $this->penguji->id, $view))->toBeTrue()
        ->and($access->resolve($c->turnitin_proof_file_id, $this->penguji->id, $view))->toBeFalse()
        ->and($access->resolve($c->turnitin_proof_file_id, $this->p2->id, $view))->toBeTrue()
        ->and($access->resolve($sub->fresh()->file_id, $this->mhsLain->id, $view))->toBeFalse();
});
