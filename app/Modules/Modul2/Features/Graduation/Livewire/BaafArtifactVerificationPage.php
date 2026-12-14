<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Graduation\Livewire;

use App\Contracts\Modul1\Common\NotAuthorizedException;
use App\Contracts\Modul1\Common\ResourceNotFoundException;
use App\Contracts\Modul1\Common\RuleViolationException;
use App\Models\User;
use App\Modules\Modul2\Features\Graduation\Data\ArtifactReviewDecision;
use App\Modules\Modul2\Features\Graduation\Data\ArtifactVerificationItem;
use App\Modules\Modul2\Features\Graduation\Services\ArtifactSamples;
use App\Modules\Modul2\Features\Graduation\Services\BaafArtifactVerification;
use App\Modules\Modul2\Features\Graduation\Services\GraduationDemo;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Url;
use Livewire\Component;
use Throwable;

/**
 * Kelulusan › Verifikasi Artefak (BAAF, lintas seluruh prodi FITE): tab kegiatan asesmen, antrean dan riwayat
 * verifikasi artefak akhir, serta pemeriksaan berkas per kelompok (Terima | Tidak diterima).
 *
 * ?simulasi= (hanya local/testing): antrean | detail | terima | kembalikan.
 */
final class BaafArtifactVerificationPage extends Component
{
    public const SIMULATIONS = ['antrean', 'detail', 'terima', 'kembalikan'];

    /** Contoh catatan pada ?simulasi=kembalikan. */
    public const SAMPLE_NOTE = 'Laporan TA final belum memuat lembar pengesahan bertanda tangan Kaprodi.';

    #[Url(as: 'tab', except: '')]
    public string $tab = '';

    #[Url(as: 'kelompok', except: null)]
    public ?int $detailGroupId = null;

    #[Url(as: 'simulasi', except: '')]
    public string $simulasi = '';

    /** @var array<string, string> kunci berkas → terima|tolak */
    public array $tandaBerkas = [];

    public ?string $modalKeputusan = null;

    public string $catatanPengembalian = '';

    public ?string $tinjauRiwayatId = null;

    public ?string $pesanGalat = null;

    public ?string $pesanSukses = null;

    public function mount(): void
    {
        $user = $this->user();

        if ($this->simulasi !== '' && in_array($this->simulasi, self::SIMULATIONS, true) && ArtifactSamples::allowed()) {
            $this->simulate($user);
        }
        $this->simulasi = '';

        if (! array_key_exists($this->tab, BaafArtifactVerification::TABS)) {
            $this->tab = BaafArtifactVerification::ARTIFACT_TAB;
        }

        if ($this->detailGroupId !== null && $this->tab !== BaafArtifactVerification::ARTIFACT_TAB) {
            $this->detailGroupId = null;
        }
    }

    public function pilihTab(string $tab): void
    {
        if (! array_key_exists($tab, BaafArtifactVerification::TABS)) {
            return;
        }

        $this->tab = $tab;
        $this->kembaliKeDaftar();
        $this->pesanSukses = null;
    }

    public function bukaDetail(int $groupId): void
    {
        $this->user();
        $this->kembaliKeDaftar();
        $this->pesanSukses = null;
        $this->tinjauRiwayatId = null;
        $this->tab = BaafArtifactVerification::ARTIFACT_TAB;
        $this->detailGroupId = $groupId;
    }

    public function kembaliKeDaftar(): void
    {
        $this->detailGroupId = null;
        $this->tandaBerkas = [];
        $this->modalKeputusan = null;
        $this->catatanPengembalian = '';
        $this->pesanGalat = null;
        $this->resetValidation();
    }

    public function tandaiBerkas(string $fileKey, string $keputusan): void
    {
        if (! in_array($keputusan, [BaafArtifactVerification::MARK_ACCEPT, BaafArtifactVerification::MARK_REJECT], true)) {
            return;
        }

        $this->pesanGalat = null;
        $this->tandaBerkas[$fileKey] = $keputusan;
    }

    public function tandaiSemuaTerima(): void
    {
        $detail = $this->detail();
        if ($detail === null) {
            return;
        }

        $this->tandaBerkas = [];
        foreach ($detail->files as $file) {
            $this->tandaBerkas[$file->key] = BaafArtifactVerification::MARK_ACCEPT;
        }
        $this->pesanGalat = null;
    }

    public function bukaModalTerima(): void
    {
        $detail = $this->detail();
        if ($detail === null) {
            return;
        }

        foreach ($detail->files as $file) {
            if (($this->tandaBerkas[$file->key] ?? null) !== BaafArtifactVerification::MARK_ACCEPT) {
                return;
            }
        }

        $this->resetValidation();
        $this->modalKeputusan = 'terima';
    }

    public function bukaModalKembalikan(): void
    {
        $detail = $this->detail();
        if ($detail === null || ! in_array(BaafArtifactVerification::MARK_REJECT, $this->marksFor($detail), true)) {
            return;
        }

        $this->resetValidation();
        $this->modalKeputusan = 'kembalikan';
    }

    public function tutupModal(): void
    {
        $this->modalKeputusan = null;
        $this->resetValidation();
    }

    /** Modal "Terima artefak akhir?" › Ya, kirim. */
    public function konfirmasiTerima(BaafArtifactVerification $service): void
    {
        if ($this->detailGroupId === null) {
            return;
        }

        try {
            $service->accept($this->user(), $this->detailGroupId, $this->tandaBerkas);
        } catch (NotAuthorizedException $e) {
            abort(403, $e->getMessage());
        } catch (ResourceNotFoundException) {
            abort(404);
        } catch (RuleViolationException $e) {
            $this->pesanGalat = $e->reasons[0]->message ?? $e->getMessage();
            $this->modalKeputusan = null;

            return;
        }

        $this->kembaliKeDaftar();
        $this->pesanSukses = 'Artefak akhir diterima. Status artefak mahasiswa menjadi Diterima BAAF.';
    }

    /** Modal "Kembalikan artefak?" › Kembalikan (catatan wajib). */
    public function konfirmasiKembalikan(BaafArtifactVerification $service): void
    {
        if ($this->detailGroupId === null) {
            return;
        }

        if (trim($this->catatanPengembalian) === '') {
            $this->addError('catatanPengembalian', 'Catatan untuk mahasiswa wajib diisi.');

            return;
        }

        try {
            $service->returnForFix($this->user(), $this->detailGroupId, $this->tandaBerkas, $this->catatanPengembalian);
        } catch (NotAuthorizedException $e) {
            abort(403, $e->getMessage());
        } catch (ResourceNotFoundException) {
            abort(404);
        } catch (RuleViolationException $e) {
            $reason = $e->reasons[0] ?? null;
            if ($reason?->code === 'note_required') {
                $this->addError('catatanPengembalian', $reason->message);

                return;
            }
            $this->pesanGalat = $reason->message ?? $e->getMessage();
            $this->modalKeputusan = null;

            return;
        }

        $this->kembaliKeDaftar();
        $this->pesanSukses = 'Artefak dikembalikan ke mahasiswa untuk diperbaiki.';
    }

    public function bukaTinjau(string $decisionId, BaafArtifactVerification $service): void
    {
        if ($service->findDecision($this->user(), $decisionId) !== null) {
            $this->tinjauRiwayatId = $decisionId;
        }
    }

    public function tutupTinjau(): void
    {
        $this->tinjauRiwayatId = null;
    }

    public function render(BaafArtifactVerification $service): View
    {
        $user = $this->user();
        $isArtifactTab = $this->tab === BaafArtifactVerification::ARTIFACT_TAB;
        $pending = $service->pendingCount();

        $queue = [];
        $history = [];
        $detail = null;
        $tinjau = null;
        $viewUrls = [];

        if ($isArtifactTab) {
            if ($this->detailGroupId === null) {
                $queue = $service->queue($user);
                $history = $this->safeHistory($service, $user);
            } else {
                $detail = $this->detail();
            }

            if ($this->tinjauRiwayatId !== null) {
                $tinjau = $service->findDecision($user, $this->tinjauRiwayatId);
            }

            foreach ([...($detail?->files ?? []), ...($tinjau?->files ?? [])] as $file) {
                $viewUrls[$file->key] = $service->viewUrl($file, $user);
            }
        }

        return view('modul2-graduation::livewire.baaf-artifact-verification-page', [
            'tabs' => BaafArtifactVerification::TABS,
            'tabLabel' => BaafArtifactVerification::TABS[$this->tab] ?? 'Sidang TA-II',
            'tabCounts' => [BaafArtifactVerification::ARTIFACT_TAB => $pending],
            'queue' => $queue,
            'history' => $history,
            'detail' => $detail,
            'tinjau' => $tinjau,
            'viewUrls' => $viewUrls,
        ]);
    }

    private function detail(): ?ArtifactVerificationItem
    {
        if ($this->detailGroupId === null) {
            return null;
        }

        try {
            return app(BaafArtifactVerification::class)->detail($this->user(), $this->detailGroupId);
        } catch (ResourceNotFoundException) {
            abort(404);
        } catch (NotAuthorizedException $e) {
            abort(403, $e->getMessage());
        }
    }

    /** @return list<string> tanda berkas yang masih berlaku untuk kelompok ini */
    private function marksFor(ArtifactVerificationItem $detail): array
    {
        return array_values(array_map(fn ($file): string => $this->tandaBerkas[$file->key] ?? '', $detail->files));
    }

    /** @return list<ArtifactReviewDecision> */
    private function safeHistory(BaafArtifactVerification $service, User $user): array
    {
        try {
            return $service->history($user);
        } catch (Throwable $e) {
            report($e);

            return [];
        }
    }

    /** ?simulasi= (local/testing): siapkan kelompok contoh yang artefaknya menunggu verifikasi BAAF. */
    private function simulate(User $user): void
    {
        $demo = app(GraduationDemo::class);
        $group = $demo->group();
        if ($group === null) {
            return;
        }

        try {
            $demo->artifactsAwaitingBaaf($group);
        } catch (Throwable $e) {
            report($e);

            return;
        }

        $this->tab = BaafArtifactVerification::ARTIFACT_TAB;
        $this->detailGroupId = $this->simulasi === 'antrean' ? null : $group->id;
        $this->tandaBerkas = [];
        $this->modalKeputusan = null;
        $this->catatanPengembalian = '';

        if (! in_array($this->simulasi, ['terima', 'kembalikan'], true)) {
            return;
        }

        $files = app(BaafArtifactVerification::class)->detail($user, $group->id)?->files ?? [];
        foreach ($files as $i => $file) {
            $this->tandaBerkas[$file->key] = $this->simulasi === 'kembalikan' && $i === 0
                ? BaafArtifactVerification::MARK_REJECT
                : BaafArtifactVerification::MARK_ACCEPT;
        }

        $this->modalKeputusan = $this->simulasi;
        $this->catatanPengembalian = $this->simulasi === 'kembalikan' ? self::SAMPLE_NOTE : '';
    }

    private function user(): User
    {
        $user = Auth::user();

        try {
            app(BaafArtifactVerification::class)->authorize($user instanceof User ? $user : null);
        } catch (NotAuthorizedException $e) {
            abort(403, $e->getMessage());
        }

        return $user;
    }
}
