<?php

declare(strict_types=1);

// T4-37 — Verifikasi kelayakan oleh Koordinator: antrean, checklist + bukti, keputusan
// Layak / Perlu perbaikan / Tidak layak beralasan; BAAF hanya melihat (FR-M02-03 AC1–AC4).

use App\Contracts\Modul1\Notifications\NotificationData;
use App\Contracts\Modul1\Notifications\NotificationService;
use App\Models\AccountType;
use App\Modules\Modul1\Contracts\Registration\EligibilityStatusReader;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\Features\Modul1\Support\Seed;

beforeEach(function () {
    Seed::bindRealReaders();
    $this->sent = new ArrayObject;
    $sent = $this->sent;
    app()->instance(NotificationService::class, new class($sent) implements NotificationService
    {
        public function __construct(private ArrayObject $sent) {}

        public function notify(int $userId, NotificationData $data): void
        {
            $this->sent[] = [$userId, $data];
        }

        public function notifyMany(array $userIds, NotificationData $data): void
        {
            foreach ($userIds as $u) {
                $this->notify($u, $data);
            }
        }

        public function notifyGroup(int $groupId, array $roles, NotificationData $data): void {}
    });

    $this->if = Seed::program('IF');
    $this->te = Seed::program('TE');
    $this->period = Seed::period($this->if);
    $this->periodTe = Seed::period($this->te);
    $this->koor = Seed::user(AccountType::Coordinator, $this->if);
    $this->koorTe = Seed::user(AccountType::Coordinator, $this->te);
    $this->baaf = Seed::user(AccountType::Baaf);
    $this->mhs = Seed::user(AccountType::Student, $this->if);

    $this->reqSks = Seed::requirement($this->if, $this->period, 'SKS lulus ≥ 110', 'number', '110');
    $this->reqToefl = Seed::requirement($this->if, $this->period, 'Sertifikat bahasa Inggris', 'number', '450');
    $this->reg = Seed::registration($this->mhs->id, $this->period, [$this->reqSks => '118', $this->reqToefl => '430']);
});

function items(array $map): array
{
    return collect($map)->map(fn ($v, $id) => ['eligibility_requirement_id' => $id, 'check_result' => $v[0], 'needs_fix' => $v[1] ?? false])->values()->all();
}

it('antrean Koordinator hanya berisi pendaftaran pending prodinya (AC1)', function () {
    $mhsTe = Seed::user(AccountType::Student, $this->te);
    Seed::registration($mhsTe->id, $this->periodTe, []);

    Sanctum::actingAs($this->koor, ['modul1:*']);
    $this->getJson('/api/v1/registrations')->assertOk()
        ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $this->reg)->assertJsonPath('data.0.items_count', 2);

    Sanctum::actingAs($this->baaf, ['modul1:*']);
    $this->getJson('/api/v1/registrations')->assertOk()->assertJsonCount(2, 'data');
});

it('detail menampilkan isian, nilai minimum, dan bukti (AC1)', function () {
    Sanctum::actingAs($this->koor, ['modul1:*']);
    $this->getJson("/api/v1/registrations/{$this->reg}")->assertOk()
        ->assertJsonPath('data.items.0.name', 'SKS lulus ≥ 110')
        ->assertJsonPath('data.items.0.min_value', '110')
        ->assertJsonPath('data.items.1.value', '430')
        ->assertJsonPath('data.can_verify', true);
});

it('Layak bila semua syarat terpenuhi; mahasiswa diberi notifikasi; masuk EligibilityStatusReader (AC2)', function () {
    Sanctum::actingAs($this->koor, ['modul1:*']);
    $this->postJson("/api/v1/registrations/{$this->reg}/verify", [
        'decision' => 'eligible', 'items' => items([$this->reqSks => ['met'], $this->reqToefl => ['met']]),
    ])->assertOk()->assertJsonPath('data.status', 'eligible')->assertJsonPath('data.history.0.decision', 'eligible');

    expect($this->sent)->toHaveCount(1)
        ->and($this->sent[0][0])->toBe($this->mhs->id)
        ->and(app(EligibilityStatusReader::class)->eligibleRegistration($this->mhs->id, $this->period)?->registrationId)->toBe($this->reg);
});

it('Perlu perbaikan wajib alasan dan item bertanda; tersimpan di riwayat (AC3)', function () {
    Sanctum::actingAs($this->koor, ['modul1:*']);
    $url = "/api/v1/registrations/{$this->reg}/verify";

    $this->postJson($url, ['decision' => 'needs_fix', 'items' => items([$this->reqSks => ['met'], $this->reqToefl => ['not_met', true]])])
        ->assertUnprocessable()->assertJsonValidationErrors('reason');
    $this->postJson($url, ['decision' => 'needs_fix', 'reason' => 'Perbaiki', 'items' => items([$this->reqSks => ['met'], $this->reqToefl => ['not_met']])])
        ->assertUnprocessable()->assertJsonValidationErrors('items');

    $this->postJson($url, ['decision' => 'needs_fix', 'reason' => 'Sertifikat TOEFL belum mencapai 450.',
        'items' => items([$this->reqSks => ['met'], $this->reqToefl => ['not_met', true]])])
        ->assertOk()->assertJsonPath('data.status', 'needs_fix')
        ->assertJsonPath('data.decision_reason', 'Sertifikat TOEFL belum mencapai 450.')
        ->assertJsonPath('data.items.1.needs_fix', true);
});

it('Layak ditolak bila ada syarat tidak terpenuhi; checklist harus lengkap (AC2)', function () {
    Sanctum::actingAs($this->koor, ['modul1:*']);
    $url = "/api/v1/registrations/{$this->reg}/verify";
    $this->postJson($url, ['decision' => 'eligible', 'items' => items([$this->reqSks => ['met'], $this->reqToefl => ['not_met']])])
        ->assertUnprocessable()->assertJsonValidationErrors('decision');
    $this->postJson($url, ['decision' => 'eligible', 'items' => items([$this->reqSks => ['met']])])
        ->assertUnprocessable()->assertJsonValidationErrors('items');
});

it('Tidak layak beralasan; keputusan kedua pada pendaftaran yang sama → 409', function () {
    Sanctum::actingAs($this->koor, ['modul1:*']);
    $url = "/api/v1/registrations/{$this->reg}/verify";
    $body = ['decision' => 'ineligible', 'reason' => 'SKS belum cukup.', 'items' => items([$this->reqSks => ['not_met'], $this->reqToefl => ['met']])];
    $this->postJson($url, $body)->assertOk()->assertJsonPath('data.status', 'ineligible');
    $this->postJson($url, $body)->assertStatus(409);
});

it('BAAF melihat tetapi tidak dapat memutuskan; Koordinator prodi lain 403 (AC4)', function () {
    $body = ['decision' => 'eligible', 'items' => items([$this->reqSks => ['met'], $this->reqToefl => ['met']])];

    Sanctum::actingAs($this->baaf, ['modul1:*']);
    $this->getJson("/api/v1/registrations/{$this->reg}")->assertOk()->assertJsonPath('data.can_verify', false);
    $this->postJson("/api/v1/registrations/{$this->reg}/verify", $body)->assertForbidden();

    Sanctum::actingAs($this->koorTe, ['modul1:*']);
    $this->getJson("/api/v1/registrations/{$this->reg}")->assertForbidden();
    $this->postJson("/api/v1/registrations/{$this->reg}/verify", $body)->assertForbidden();

    Sanctum::actingAs($this->mhs, ['modul1:*']);
    $this->getJson('/api/v1/registrations')->assertForbidden();
    expect(DB::table('ta_registrations')->where('id', $this->reg)->value('status'))->toBe('pending');
});

it('halaman Koordinator mengurutkan pendaftaran terbaru di atas dan diperbarui otomatis (masukan 13)', function () {
    $lama = Seed::user(AccountType::Student, $this->if);
    $baru = Seed::user(AccountType::Student, $this->if);
    $idLama = Seed::registration($lama->id, $this->period, [], 'pending');
    $idBaru = Seed::registration($baru->id, $this->period, [], 'eligible');
    DB::table('ta_registrations')->where('id', $idLama)->update(['submitted_at' => now()->subDays(2)]);
    DB::table('ta_registrations')->where('id', $idBaru)->update(['submitted_at' => now()->subMinutes(5)]);

    $html = $this->actingAs($this->koor)->get(route('m1.registrations.queue'))->assertOk()->assertSee('wire:poll.15s.visible', false)->getContent();
    expect(strpos($html, e($baru->name)))->toBeLessThan(strpos($html, e($lama->name)))
        ->and($html)->toContain('x-data="fiteWaktu(');
});
