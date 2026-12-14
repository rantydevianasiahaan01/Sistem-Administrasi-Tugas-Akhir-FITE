<?php

declare(strict_types=1);

// T4-34 — Profil konfigurasi prodi, template tahapan, rantai approval, versi, ConfigurationReader
// (FR-M01-01 AC1, AC4, AC5; FR-M01-02 AC1–AC4; BR-36).

use App\Contracts\Modul1\Configuration\ConfigurationReader;
use App\Models\AccountType;
use App\Modules\Modul1\Contracts\Configuration\ConfigurationSnapshotBuilder;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\Features\Modul1\Support\Seed;

beforeEach(function () {
    Seed::bindRealReaders();
    $this->if = Seed::program('IF');
    $this->te = Seed::program('TE');
    $this->periodIf = Seed::period($this->if);
    $this->periodTe = Seed::period($this->te);
    $this->koorIf = Seed::user(AccountType::Coordinator, $this->if);
    $this->koorTe = Seed::user(AccountType::Coordinator, $this->te);
});

function version(int $program, int $period): int
{
    return (int) DB::table('program_configurations')->where('study_program_id', $program)->where('academic_period_id', $period)->value('version');
}

it('Koordinator S1TE menyimpan profil; berlaku untuk S1TE saja (AC1)', function () {
    Sanctum::actingAs($this->koorTe, ['modul1:*']);
    $params = Seed::parametersIF();
    $params['min_guidance'] = ['count' => 10, 'per' => 'phase'];
    $params['timeline_weeks'] = ['first' => 0, 'last' => 22];

    $this->putJson("/api/v1/config/study-programs/{$this->te}/profile", ['parameters' => $params])
        ->assertOk()->assertJsonPath('data.version', 1)->assertJsonPath('data.parameters.min_guidance.count', 10);

    expect(DB::table('program_configurations')->where('study_program_id', $this->if)->exists())->toBeFalse();
});

it('Koordinator S1IF mengubah profil S1TE → 403 (AC4)', function () {
    Sanctum::actingAs($this->koorIf, ['modul1:*']);
    $this->putJson("/api/v1/config/study-programs/{$this->te}/profile", ['parameters' => Seed::parametersIF()])->assertForbidden();
    $this->postJson("/api/v1/config/study-programs/{$this->te}/periods/{$this->periodTe}/stages", ['name' => 'X', 'phase' => 'ta_1', 'mode' => 'timeline_only'])
        ->assertForbidden();
});

it('kunci parameter divalidasi; format kode kelompok wajib memuat {seq}', function () {
    Sanctum::actingAs($this->koorIf, ['modul1:*']);
    $params = Seed::parametersIF();
    $params['group_code_format'] = 'TAIF';
    unset($params['min_guidance']);

    $this->putJson("/api/v1/config/study-programs/{$this->if}/profile", ['parameters' => $params])
        ->assertUnprocessable()->assertJsonValidationErrors(['parameters.group_code_format', 'parameters.min_guidance']);
});

it('menyusun tahap, mode, dan rantai approval; setiap perubahan menaikkan version (AC1, AC2)', function () {
    Seed::profile($this->if, $this->periodIf);
    Sanctum::actingAs($this->koorIf, ['modul1:*']);
    $base = "/api/v1/config/study-programs/{$this->if}/periods/{$this->periodIf}/stages";

    $sempro = $this->postJson($base, ['name' => 'Seminar Proposal', 'phase' => 'ta_1', 'mode' => 'approval_chain'])
        ->assertCreated()->assertJsonPath('data.order', 1)
        ->assertJsonPath('data.approval_steps.0.approver_role', 'supervisor')->json('data.id');
    $this->postJson($base, ['name' => 'Seminar TA-I', 'phase' => 'ta_1', 'mode' => 'timeline_only'])
        ->assertCreated()->assertJsonPath('data.order', 2)->assertJsonPath('data.approval_steps', []);
    expect(version($this->if, $this->periodIf))->toBe(3);

    $this->putJson("$base/$sempro/approval-steps", ['steps' => ['supervisor', 'coordinator']])
        ->assertOk()->assertJsonPath('data.approval_steps.1.approver_role', 'coordinator');
    expect(version($this->if, $this->periodIf))->toBe(4);
});

it('nama tahap ganda atau kosong ditolak (AC3); langkah Kaprodi tidak dikenal', function () {
    Seed::profile($this->if, $this->periodIf);
    Sanctum::actingAs($this->koorIf, ['modul1:*']);
    $base = "/api/v1/config/study-programs/{$this->if}/periods/{$this->periodIf}/stages";

    $this->postJson($base, ['name' => 'Seminar Proposal', 'phase' => 'ta_1', 'mode' => 'timeline_only'])->assertCreated();
    $this->postJson($base, ['name' => 'seminar proposal', 'phase' => 'ta_1', 'mode' => 'timeline_only'])
        ->assertUnprocessable()->assertJsonValidationErrors('name');
    $this->postJson($base, ['name' => '', 'phase' => 'ta_1', 'mode' => 'timeline_only'])
        ->assertUnprocessable()->assertJsonValidationErrors('name');
    $this->postJson($base, ['name' => 'Sidang', 'phase' => 'ta_2', 'mode' => 'approval_chain', 'approval_steps' => ['kaprodi']])
        ->assertUnprocessable();
});

it('mengurutkan ulang tahap memakai constraint urutan yang ditunda', function () {
    Seed::profile($this->if, $this->periodIf);
    Sanctum::actingAs($this->koorIf, ['modul1:*']);
    $base = "/api/v1/config/study-programs/{$this->if}/periods/{$this->periodIf}/stages";
    $a = $this->postJson($base, ['name' => 'A', 'phase' => 'ta_1', 'mode' => 'timeline_only'])->json('data.id');
    $b = $this->postJson($base, ['name' => 'B', 'phase' => 'ta_1', 'mode' => 'timeline_only'])->json('data.id');

    $this->putJson("$base/order", ['stage_ids' => [$b, $a]])->assertOk()
        ->assertJsonPath('data.0.id', $b)->assertJsonPath('data.1.id', $a);
});

it('tahap tidak dapat dibuat sebelum profil diisi (409)', function () {
    Sanctum::actingAs($this->koorIf, ['modul1:*']);
    $this->postJson("/api/v1/config/study-programs/{$this->if}/periods/{$this->periodIf}/stages", ['name' => 'A', 'phase' => 'ta_1', 'mode' => 'timeline_only'])
        ->assertStatus(409);
});

it('periode milik prodi lain di URL → 404', function () {
    Sanctum::actingAs($this->koorIf, ['modul1:*']);
    $this->getJson("/api/v1/config/study-programs/{$this->if}/periods/{$this->periodTe}/stages")->assertNotFound();
});

it('kelompok lama tetap memakai snapshot versi lamanya (FR-M01-01 AC5, BR-36)', function () {
    Seed::profile($this->if, $this->periodIf);
    Sanctum::actingAs($this->koorIf, ['modul1:*']);
    $base = "/api/v1/config/study-programs/{$this->if}/periods/{$this->periodIf}/stages";
    $this->postJson($base, ['name' => 'Seminar Proposal', 'phase' => 'ta_1', 'mode' => 'approval_chain'])->assertCreated();

    $payload = app(ConfigurationSnapshotBuilder::class)->current($this->if, $this->periodIf);
    $group = Seed::group($this->if, $this->periodIf, $this->koorIf->id, $payload->snapshot);

    $this->postJson($base, ['name' => 'Sidang TA-II', 'phase' => 'ta_2', 'mode' => 'timeline_only'])->assertCreated();

    $snap = app(ConfigurationReader::class)->snapshotForGroup($group);
    expect($snap->version)->toBe($payload->version)
        ->and($snap->stages)->toHaveCount(1)
        ->and($snap->stages[0]->approvalSteps[0]->approverRole)->toBe('supervisor')
        ->and(version($this->if, $this->periodIf))->toBe($payload->version + 1);
});

it('tahap yang sudah masuk snapshot kelompok tidak dapat dihapus (409), tetapi dapat dinonaktifkan', function () {
    Seed::profile($this->if, $this->periodIf);
    Sanctum::actingAs($this->koorIf, ['modul1:*']);
    $base = "/api/v1/config/study-programs/{$this->if}/periods/{$this->periodIf}/stages";
    $id = $this->postJson($base, ['name' => 'Seminar Proposal', 'phase' => 'ta_1', 'mode' => 'timeline_only'])->json('data.id');
    Seed::group($this->if, $this->periodIf, $this->koorIf->id, app(ConfigurationSnapshotBuilder::class)->current($this->if, $this->periodIf)->snapshot);

    $this->deleteJson("$base/$id")->assertStatus(409);
    $this->patchJson("$base/$id/status", ['is_active' => false])->assertOk()->assertJsonPath('data.is_active', false);
});

it('tahap yang ditambah setelah kelompok terbentuk (tidak ada di snapshot) tetap dapat dihapus (12 Des 2026)', function () {
    Seed::profile($this->if, $this->periodIf);
    Sanctum::actingAs($this->koorIf, ['modul1:*']);
    $base = "/api/v1/config/study-programs/{$this->if}/periods/{$this->periodIf}/stages";
    $this->postJson($base, ['name' => 'Seminar Proposal', 'phase' => 'ta_1', 'mode' => 'timeline_only'])->assertCreated();
    Seed::group($this->if, $this->periodIf, $this->koorIf->id, app(ConfigurationSnapshotBuilder::class)->current($this->if, $this->periodIf)->snapshot);
    $id = $this->postJson($base, ['name' => 'Tahap uji', 'phase' => 'ta_1', 'mode' => 'timeline_only'])->json('data.id');

    $this->deleteJson("$base/$id")->assertSuccessful();
    expect(DB::table('stages')->where('id', $id)->exists())->toBeFalse();
});

it('snapshot kelompok (kontrak publik) hanya memuat tahap utama; sub-tahap tidak menjadi kegiatan asesmen (13 Des 2026)', function () {
    Seed::profile($this->if, $this->periodIf);
    Sanctum::actingAs($this->koorIf, ['modul1:*']);
    $base = "/api/v1/config/study-programs/{$this->if}/periods/{$this->periodIf}/stages";
    $sempro = $this->postJson($base, ['name' => 'Seminar Proposal', 'phase' => 'ta_1', 'mode' => 'approval_chain'])->json('data.id');
    $sub = $this->postJson($base, ['name' => 'Pendaftaran peserta dan kelompok', 'phase' => 'ta_1', 'mode' => 'timeline_only'])->json('data.id');
    DB::table('stages')->where('id', $sub)->update(['parent_stage_id' => $sempro]);

    $group = Seed::group($this->if, $this->periodIf, $this->koorIf->id, app(ConfigurationSnapshotBuilder::class)->current($this->if, $this->periodIf)->snapshot);
    $snap = app(ConfigurationReader::class)->snapshotForGroup($group);
    expect(array_map(fn ($s) => $s->name, $snap->stages))->toBe(['Seminar Proposal']);
});
