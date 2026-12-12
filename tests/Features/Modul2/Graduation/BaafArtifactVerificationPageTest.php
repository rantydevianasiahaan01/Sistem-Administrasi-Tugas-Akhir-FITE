<?php

declare(strict_types=1);

use App\Contracts\Modul1\Common\NotAuthorizedException;
use App\Contracts\Modul1\Common\RuleViolationException;
use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul1\Features\Dashboard\Services\MenuBadgeCounter;
use App\Modules\Modul2\Features\Graduation\Data\ArtifactReviewFile;
use App\Modules\Modul2\Features\Graduation\Data\ArtifactStatus;
use App\Modules\Modul2\Features\Graduation\Livewire\BaafArtifactVerificationPage;
use App\Modules\Modul2\Features\Graduation\Livewire\StudentArtifactPage;
use App\Modules\Modul2\Features\Graduation\Models\FinalArtifact;
use App\Modules\Modul2\Features\Graduation\Services\BaafArtifactVerification;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Features\Modul1\Support\Seed;
use Tests\Features\Modul2\Support\KelulusanBaaf;
use Tests\TestCase;

// Kelulusan › Verifikasi Artefak (BAAF) pada PostgreSQL asli: antrean, Pratinjau, Terima, Kembalikan, riwayat, lencana.
uses(TestCase::class, DatabaseTransactions::class);

beforeEach(function (): void {
    Storage::fake(config('modul1.files.disk', 'local'));
    $this->withoutVite();
});

/** @return list<FinalArtifact> */
function artefakBaaf(int $groupId): array
{
    return FinalArtifact::query()->where('ta_group_id', $groupId)->orderBy('id')->get()->all();
}

/** @return array<string, string> semua berkas terima, kecuali butir pertama bila $pertama diberikan */
function tandaBaaf(int $groupId, string $pertama = 'terima'): array
{
    $marks = [];
    foreach (artefakBaaf($groupId) as $i => $artifact) {
        $marks[ArtifactReviewFile::keyFor($artifact->id)] = $i === 0 ? $pertama : 'terima';
    }

    return $marks;
}

it('hanya dapat dibuka akun BAAF', function (): void {
    $this->get('/kelulusan')->assertRedirect('/login');

    $k = KelulusanBaaf::artefakMenunggu();
    $this->actingAs($k['student'])->get('/kelulusan')->assertForbidden();
    $this->actingAs(User::query()->findOrFail($k['lecturers']['supervisor_1']))->get('/kelulusan')->assertForbidden();
    $this->actingAs(Seed::user(AccountType::Coordinator, $k['programId']))->get('/kelulusan')->assertForbidden();

    $this->actingAs($k['baaf'])->get('/kelulusan')->assertOk()
        ->assertSee('Verifikasi Artefak Akhir')
        ->assertSee('Verifikasi artefak akhir kelompok setelah disetujui pembimbing, dipantau per kegiatan asesmen.')
        ->assertSee('Seminar Proposal')->assertSee('Sidang TA-I')->assertSee('Seminar Hasil')->assertSee('Sidang TA-II');

    expect(fn () => app(BaafArtifactVerification::class)->queue($k['student']))->toThrow(NotAuthorizedException::class);
});

it('menampilkan antrean kelompok yang artefaknya disetujui pembimbing', function (): void {
    $k = KelulusanBaaf::artefakMenunggu();
    $this->actingAs($k['baaf']);

    Livewire::test(BaafArtifactVerificationPage::class)
        ->assertSet('tab', 'sidang-ta2')
        ->assertSee('Menunggu verifikasi artefak · Sidang TA-II')
        ->assertSee('Riwayat verifikasi artefak · Sidang TA-II')
        ->assertSee('Kelompok yang artefaknya sudah disetujui pembimbing dan menunggu verifikasi BAAF.')
        ->assertSee('Kelompok yang artefaknya sudah Anda verifikasi. Klik Tinjau untuk melihat kembali.')
        ->assertSee(KelulusanBaaf::JUDUL)
        ->assertSee($k['student']->name)
        ->assertSee('Disetujui pembimbing')
        ->assertSee('Pratinjau')
        ->call('pilihTab', 'seminar-proposal')
        ->assertSee('Menunggu verifikasi artefak · Seminar Proposal')
        ->assertDontSee(KelulusanBaaf::JUDUL)
        ->assertSee('Belum ada riwayat.');

    $ids = array_map(fn ($i) => $i->groupId, app(BaafArtifactVerification::class)->queue($k['baaf']));
    expect($ids)->toContain($k['groupId']);
});

it('tidak memasukkan kelompok yang masih diperiksa pembimbing ke antrean', function (): void {
    $k = KelulusanBaaf::artefakMenunggu();
    $first = artefakBaaf($k['groupId'])[0];
    $first->forceFill(['status' => 'uploaded', 'reviewed_by' => null])->save();

    expect(app(BaafArtifactVerification::class)->detail($k['baaf'], $k['groupId']))->toBeNull();
});

it('menandai per berkas dan menerima artefak akhir lewat acceptByBaaf', function (): void {
    $k = KelulusanBaaf::artefakMenunggu();
    $service = app(BaafArtifactVerification::class);
    $sebelum = $service->pendingCount();
    $this->actingAs($k['baaf']);
    $keys = array_keys(tandaBaaf($k['groupId']));

    $page = Livewire::test(BaafArtifactVerificationPage::class)
        ->call('bukaDetail', $k['groupId'])
        ->assertSee('Kembali ke daftar')
        ->assertSee('Menunggu verifikasi')
        ->assertSee('Berkas artefak akhir')
        ->assertSee('Buka setiap berkas, lalu tandai Terima atau Tidak diterima.')
        ->assertSee('Laporan TA final')
        ->assertSee('Tidak diterima')
        ->assertSee('Tandai semua terima')
        ->assertSee('Buka dan tandai setiap berkas (0/'.count($keys).').')
        ->call('tandaiBerkas', $keys[0], 'terima')
        ->assertSee('Buka dan tandai setiap berkas (1/'.count($keys).').')
        ->call('bukaModalTerima')
        ->assertSet('modalKeputusan', null)
        ->call('tandaiSemuaTerima')
        ->assertSee('Semua berkas sudah diperiksa.')
        ->call('bukaModalTerima')
        ->assertSet('modalKeputusan', 'terima')
        ->assertSee('Terima artefak akhir?')
        ->assertSee('Semua berkas ditandai diterima.')
        ->assertSee('Ya, kirim')
        ->call('konfirmasiTerima')
        ->assertSet('detailGroupId', null)
        ->assertSee('Artefak akhir diterima.');

    foreach (artefakBaaf($k['groupId']) as $artifact) {
        expect($artifact->presentStatus())->toBe(ArtifactStatus::AcceptedByBaaf);
    }

    expect($service->pendingCount())->toBe($sebelum - 1);
    $riwayat = collect($service->history($k['baaf']))->firstWhere('groupId', $k['groupId']);
    expect($riwayat)->not->toBeNull()->and($riwayat->approved)->toBeTrue();
    $page->call('bukaTinjau', $riwayat->id)->assertSee('Tinjau · '.$k['summary']->officialCode.' · Artefak akhir')->assertSee('Diterima');

    $badges = app(MenuBadgeCounter::class)->counts($k['baaf'], 'baaf');
    expect($badges['verifikasi_artefak'])->toBe($sebelum - 1);

    $this->actingAs($k['student']);
    Livewire::test(StudentArtifactPage::class)->assertSee('Diterima BAAF');
});

it('menolak penerimaan bila belum semua berkas ditandai Terima', function (): void {
    $k = KelulusanBaaf::artefakMenunggu();

    expect(fn () => app(BaafArtifactVerification::class)->accept($k['baaf'], $k['groupId'], tandaBaaf($k['groupId'], 'tolak')))
        ->toThrow(RuleViolationException::class);
});

it('mengembalikan artefak lewat returnForFix dengan catatan wajib', function (): void {
    $k = KelulusanBaaf::artefakMenunggu();
    $this->actingAs($k['baaf']);
    $keys = array_keys(tandaBaaf($k['groupId']));

    $page = Livewire::test(BaafArtifactVerificationPage::class)
        ->call('bukaDetail', $k['groupId'])
        ->call('bukaModalKembalikan')
        ->assertSet('modalKeputusan', null)
        ->call('tandaiSemuaTerima')
        ->call('tandaiBerkas', $keys[0], 'tolak')
        ->assertSee('1 berkas ditandai tidak diterima. Catatan wajib diisi saat mengembalikan.')
        ->call('bukaModalKembalikan')
        ->assertSet('modalKeputusan', 'kembalikan')
        ->assertSee('Kembalikan artefak?')
        ->assertSee('Catatan untuk mahasiswa')
        ->set('catatanPengembalian', '   ')
        ->call('konfirmasiKembalikan')
        ->assertHasErrors('catatanPengembalian');

    expect(artefakBaaf($k['groupId'])[0]->presentStatus())->toBe(ArtifactStatus::AwaitingBaaf);

    $page->set('catatanPengembalian', 'Lembar pengesahan belum ditandatangani.')
        ->call('konfirmasiKembalikan')
        ->assertHasNoErrors()
        ->assertSee('Artefak dikembalikan ke mahasiswa untuk diperbaiki.');

    $artefak = artefakBaaf($k['groupId']);
    expect($artefak[0]->presentStatus())->toBe(ArtifactStatus::NeedsFix)
        ->and($artefak[0]->note)->toBe('Lembar pengesahan belum ditandatangani.')
        ->and($artefak[1]->presentStatus())->toBe(ArtifactStatus::AcceptedByBaaf);

    expect(fn () => app(BaafArtifactVerification::class)->returnForFix($k['baaf'], $k['groupId'], [], ''))
        ->toThrow(RuleViolationException::class);

    $riwayat = collect(app(BaafArtifactVerification::class)->history($k['baaf']))->firstWhere('groupId', $k['groupId']);
    expect($riwayat->approved)->toBeFalse()->and($riwayat->note)->toBe('Lembar pengesahan belum ditandatangani.');

    $this->actingAs($k['student']);
    Livewire::test(StudentArtifactPage::class)->assertSee('Perlu perbaikan')->assertSee('Lembar pengesahan belum ditandatangani.');
});

it('menyediakan mode simulasi Verifikasi Artefak', function (string $simulasi, array $terlihat, string $catatan): void {
    KelulusanBaaf::artefakMenunggu();
    $this->actingAs(Seed::user(AccountType::Baaf));

    $page = Livewire::withQueryParams(['simulasi' => $simulasi])->test(BaafArtifactVerificationPage::class);
    foreach ($terlihat as $teks) {
        $page->assertSee($teks);
    }
    $page->assertSet('catatanPengembalian', $catatan);
})->with([
    'antrean' => ['antrean', ['Menunggu verifikasi artefak · Sidang TA-II', 'Pratinjau'], ''],
    'detail' => ['detail', ['Berkas artefak akhir', 'Buka dan tandai setiap berkas (0/6).'], ''],
    'terima' => ['terima', ['Terima artefak akhir?', 'Semua berkas ditandai diterima.', 'Semua berkas sudah diperiksa.'], ''],
    'kembalikan' => ['kembalikan', ['Kembalikan artefak?', '1 berkas ditandai tidak diterima.'], BaafArtifactVerificationPage::SAMPLE_NOTE],
]);
