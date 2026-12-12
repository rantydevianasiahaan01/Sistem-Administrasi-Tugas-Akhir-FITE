<?php

declare(strict_types=1);

use App\Contracts\Modul1\Notifications\NotificationData;
use App\Contracts\Modul1\Notifications\NotificationService;
use App\Models\User;
use App\Modules\Modul2\Features\Revisions\Data\RevisionStatus;
use App\Modules\Modul2\Features\Revisions\Livewire\RevisionRoomPanel;
use App\Modules\Modul2\Features\Revisions\Livewire\StudentRevisionPage;
use App\Modules\Modul2\Features\Revisions\Services\RevisionDeadlineRunner;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Mockery\MockInterface;
use Tests\Features\Modul2\Support\RevisiKelompok;
use Tests\TestCase;

// F09.4: pemeriksaan tenggat revisi (pengingat dan eskalasi) di PostgreSQL asli.
uses(TestCase::class, DatabaseTransactions::class);

beforeEach(function (): void {
    Storage::fake(config('modul1.files.disk', 'local'));
    $this->withoutVite();
});

/** Revisi dengan tenggat $hari hari dari hari ini (negatif = sudah lewat); null = belum ditetapkan. */
function revisiBertenggat(?int $hari): array
{
    $k = RevisiKelompok::buat();
    $k['revision']->forceFill([
        'due_date' => $hari === null ? null : now('Asia/Jakarta')->addDays($hari)->toDateString(),
        'due_set_by' => $hari === null ? null : $k['lecturers']['supervisor_1'],
        'due_set_at' => $hari === null ? null : now(),
        'status' => RevisionStatus::InProgress,
        'completed_at' => null,
    ])->save();
    $k['revision']->submissions()->delete();

    return $k;
}

function pemberitahu(): MockInterface
{
    $spy = Mockery::spy(NotificationService::class);
    app()->instance(NotificationService::class, $spy);

    return $spy;
}

it('mengirim pengingat ke mahasiswa saat tenggat mendekat dan mencatatnya (AC-F09.4-02)', function (): void {
    $k = revisiBertenggat(2);
    $spy = pemberitahu();

    $ringkas = app(RevisionDeadlineRunner::class)->run();

    $spy->shouldHaveReceived('notify')->withArgs(fn (int $id, NotificationData $d): bool => $id === $k['student']->id
        && $d->type === 'revision_due_reminder' && $d->routeName === 'm2.revisions.index')->once();
    expect($ringkas['reminders'])->toBeGreaterThanOrEqual(1);

    $baris = $k['revision']->notifications()->get();
    expect($baris)->toHaveCount(1)
        ->and($baris[0]->type->value)->toBe('reminder')
        ->and($baris[0]->recipient_id)->toBe($k['student']->id)
        ->and($baris[0]->status->value)->toBe('sent');
});

it('tidak mengirim pengingat dua kali untuk penerima yang sama', function (): void {
    $k = revisiBertenggat(1);
    $spy = pemberitahu();

    app(RevisionDeadlineRunner::class)->run();
    app(RevisionDeadlineRunner::class)->run();

    $spy->shouldHaveReceived('notify')->withArgs(fn (int $id, NotificationData $d): bool => $id === $k['student']->id)->once();
    expect($k['revision']->notifications()->count())->toBe(1);
});

it('tidak mengirim pengingat bila tenggat masih jauh (AC-F09.4-02)', function (): void {
    $k = revisiBertenggat(10);
    pemberitahu();

    app(RevisionDeadlineRunner::class)->run();

    expect($k['revision']->notifications()->count())->toBe(0);
});

it('tidak mengirim pengingat bila revisi sudah diunggah sebelum tenggat (AC-F09.4-04)', function (): void {
    $k = revisiBertenggat(2);
    test()->actingAs($k['student']);
    Livewire::test(StudentRevisionPage::class)->set('berkas', UploadedFile::fake()->createWithContent('revisi.pdf', "%PDF-1.4\n%%EOF"))->set('tanggapan', RevisiKelompok::tanggapan($k))->call('mintaKonfirmasi')->call('kirim');
    pemberitahu();

    app(RevisionDeadlineRunner::class)->run();

    expect($k['revision']->notifications()->count())->toBe(0);
});

it('mengeskalasi ke Ketua Sidang bila revisi lewat tenggat, sekali saja (AC-F09.4-03)', function (): void {
    $k = revisiBertenggat(-2);
    $spy = pemberitahu();

    $ringkas = app(RevisionDeadlineRunner::class)->run();
    app(RevisionDeadlineRunner::class)->run();

    $spy->shouldHaveReceived('notify')->withArgs(fn (int $id, NotificationData $d): bool => $id === $k['lecturers']['supervisor_1']
        && $d->type === 'revision_overdue' && $d->routeName === 'm2.revisions.approvals')->once();
    expect($ringkas['escalations'])->toBeGreaterThanOrEqual(1)
        ->and($k['revision']->notifications()->where('type', 'escalation')->where('status', 'sent')->count())->toBe(1)
        ->and($k['revision']->notifications()->where('type', 'reminder')->count())->toBe(0);
});

it('tidak mengirim apa pun bila tenggat belum ditetapkan atau revisi sudah selesai (AC-F09.4-08)', function (): void {
    $tanpa = revisiBertenggat(null);
    $selesai = revisiBertenggat(-3);
    $selesai['revision']->forceFill(['status' => RevisionStatus::Completed, 'completed_at' => now()])->save();
    pemberitahu();

    app(RevisionDeadlineRunner::class)->run();

    expect($tanpa['revision']->notifications()->count())->toBe(0)
        ->and($selesai['revision']->notifications()->count())->toBe(0);
});

it('mencatat kegagalan lalu mencoba lagi pada pemeriksaan berikutnya (AC-F09.4-05)', function (): void {
    $k = revisiBertenggat(2);

    $gagal = Mockery::mock(NotificationService::class);
    $gagal->shouldReceive('notify')->andThrow(new RuntimeException('layanan notifikasi mati'));
    app()->instance(NotificationService::class, $gagal);

    $ringkas = app(RevisionDeadlineRunner::class)->run();

    expect($ringkas['failures'])->toBeGreaterThanOrEqual(1)
        ->and($k['revision']->notifications()->where('status', 'failed')->count())->toBe(1)
        ->and($k['revision']->notifications()->where('status', 'sent')->count())->toBe(0);

    $spy = pemberitahu();
    app(RevisionDeadlineRunner::class)->run();

    $spy->shouldHaveReceived('notify')->withArgs(fn (int $id): bool => $id === $k['student']->id)->once();
    expect($k['revision']->notifications()->where('status', 'sent')->count())->toBe(1);
});

it('menjalankan pemeriksaan lewat perintah artisan terjadwal', function (): void {
    revisiBertenggat(-1);
    pemberitahu();

    $this->artisan('m2:revisions-check-deadlines')->expectsOutputToContain('eskalasi')->assertSuccessful();

    expect(collect(app(Schedule::class)->events())
        ->contains(fn ($e): bool => str_contains((string) $e->command, 'm2:revisions-check-deadlines')))->toBeTrue();
});

it('menampilkan tanda lewat tenggat dan riwayat eskalasi pada halaman Ketua Sidang', function (): void {
    $k = revisiBertenggat(-2);
    pemberitahu();
    app(RevisionDeadlineRunner::class)->run();

    test()->actingAs(User::query()->findOrFail($k['lecturers']['supervisor_1']));

    // Temuan demo 22: kini di tab Revisi Ruang Ujian.
    Livewire::test(RevisionRoomPanel::class, ['revisionId' => $k['revision']->id])
        ->assertSee('Lewat tenggat')
        ->assertSee('Pengingat dan eskalasi tenggat')->assertSee('Eskalasi keterlambatan')->assertSee('Terkirim');
});
