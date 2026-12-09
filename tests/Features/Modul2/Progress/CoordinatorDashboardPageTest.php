<?php

declare(strict_types=1);

use App\Contracts\Modul1\Notifications\NotificationData;
use App\Contracts\Modul1\Notifications\NotificationService;
use App\Contracts\Modul1\Progress\GroupProgress;
use App\Contracts\Modul1\Progress\GuidanceProgress;
use App\Contracts\Modul1\Progress\ProgressReader;
use App\Models\AccountType;
use App\Modules\Modul2\Features\Progress\Livewire\CoordinatorDashboardPage;
use App\Modules\Modul2\Features\Progress\Services\CoordinatorDashboardService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Features\Modul1\Support\Seed;
use Tests\Features\Modul2\Support\RevisiKelompok;
use Tests\TestCase;

// Dashboard Koordinator TA (F12.3) + peringatan dini (F12.5) pada PostgreSQL asli; setiap tes di-rollback.
uses(TestCase::class, DatabaseTransactions::class);

/** ProgressReader palsu: bimbingan valid per kelompok, atau melempar galat bila $gagal. */
function progresKoordinator(array $bimbingan, bool $gagal = false): void
{
    app()->instance(ProgressReader::class, new class($bimbingan, $gagal) implements ProgressReader
    {
        public function __construct(private array $bimbingan, private bool $gagal) {}

        public function forStudent(int $userId): ?GroupProgress
        {
            return null;
        }

        public function forLecturer(int $userId): array
        {
            return [];
        }

        public function forCoordinator(int $studyProgramId, ?int $periodId = null, ?int $stageId = null): array
        {
            if ($this->gagal) {
                throw new RuntimeException('API Modul 1 tidak merespons');
            }

            return array_map(fn (int $id, int $valid) => new GroupProgress($id, "TAIF-{$id}", "TAIF-{$id}", null, 'c', true,
                new GuidanceProgress($valid, 8), null, null, 0, false), array_keys($this->bimbingan), $this->bimbingan);
        }

        public function calendarFor(int $userId, DateTimeImmutable $from, DateTimeImmutable $to): array
        {
            return [];
        }
    });
}

/** Prodi dengan Koordinator, dosen, dan tahap Seminar Proposal. */
function prodiKoordinator(): array
{
    $programId = Seed::program('D'.random_int(10000, 99999));
    $periodId = Seed::period($programId);

    return [
        'programId' => $programId,
        'periodId' => $periodId,
        'koordinator' => Seed::user(AccountType::Coordinator, $programId),
        'dosen' => Seed::user(AccountType::Lecturer, $programId),
        'stageId' => Seed::stage($programId, $periodId, 'Seminar Proposal'),
    ];
}

function kelompokKoordinator(array $p, string $code, ?int $pembimbing = null, string $judul = 'Judul Contoh'): int
{
    $groupId = Seed::group($p['programId'], $p['periodId'], $p['koordinator']->id, ['version' => 1], $code);
    DB::table('ta_groups')->where('id', $groupId)->update(['current_title' => $judul, 'is_published' => true, 'published_at' => now()]);

    $student = Seed::user(AccountType::Student, $p['programId']);
    DB::table('group_members')->insert([
        'ta_group_id' => $groupId, 'student_id' => $student->id,
        'ta_registration_id' => Seed::registration($student->id, $p['periodId'], [], 'eligible'),
        'is_active' => true, 'joined_at' => now(),
    ]);

    if ($pembimbing !== null) {
        DB::table('group_lecturers')->insert([
            'ta_group_id' => $groupId, 'lecturer_id' => $pembimbing, 'role' => 'supervisor_1',
            'assigned_by' => $p['koordinator']->id, 'assigned_at' => now(), 'is_active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    return $groupId;
}

function pengajuanKoordinator(array $p, int $groupId, string $status): void
{
    DB::table('assessment_submissions')->insert([
        'ta_group_id' => $groupId, 'stage_id' => $p['stageId'], 'attempt_no' => 1, 'cycle' => 1,
        'status' => $status, 'submitted_by' => $p['koordinator']->id, 'submitted_at' => now()->subDays(3),
        'completed_at' => $status === 'completed' ? now()->subDays(2) : null,
    ]);
}

beforeEach(function (): void {
    $this->withoutVite();
    Cache::flush();
});

it('menampilkan progres per kelompok, KPI, dan penanda peringatan dini (AC-F12.3-01, AC-F12.5-01)', function () {
    $p = prodiKoordinator();
    $siap = kelompokKoordinator($p, 'TAIF-1', $p['dosen']->id, 'Sistem Rekomendasi Topik');
    $tanpaPembimbing = kelompokKoordinator($p, 'TAIF-2');
    $menunggu = kelompokKoordinator($p, 'TAIF-3', $p['dosen']->id);
    $kurang = kelompokKoordinator($p, 'TAIF-4', $p['dosen']->id);
    pengajuanKoordinator($p, $menunggu, 'supervisor_approved');
    progresKoordinator([$siap => 9, $tanpaPembimbing => 0, $menunggu => 8, $kurang => 5]);

    $this->actingAs($p['koordinator'])->get(route('m2.overview'))->assertOk()
        ->assertSee('Dashboard Koordinator TA')
        ->assertSee('Sistem Rekomendasi Topik')
        ->assertSee('Siap diajukan')
        ->assertSee('Menunggu Approval Koordinator')
        ->assertSee('Belum memiliki pembimbing · bimbingan 0/8')
        ->assertSee('Kurang bimbingan · 5/8')
        ->assertDontSee('Halaman ini prototipe');

    $data = app(CoordinatorDashboardService::class)->forProgram($p['programId']);
    expect($data['kpis'])->toBe(['aktif' => 4, 'menungguApproval' => 1, 'terjadwal' => 0, 'peringatan' => 2]);
});

it('menandai revisi lewat tenggat sebagai eskalasi dan dapat disaring (AC-F12.3-02)', function () {
    // Kelompok berevisi lengkap (jadwal, hasil, berita acara) dari helper M09, tenggatnya lewat 2 hari.
    $k = RevisiKelompok::buat();
    $telat = $k['groupId'];
    $k['revision']->forceFill(['due_date' => now('Asia/Jakarta')->subDays(2)->toDateString(), 'status' => 'in_progress', 'completed_at' => null])->save();
    DB::table('ta_groups')->where('id', $telat)->update(['current_title' => 'Kelompok Telat']);

    $group = DB::table('ta_groups')->where('id', $telat)->first(['study_program_id', 'academic_period_id', 'created_by']);
    $p = ['programId' => (int) $group->study_program_id, 'periodId' => (int) $group->academic_period_id,
        'koordinator' => Seed::user(AccountType::Coordinator, (int) $group->study_program_id)];
    $aman = kelompokKoordinator($p, 'TAIF-990', $k['lecturers']['supervisor_1'], 'Kelompok Aman');
    progresKoordinator([$aman => 9, $telat => 11]);

    Livewire::actingAs($p['koordinator'])->test(CoordinatorDashboardPage::class)
        ->assertSee('Revisi lewat tenggat 2 hari · eskalasi ke Koordinator')
        ->assertSee('Kelompok Aman')
        ->set('saring', 'perhatian')
        ->assertSee('Kelompok Telat')
        ->assertDontSee('Kelompok Aman');
});

it('menampilkan data terakhir yang tersimpan beserta waktunya saat API Modul 1 gagal (AC-F12.3-03)', function () {
    $p = prodiKoordinator();
    $groupId = kelompokKoordinator($p, 'TAIF-1', $p['dosen']->id, 'Judul Tersimpan');
    progresKoordinator([$groupId => 9]);
    Livewire::actingAs($p['koordinator'])->test(CoordinatorDashboardPage::class)->assertSee('Judul Tersimpan');

    progresKoordinator([], gagal: true);
    Livewire::actingAs($p['koordinator'])->test(CoordinatorDashboardPage::class)
        ->assertSee('Menampilkan data terakhir yang tersimpan')
        ->assertSee('Judul Tersimpan');
});

it('mengirim pengingat ke anggota dan Pembimbing 1 kelompok yang diperingatkan (F12.5)', function () {
    $p = prodiKoordinator();
    $groupId = kelompokKoordinator($p, 'TAIF-2');
    progresKoordinator([$groupId => 0]);
    $terkirim = [];
    app()->instance(NotificationService::class, new class($terkirim) implements NotificationService
    {
        public function __construct(public array &$terkirim) {}

        public function notify(int $userId, NotificationData $data): void {}

        public function notifyMany(array $userIds, NotificationData $data): void {}

        public function notifyGroup(int $groupId, array $roles, NotificationData $data): void
        {
            $this->terkirim[] = [$groupId, $data->body];
        }
    });

    Livewire::actingAs($p['koordinator'])->test(CoordinatorDashboardPage::class)
        ->call('kirimPengingat', $groupId)
        ->assertSee('Pengingat terkirim');

    expect($terkirim)->toBe([[$groupId, 'Belum memiliki pembimbing · bimbingan 0/8']]);
});

it('menolak pengingat untuk kelompok prodi lain dan halaman untuk non-Koordinator', function () {
    $p = prodiKoordinator();
    $lain = prodiKoordinator();
    $groupLain = kelompokKoordinator($lain, 'TAIF-9');
    progresKoordinator([]);

    Livewire::actingAs($p['koordinator'])->test(CoordinatorDashboardPage::class)
        ->call('kirimPengingat', $groupLain)
        ->assertSee('Pengingat tidak dapat dikirim');

    Livewire::actingAs($p['dosen'])->test(CoordinatorDashboardPage::class)->assertForbidden();
});
