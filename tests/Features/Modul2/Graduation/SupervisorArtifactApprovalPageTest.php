<?php

declare(strict_types=1);

use App\Contracts\Modul1\Common\NotAuthorizedException;
use App\Contracts\Modul1\Common\RuleViolationException;
use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul1\Features\Dashboard\Services\MenuBadgeCounter;
use App\Modules\Modul2\Features\Graduation\Data\ArtifactReviewFile;
use App\Modules\Modul2\Features\Graduation\Data\ArtifactStatus;
use App\Modules\Modul2\Features\Graduation\Livewire\StudentArtifactPage;
use App\Modules\Modul2\Features\Graduation\Models\FinalArtifact;
use App\Modules\Modul2\Features\Graduation\Services\SupervisorArtifactReview;
use App\Modules\Modul2\Features\Submissions\Livewire\SupervisorApprovalPage;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Features\Modul1\Support\Seed;
use Tests\Features\Modul2\Support\KelulusanKelompok;
use Tests\TestCase;

// F11.2: Persetujuan artefak akhir oleh Pembimbing 1 (Persetujuan › Sidang TA-II › Artefak Akhir) pada PostgreSQL asli.
uses(TestCase::class, DatabaseTransactions::class);

const JUDUL_ARTEFAK_UJI = 'Sistem Rekomendasi Topik Tugas Akhir Berbasis Kemiripan Semantik pada Repositori FITE';

beforeEach(function (): void {
    Storage::fake(config('modul1.files.disk', 'local'));
    $this->withoutVite();
});

/**
 * Pembimbing kelompok uji dipublikasikan dengan snapshot tahap Seminar Proposal dan Sidang TA-II
 * (seperti kelompok sungguhan yang sudah sampai Sidang TA-II), beserta judul TA.
 */
function terbitkanKelompokArtefak(array $k): void
{
    $sidang = Seed::stage($k['programId'], $k['periodId'], 'Sidang TA-II', 4, 'ta_2');
    $snapshot = ['version' => 1, 'stages' => [
        ['id' => $k['stageId'], 'name' => 'Seminar Proposal', 'order' => 1, 'phase' => 'ta_1', 'mode' => 'timeline_only', 'approval_steps' => []],
        ['id' => $sidang, 'name' => 'Sidang TA-II', 'order' => 4, 'phase' => 'ta_2', 'mode' => 'timeline_only', 'approval_steps' => []],
    ]];

    DB::table('ta_groups')->where('id', $k['groupId'])->update([
        'current_title' => JUDUL_ARTEFAK_UJI, 'is_published' => true, 'config_snapshot' => json_encode($snapshot),
    ]);
}

/** Kelompok uji yang seluruh artefak akhirnya sudah dikirim mahasiswa ke Pembimbing 1. */
function kelompokArtefakMenunggu(): array
{
    $k = KelulusanKelompok::buat();
    terbitkanKelompokArtefak($k);

    test()->actingAs($k['student']);
    KelulusanKelompok::isiSemuaArtefak(Livewire::test(StudentArtifactPage::class))->call('mintaKirim')->call('kirim');

    return $k + [
        'p1' => User::query()->findOrFail($k['lecturers']['supervisor_1']),
        'p2' => User::query()->findOrFail($k['lecturers']['supervisor_2']),
        'penguji' => User::query()->findOrFail($k['lecturers']['examiner_1']),
    ];
}

/** @return list<FinalArtifact> */
function artefakKelompok(int $groupId): array
{
    return FinalArtifact::query()->where('ta_group_id', $groupId)->orderBy('id')->get()->all();
}

/** @return array<string, string> kunci berkas → setujui|tolak, butir pertama $pertama, sisanya setujui */
function tandaArtefak(int $groupId, string $pertama = 'setujui'): array
{
    $marks = [];
    foreach (artefakKelompok($groupId) as $i => $artifact) {
        $marks[ArtifactReviewFile::keyFor($artifact->id)] = $i === 0 ? $pertama : 'setujui';
    }

    return $marks;
}

describe('otorisasi khusus Pembimbing 1', function (): void {
    it('hanya menampilkan dan mengizinkan antrean artefak untuk Pembimbing 1', function (): void {
        $k = kelompokArtefakMenunggu();
        $review = app(SupervisorArtifactReview::class);

        expect($review->pendingCountFor($k['p1']))->toBe(1)
            ->and($review->queueFor($k['p1']))->toHaveCount(1)
            ->and($review->pendingCountFor($k['p2']))->toBe(0)
            ->and($review->queueFor($k['p2']))->toBe([])
            ->and($review->pendingCountFor($k['penguji']))->toBe(0)
            ->and($review->pendingCountFor($k['student']))->toBe(0);

        foreach ([$k['p2'], $k['penguji']] as $bukanP1) {
            expect(fn () => $review->approve($bukanP1, $k['groupId'], tandaArtefak($k['groupId'])))->toThrow(NotAuthorizedException::class)
                ->and(fn () => $review->returnForFix($bukanP1, $k['groupId'], tandaArtefak($k['groupId'], 'tolak'), 'Catatan'))->toThrow(NotAuthorizedException::class);
        }

        expect(collect(artefakKelompok($k['groupId']))->every(fn (FinalArtifact $a): bool => $a->presentStatus() === ArtifactStatus::SupervisorReview))->toBeTrue();
    });

    it('menolak Pembimbing 2 dan dosen lain membuka Pratinjau artefak (403)', function (): void {
        $k = kelompokArtefakMenunggu();

        $this->actingAs($k['p2'])
            ->get(route('m2.submissions.approvals', ['tab' => 'artefak', 'kelompok' => $k['groupId']]))
            ->assertForbidden();

        Livewire::actingAs($k['penguji'])
            ->test(SupervisorApprovalPage::class)
            ->call('pilihSubTab', 'artefak')
            ->assertDontSee(JUDUL_ARTEFAK_UJI)
            ->call('bukaDetailArtefak', $k['groupId'])
            ->assertForbidden();
    });
});

describe('tampilan sub-tab Artefak Akhir', function (): void {
    it('menampilkan tab Sidang TA-II, sub-tab Artefak Akhir (1), antrean, dan riwayat kosong', function (): void {
        $k = kelompokArtefakMenunggu();

        $this->actingAs($k['p1'])
            ->get(route('m2.submissions.approvals', ['tab' => 'artefak']))
            ->assertOk()
            ->assertSee('Sidang TA-II')
            ->assertSee('Layak / Siap Maju')
            ->assertSee('Revisi')
            ->assertSee('Artefak Akhir (1)')
            ->assertSee('Menunggu persetujuan · Sidang TA-II')
            ->assertSee('Kelompok bimbingan yang mengajukan persetujuan artefak akhir.')
            ->assertSee('Judul & anggota')
            ->assertSee('TAIF-1')
            ->assertSee(JUDUL_ARTEFAK_UJI)
            ->assertSee($k['student']->name)
            ->assertSee('Artefak akhir')
            ->assertSee('Dikirim')
            ->assertSee('Pratinjau')
            ->assertSee('Riwayat · Sidang TA-II')
            ->assertSee('Kelompok yang sudah Anda proses pada kegiatan ini. Klik Tinjau untuk melihat kembali.')
            ->assertSee('Belum ada riwayat.');
    });

    it('menampilkan empty state antrean bila tidak ada artefak yang menunggu', function (): void {
        $k = KelulusanKelompok::buat();
        terbitkanKelompokArtefak($k);
        $p1 = User::query()->findOrFail($k['lecturers']['supervisor_1']);

        Livewire::actingAs($p1)
            ->test(SupervisorApprovalPage::class)
            ->call('pilihSubTab', 'artefak')
            ->assertSee('Artefak akhir diajukan setelah Sidang TA-II selesai.')
            ->assertDontSee('Artefak Akhir (');
    });

    it('menampilkan detail kelompok dan 6 berkas artefak akhir', function (): void {
        $k = kelompokArtefakMenunggu();

        Livewire::actingAs($k['p1'])
            ->test(SupervisorApprovalPage::class)
            ->call('pilihSubTab', 'artefak')
            ->call('bukaDetailArtefak', $k['groupId'])
            ->assertSet('detailGroupId', $k['groupId'])
            ->assertSee('Kembali ke daftar')
            ->assertSee('TAIF-1')
            ->assertSee($k['programCode'])
            ->assertSee('Menunggu Anda')
            ->assertSee(JUDUL_ARTEFAK_UJI)
            ->assertSee('Anggota kelompok')
            ->assertSee($k['student']->name)
            ->assertSee('Pembimbing 1')
            ->assertSee($k['p1']->name)
            ->assertSee('Pembimbing 2')
            ->assertSee($k['p2']->name)
            ->assertSee('Berkas artefak akhir')
            ->assertSee('Buka setiap berkas, lalu tandai Setuju atau Tidak setuju.')
            ->assertSee('Laporan TA final')
            ->assertSee('.pdf · PDF · maks 10 MB') // berkas unggahan nyata (fitur contoh dihapus, temuan demo 39)
            ->assertSee('Artikel ilmiah')
            ->assertSee('Kode sumber & panduan instalasi')
            ->assertSee('Poster TA')
            ->assertSee('Video demo sistem')
            ->assertSee('https://youtu.be/demo-')
            ->assertSee(' · Tautan · maks 5 menit')
            ->assertSee('Abstrak Bahasa Indonesia & Inggris')
            ->assertSee('Lihat')
            ->assertSee('Setujui artefak')
            ->assertSee('Kembalikan artefak')
            ->assertSee('Tandai semua setuju')
            ->assertSee('Buka dan tandai setiap berkas (0/6).');
    });

    it('menandai per berkas, tandai semua setuju, dan mengatur tombol Setujui/Kembalikan', function (): void {
        $k = kelompokArtefakMenunggu();
        $kunci = array_map(static fn (FinalArtifact $a): string => ArtifactReviewFile::keyFor($a->id), artefakKelompok($k['groupId']));

        $page = Livewire::actingAs($k['p1'])
            ->test(SupervisorApprovalPage::class)
            ->call('pilihSubTab', 'artefak')
            ->call('bukaDetailArtefak', $k['groupId'])
            // Belum ada tanda: kedua tombol nonaktif.
            ->call('bukaModalSetujui')->assertSet('modalKeputusan', null)
            ->call('bukaModalTolak')->assertSet('modalKeputusan', null)
            ->call('tandaiBerkas', $kunci[1], 'setujui')
            ->assertSee('Buka dan tandai setiap berkas (1/6).')
            ->call('bukaModalSetujui')->assertSet('modalKeputusan', null)
            // Satu berkas tidak setuju: hanya Kembalikan yang aktif.
            ->call('tandaiBerkas', $kunci[0], 'tolak')
            ->assertSee('1 berkas ditandai tidak setuju. Catatan wajib diisi saat mengembalikan.')
            ->call('bukaModalSetujui')->assertSet('modalKeputusan', null)
            ->call('bukaModalTolak')->assertSet('modalKeputusan', 'tolak')
            ->assertSee('Kembalikan artefak?')
            ->assertSee('Berkas ditandai tidak setuju:')
            ->assertSee('Catatan untuk mahasiswa')
            ->call('tutupModalKeputusan')
            // Tandai semua setuju: Setujui aktif, Kembalikan nonaktif.
            ->call('tandaiSemuaSetujui')
            ->assertSee('Semua berkas sudah diperiksa.')
            ->call('bukaModalTolak')->assertSet('modalKeputusan', null)
            ->call('bukaModalSetujui')->assertSet('modalKeputusan', 'setujui')
            ->assertSee('Setujui artefak akhir?')
            ->assertSee('Semua berkas ditandai setuju.')
            ->assertSee('Ya, kirim');

        expect($page->get('tandaBerkas'))->toHaveCount(6)
            ->and(array_unique(array_values($page->get('tandaBerkas'))))->toBe(['setujui']);
    });
});

describe('aksi Setujui dan Kembalikan artefak', function (): void {
    it('Ya, kirim menyetujui semua butir, meneruskan ke BAAF, dan mencatat Riwayat', function (): void {
        $k = kelompokArtefakMenunggu();

        $page = Livewire::actingAs($k['p1'])
            ->test(SupervisorApprovalPage::class)
            ->call('pilihSubTab', 'artefak')
            ->call('bukaDetailArtefak', $k['groupId'])
            ->call('tandaiSemuaSetujui')
            ->call('bukaModalSetujui')
            ->call('konfirmasiSetujui')
            ->assertHasNoErrors()
            ->assertSet('detailGroupId', null)
            ->assertSee('Artefak akhir disetujui dan diteruskan ke BAAF untuk verifikasi.')
            ->assertSee('Tidak ada artefak akhir yang menunggu persetujuan Anda.')
            ->assertSee('Disetujui')
            ->assertDontSee('Artefak Akhir (1)');

        foreach (artefakKelompok($k['groupId']) as $artifact) {
            expect($artifact->status)->toBe('approved')
                ->and($artifact->reviewed_by)->toBe($k['p1']->id)
                ->and($artifact->presentStatus())->toBe(ArtifactStatus::AwaitingBaaf);
        }

        // Tinjau riwayat (read-only).
        $decision = app(SupervisorArtifactReview::class)->historyFor($k['p1'])[0];
        expect($decision->approved)->toBeTrue()->and($decision->files)->toHaveCount(6);
        $page->call('bukaTinjauRiwayat', $decision->id)
            ->assertSee('Tinjau · TAIF-1 · Artefak akhir')
            ->assertSee('Berkas yang diperiksa');

        expect(app(SupervisorArtifactReview::class)->pendingCountFor($k['p1']))->toBe(0);

        $this->actingAs($k['student']);
        Livewire::test(StudentArtifactPage::class)->assertSee('Menunggu verifikasi BAAF');
    });

    it('memberi tahu BAAF saat seluruh artefak disetujui Pembimbing 1 (DEF-BB-001)', function (): void {
        $k = kelompokArtefakMenunggu();
        $baaf = Seed::user(AccountType::Baaf);
        $notifikasiBaaf = fn (): int => DB::table('notifications')->where('notifiable_id', $baaf->id)
            ->where('type', 'final_artifacts_awaiting_baaf')->count();

        expect($notifikasiBaaf())->toBe(0);

        app(SupervisorArtifactReview::class)->approve($k['p1'], $k['groupId'], tandaArtefak($k['groupId']));

        expect($notifikasiBaaf())->toBe(1);
    });

    it('tidak memberi tahu BAAF bila ada butir yang dikembalikan', function (): void {
        $k = kelompokArtefakMenunggu();
        $baaf = Seed::user(AccountType::Baaf);

        app(SupervisorArtifactReview::class)->returnForFix($k['p1'], $k['groupId'], tandaArtefak($k['groupId'], 'tolak'), 'Perbaiki abstrak.');

        expect(DB::table('notifications')->where('notifiable_id', $baaf->id)
            ->where('type', 'final_artifacts_awaiting_baaf')->count())->toBe(0);
    });

    it('Kembalikan mewajibkan catatan lalu mengembalikan butir tidak setuju ke mahasiswa', function (): void {
        $k = kelompokArtefakMenunggu();
        $artefak = artefakKelompok($k['groupId']);
        $catatan = 'Laporan final belum memuat lembar pengesahan bertanda tangan.';

        $page = Livewire::actingAs($k['p1'])
            ->test(SupervisorApprovalPage::class)
            ->call('pilihSubTab', 'artefak')
            ->call('bukaDetailArtefak', $k['groupId'])
            ->call('tandaiSemuaSetujui')
            ->call('tandaiBerkas', ArtifactReviewFile::keyFor($artefak[0]->id), 'tolak')
            ->call('bukaModalTolak')
            ->assertSee('Laporan TA final')
            ->set('catatanPenolakan', '   ')
            ->call('konfirmasiTolak')
            ->assertHasErrors('catatanPenolakan')
            ->assertSet('modalKeputusan', 'tolak');

        expect($artefak[0]->fresh()->presentStatus())->toBe(ArtifactStatus::SupervisorReview);

        $page->set('catatanPenolakan', $catatan)
            ->call('konfirmasiTolak')
            ->assertHasNoErrors()
            ->assertSet('detailGroupId', null)
            ->assertSee('Artefak akhir dikembalikan ke mahasiswa untuk diperbaiki.')
            ->assertSee('Dikembalikan');

        $dikembalikan = $artefak[0]->fresh();
        expect($dikembalikan->status)->toBe('returned')
            ->and($dikembalikan->note)->toBe($catatan)
            ->and($dikembalikan->presentStatus())->toBe(ArtifactStatus::NeedsFix);

        foreach (array_slice($artefak, 1) as $artifact) {
            expect($artifact->fresh()->presentStatus())->toBe(ArtifactStatus::AwaitingBaaf);
        }

        $decision = app(SupervisorArtifactReview::class)->historyFor($k['p1'])[0];
        expect($decision->approved)->toBeFalse()->and($decision->note)->toBe($catatan);

        $this->actingAs($k['student']);
        Livewire::test(StudentArtifactPage::class)->assertSee('Perlu perbaikan')->assertSee($catatan);
    });

    it('menolak keputusan tidak valid di layanan (catatan kosong, belum semua setuju)', function (): void {
        $k = kelompokArtefakMenunggu();
        $review = app(SupervisorArtifactReview::class);

        expect(fn () => $review->returnForFix($k['p1'], $k['groupId'], tandaArtefak($k['groupId'], 'tolak'), ' '))->toThrow(RuleViolationException::class)
            ->and(fn () => $review->returnForFix($k['p1'], $k['groupId'], tandaArtefak($k['groupId']), 'Catatan'))->toThrow(RuleViolationException::class)
            ->and(fn () => $review->approve($k['p1'], $k['groupId'], tandaArtefak($k['groupId'], 'tolak')))->toThrow(RuleViolationException::class)
            ->and(fn () => $review->approve($k['p1'], $k['groupId'], []))->toThrow(RuleViolationException::class);

        expect($review->pendingCountFor($k['p1']))->toBe(1);
    });
});

describe('lencana dan simulasi browser', function (): void {
    it('menghitung antrean artefak pada lencana menu Persetujuan', function (): void {
        $k = kelompokArtefakMenunggu();

        expect(app(MenuBadgeCounter::class)->counts($k['p1'], 'dosen')['persetujuan'] ?? 0)->toBe(1)
            ->and(app(MenuBadgeCounter::class)->counts($k['p2'], 'dosen')['persetujuan'] ?? 0)->toBe(0);
    });

    it('menyediakan ?simulasi=artefak, artefak-detail, artefak-setuju, dan artefak-kembalikan', function (): void {
        $k = KelulusanKelompok::buat();
        terbitkanKelompokArtefak($k);
        $this->actingAs(User::query()->findOrFail($k['lecturers']['supervisor_1']));
        $url = fn (string $s): string => route('m2.submissions.approvals', ['simulasi' => $s]);

        $this->get($url('artefak'))->assertOk()
            ->assertSee('Artefak Akhir (1)')
            ->assertSee('TAIF-1')
            ->assertSee(JUDUL_ARTEFAK_UJI)
            ->assertSee('Pratinjau')
            ->assertSee('Belum ada riwayat.');

        $this->get($url('artefak-detail'))->assertOk()
            ->assertSee('Menunggu Anda')
            ->assertSee('Buka dan tandai setiap berkas (0/6).');

        $this->get($url('artefak-setuju'))->assertOk()
            ->assertSee('Semua berkas sudah diperiksa.')
            ->assertSee('Setujui artefak akhir?')
            ->assertSee('Ya, kirim');

        $this->get($url('artefak-kembalikan'))->assertOk()
            ->assertSee('1 berkas ditandai tidak setuju. Catatan wajib diisi saat mengembalikan.')
            ->assertSee('Kembalikan artefak?')
            ->assertSee('Berkas ditandai tidak setuju:')
            ->assertSee(SupervisorApprovalPage::ARTIFACT_SAMPLE_NOTE);

        // Simulasi diulang tetap menyisakan satu kiriman (riwayat kosong).
        expect(app(SupervisorArtifactReview::class)->pendingCountFor(auth()->user()))->toBe(1)
            ->and(FinalArtifact::query()->where('ta_group_id', $k['groupId'])->count())->toBe(6);
    });
});
