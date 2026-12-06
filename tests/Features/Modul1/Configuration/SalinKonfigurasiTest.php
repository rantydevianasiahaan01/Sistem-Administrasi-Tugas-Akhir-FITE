<?php

declare(strict_types=1);

// Salin konfigurasi dari periode lain (FR-M01-08).

use App\Contracts\Modul1\Common\RuleViolationException;
use App\Models\AccountType;
use App\Modules\Modul1\Features\Configuration\Livewire\Settings;
use App\Modules\Modul1\Features\Configuration\Services\ConfigurationCopier;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use Tests\Features\Modul1\Support\Seed;
use Tests\TestCase;

uses(TestCase::class, DatabaseTransactions::class);

beforeEach(function () {
    Seed::bindRealReaders();
    $this->if = Seed::program('IF');
    $this->te = Seed::program('TE');
    $this->lama = Seed::period($this->if, 'inactive', '2026-02-02');
    DB::table('academic_periods')->where('id', $this->lama)->update(['name' => '2025/2026', 'semester' => 'even']);
    $this->baru = Seed::period($this->if, 'active', '2026-08-17');
    $this->koor = Seed::user(AccountType::Coordinator, $this->if);

    Seed::profile($this->if, $this->lama, 4);
    $this->stage = Seed::stage($this->if, $this->lama, 'Seminar Proposal');
    DB::table('stage_approval_steps')->insert(['stage_id' => $this->stage, 'step_order' => 1, 'approver_role' => 'supervisor', 'created_at' => now(), 'updated_at' => now()]);
    DB::table('required_documents')->insert(['stage_id' => $this->stage, 'name' => 'Proposal', 'allowed_formats' => json_encode(['pdf']), 'max_size_mb' => 10,
        'scope' => 'per_group', 'is_required' => true, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
    Seed::requirement($this->if, $this->lama, 'IPK', 'number', '2.00');
    $root = DB::table('assessment_components')->insertGetId(['study_program_id' => $this->if, 'academic_period_id' => $this->lama, 'phase' => 'ta_1',
        'name' => 'Seminar', 'weight' => 100, 'responsible_role' => 'supervisor', 'created_at' => now(), 'updated_at' => now()]);
    DB::table('assessment_components')->insert(['study_program_id' => $this->if, 'academic_period_id' => $this->lama, 'phase' => 'ta_1', 'parent_id' => $root,
        'name' => 'Presentasi', 'weight' => 100, 'responsible_role' => 'supervisor', 'created_at' => now(), 'updated_at' => now()]);
    DB::table('component_assessor_shares')->insert(['assessment_component_id' => $root, 'assessor_role' => 'supervisor', 'share' => 100]);
    DB::table('timeline_activities')->insert(['academic_period_id' => $this->lama, 'stage_id' => $this->stage, 'activity_type' => 'ta_activity', 'name' => 'Sempro',
        'week_number' => 8, 'normal_open_at' => '2026-03-23 00:00:00+07', 'normal_close_at' => '2026-03-29 23:59:59+07', 'created_at' => now(), 'updated_at' => now()]);
});

it('menyalin semua bagian ke periode kosong; id tahap & induk komponen dipetakan; tanggal timeline digeser', function () {
    $n = app(ConfigurationCopier::class)->copy($this->if, $this->lama, $this->baru);
    expect($n)->toMatchArray(['stages' => 1, 'eligibility_requirements' => 1, 'assessment_components' => 2, 'timeline_activities' => 1]);

    $stage = DB::table('stages')->where('academic_period_id', $this->baru)->sole();
    expect(DB::table('program_configurations')->where('academic_period_id', $this->baru)->value('version'))->toBe(1)
        ->and(DB::table('stage_approval_steps')->where('stage_id', $stage->id)->count())->toBe(1)
        ->and(DB::table('required_documents')->where('stage_id', $stage->id)->value('name'))->toBe('Proposal');
    $child = DB::table('assessment_components')->where('academic_period_id', $this->baru)->whereNotNull('parent_id')->sole();
    expect(DB::table('assessment_components')->where('id', $child->parent_id)->value('academic_period_id'))->toBe($this->baru)
        ->and(DB::table('component_assessor_shares')->whereIn('assessment_component_id', [$child->parent_id])->count())->toBe(1);
    $a = DB::table('timeline_activities')->where('academic_period_id', $this->baru)->sole();
    // Selisih mulai periode 2 Feb → 17 Agt = 196 hari (28 minggu): 23 Mar → 5 Okt.
    expect($a->stage_id)->toBe($stage->id)->and(CarbonImmutable::parse($a->normal_open_at)->setTimezone('Asia/Jakarta')->format('Y-m-d'))->toBe('2026-10-05');
});

it('tujuan berisi → ditolak kecuali timpa; prodi lain / sumber kosong ditolak', function () {
    $copier = app(ConfigurationCopier::class);
    Seed::profile($this->if, $this->baru);
    expect(fn () => $copier->copy($this->if, $this->lama, $this->baru))->toThrow(RuleViolationException::class);
    $copier->copy($this->if, $this->lama, $this->baru, true);
    expect(DB::table('program_configurations')->where('academic_period_id', $this->baru)->count())->toBe(1);

    $te = Seed::period($this->te);
    expect(fn () => $copier->copy($this->if, $this->lama, $te))->toThrow(RuleViolationException::class);
    expect(fn () => $copier->copy($this->if, $this->baru, $this->lama, true))->not->toThrow(RuleViolationException::class);
});

it('Koordinator menyalin lewat halaman Konfigurasi Prodi', function () {
    $this->actingAs($this->koor);
    Livewire::test(Settings::class)->assertSee('Salin dari periode lain')
        ->set('copySource', (string) $this->lama)->call('copyConfig')->assertSee('Konfigurasi disalin');
    expect(DB::table('stages')->where('academic_period_id', $this->baru)->count())->toBe(1);
});

it('API POST copy-config: 409 bila tujuan berisi, 200 dengan overwrite; mahasiswa 403', function () {
    Seed::profile($this->if, $this->baru);
    $url = "/api/v1/config/study-programs/{$this->if}/periods/{$this->baru}/copy-config";
    Sanctum::actingAs($this->koor, ['modul1:*']);
    $this->postJson($url, ['source_period_id' => $this->lama])->assertStatus(409);
    $this->postJson($url, ['source_period_id' => $this->lama, 'overwrite' => true])->assertOk()->assertJsonPath('data.copied.stages', 1);
    Sanctum::actingAs(Seed::user(AccountType::Student, $this->if), ['modul1:*']);
    $this->postJson($url, ['source_period_id' => $this->lama])->assertForbidden();
});
