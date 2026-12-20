<?php

declare(strict_types=1);

// Usulan judul dengan proposal wajib dan visibilitas per topik (masukan 7 Des 2026):
// - Usulan judul sendiri / mengambil topik dosen wajib melampirkan proposal PDF; dosen dapat mempratinjaunya.
// - Dosen hanya melihat kode kelompok (tanpa identitas pengusul).
// - Judul sendiri tampil ke semua dosen prodi; usulan yang mengambil topik hanya tampil ke dosen pemilik topik.

use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Models\AccountType;
use App\Modules\Modul1\Contracts\Titles\TitleProposalReader;
use App\Modules\Modul1\Features\Titles\Livewire\GroupTitle;
use App\Modules\Modul1\Features\Titles\Livewire\LecturerProposals;
use App\Modules\Modul1\Features\Titles\Models\Topic;
use App\Modules\Modul1\Features\Titles\Services\TopicService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use Tests\Features\Modul1\Support\Seed;

beforeEach(function () {
    Seed::bindRealReaders();
    $this->if = Seed::program('IF');
    $this->period = Seed::period($this->if);
    Seed::profile($this->if, $this->period);

    $this->koor = Seed::user(AccountType::Coordinator, $this->if);
    $this->d1 = Seed::user(AccountType::Lecturer, $this->if);
    $this->d2 = Seed::user(AccountType::Lecturer, $this->if);
    $this->mhs = collect(range(1, 3))->map(function () {
        $s = Seed::user(AccountType::Student, $this->if);
        Seed::registration($s->id, $this->period, [], 'eligible');

        return $s;
    })->all();

    Sanctum::actingAs($this->koor, ['modul1:*']);
    $this->group = (int) $this->postJson('/api/v1/groups', ['name' => 'TAIF-1', 'member_ids' => [$this->mhs[0]->id, $this->mhs[1]->id]])
        ->assertCreated()->json('data.id');
    $this->group2 = (int) $this->postJson('/api/v1/groups', ['name' => 'TAIF-2', 'member_ids' => [$this->mhs[2]->id]])
        ->assertCreated()->json('data.id');
    $this->postJson("/api/v1/groups/{$this->group}/publish")->assertOk();
    $this->postJson("/api/v1/groups/{$this->group2}/publish")->assertOk();

    $this->code = app(GroupAccessGate::class)->summary($this->group)->officialCode;

    $svc = app(TopicService::class);
    $this->topic = $svc->save($this->d1, ['title' => 'Chatbot Layanan Akademik', 'field' => 'NLP', 'description' => 'Asisten tanya-jawab akademik berbasis RAG.']);
    $svc->verify($this->koor, $this->topic);
});

function usulanBody(array $override = []): array
{
    return array_merge([
        'title' => 'Chatbot Layanan Akademik Kampus',
        'description' => 'Asisten tanya-jawab akademik berbasis RAG untuk mahasiswa FITE.',
        'field' => 'NLP',
        'proposal' => proposalPdf(),
    ], $override);
}

it('proposal PDF wajib: tanpa berkas atau bukan PDF ditolak 422', function () {
    Sanctum::actingAs($this->mhs[0], ['modul1:*']);
    $body = usulanBody();
    unset($body['proposal']);
    $this->postJson("/api/v1/groups/{$this->group}/title-proposals", $body)->assertUnprocessable()->assertJsonValidationErrors('proposal');
    $this->postJson("/api/v1/groups/{$this->group}/title-proposals", usulanBody(['proposal' => UploadedFile::fake()->create('p.docx', 10)]))
        ->assertUnprocessable()->assertJsonValidationErrors('proposal');

    $id = $this->postJson("/api/v1/groups/{$this->group}/title-proposals", usulanBody())->assertCreated()->json('data.id');
    expect(DB::table('title_proposals')->where('id', $id)->value('short_proposal_file_id'))->not->toBeNull();
});

it('judul sendiri: semua dosen prodi melihatnya dengan kode kelompok saja dan dapat mempratinjau proposal', function () {
    Sanctum::actingAs($this->mhs[0], ['modul1:*']);
    $id = $this->postJson("/api/v1/groups/{$this->group}/title-proposals", usulanBody())->assertCreated()->json('data.id');
    $fileId = (int) DB::table('title_proposals')->where('id', $id)->value('short_proposal_file_id');

    foreach ([$this->d1, $this->d2] as $d) {
        Sanctum::actingAs($d, ['modul1:*']);
        $row = $this->getJson('/api/v1/title-proposals')->assertOk()->assertJsonCount(1, 'data')->json('data.0');
        expect($row['group_code'])->toBe($this->code)
            ->and($row['proposal_file_id'])->toBe($fileId)
            ->and($row)->not->toHaveKey('submitted_by')
            ->and($row)->not->toHaveKey('group_id');
        $this->postJson("/api/v1/files/{$fileId}/preview-url")->assertOk();
    }
});

it('mengambil topik dosen: hanya dosen pemilik topik yang melihat, mempratinjau, dan memutuskan', function () {
    Sanctum::actingAs($this->mhs[0], ['modul1:*']);
    $id = $this->postJson("/api/v1/groups/{$this->group}/title-proposals", usulanBody(['topic_id' => $this->topic->id]))
        ->assertCreated()->assertJsonPath('data.topic.id', $this->topic->id)->json('data.id');
    $fileId = (int) DB::table('title_proposals')->where('id', $id)->value('short_proposal_file_id');
    expect(DB::table('notifications')->where('notifiable_id', $this->d1->id)->where('data', 'like', '%topic_proposal_submitted%')->exists())->toBeTrue();

    $reader = app(TitleProposalReader::class);
    $ids = [$this->group, $this->group2];
    expect($reader->countPendingForLecturer($ids, $this->d1->id))->toBe(1)
        ->and($reader->countPendingForLecturer($ids, $this->d2->id))->toBe(0);

    Sanctum::actingAs($this->d2, ['modul1:*']);
    $this->getJson('/api/v1/title-proposals')->assertOk()->assertJsonCount(0, 'data');
    $this->getJson("/api/v1/title-proposals/{$id}")->assertForbidden();
    $this->postJson("/api/v1/files/{$fileId}/preview-url")->assertForbidden();
    $this->postJson("/api/v1/title-proposals/{$id}/claim")->assertForbidden() // DEF-M03-008
        ->assertJsonPath('message', 'Hanya dosen pemilik topik yang dapat mengambil atau menolak usulan ini.');

    Sanctum::actingAs($this->d1, ['modul1:*']);
    $this->getJson('/api/v1/title-proposals')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.group_code', $this->code);
    $this->postJson("/api/v1/files/{$fileId}/preview-url")->assertOk();
    $this->postJson("/api/v1/title-proposals/{$id}/claim")->assertOk()->assertJsonPath('data.status', 'selected');
});

it('satu topik untuk satu kelompok; topik ditutup setelah Koordinator menyetujui', function () {
    Sanctum::actingAs($this->mhs[0], ['modul1:*']);
    $id = $this->postJson("/api/v1/groups/{$this->group}/title-proposals", usulanBody(['topic_id' => $this->topic->id]))->assertCreated()->json('data.id');

    expect(app(TopicService::class)->available($this->if, $this->group2)->pluck('id')->all())->not->toContain($this->topic->id);
    Sanctum::actingAs($this->mhs[2], ['modul1:*']);
    $this->postJson("/api/v1/groups/{$this->group2}/title-proposals", usulanBody(['topic_id' => $this->topic->id]))->assertStatus(409);

    Sanctum::actingAs($this->d1, ['modul1:*']);
    $this->postJson("/api/v1/title-proposals/{$id}/claim")->assertOk();
    Sanctum::actingAs($this->koor, ['modul1:*']);
    $this->postJson("/api/v1/title-proposals/{$id}/approve-supervisor", ['secondary_supervisor_id' => $this->d2->id])->assertOk();
    expect(Topic::query()->find($this->topic->id)->status)->toBe('closed');
});

it('lewat UI: mahasiswa mengambil topik + unggah proposal; dosen lain tidak melihatnya', function () {
    $this->actingAs($this->mhs[0]);
    Livewire::test(GroupTitle::class, ['groupId' => $this->group])
        ->assertSee('Chatbot Layanan Akademik')
        ->call('useTopic', $this->topic->id)
        ->assertSet('topicId', $this->topic->id)->assertSet('title', 'Chatbot Layanan Akademik')
        ->assertSee('Topik yang dipilih')->assertDontSee($this->d1->name)
        ->call('submit')->assertHasErrors(['proposal'])
        ->set('proposal', proposalPdf())
        ->call('submit')->assertHasNoErrors()
        ->assertSet('notice', 'Usulan terkirim ke dosen pemilik topik. Proposal dapat dipratinjau dosen tersebut.');

    $this->actingAs($this->d2);
    Livewire::test(LecturerProposals::class)->assertDontSee('Chatbot Layanan Akademik')->assertSee('Tidak ada usulan yang menunggu');

    $this->actingAs($this->d1);
    Livewire::test(LecturerProposals::class)->assertSee('Chatbot Layanan Akademik')->assertSee($this->code)
        ->assertSee('Mengambil topik Anda')->assertDontSee($this->mhs[0]->name);
});

it('nama dosen pemilik topik disembunyikan dari mahasiswa sebelum diambil; dosen pengambil tampil setelahnya (revisi 12 Des 2026)', function () {
    $this->actingAs($this->mhs[0])->get("/kelompok/{$this->group}/judul")->assertOk()->assertSee($this->topic->title)->assertDontSee($this->d1->name);
    Sanctum::actingAs($this->mhs[0], ['modul1:*']);
    $id = $this->postJson("/api/v1/groups/{$this->group}/title-proposals", usulanBody(['topic_id' => $this->topic->id]))->assertCreated()->json('data.id');

    $this->actingAs($this->mhs[0])->get("/kelompok/{$this->group}/judul")->assertOk()
        ->assertDontSee($this->d1->name)->assertSee('Dari topik dosen')->assertSee('Menunggu tanggapan dosen');

    Sanctum::actingAs($this->d1, ['modul1:*']);
    $this->postJson("/api/v1/title-proposals/{$id}/claim")->assertOk();
    $this->actingAs($this->mhs[0])->get("/kelompok/{$this->group}/judul")->assertOk()
        ->assertSee($this->d1->name)->assertSee('Calon pembimbing');
});
