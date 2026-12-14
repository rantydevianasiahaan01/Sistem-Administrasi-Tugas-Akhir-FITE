<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Graduation\Livewire;

use App\Contracts\Modul1\Common\ContractException;
use App\Contracts\Modul1\Files\FileAccessService;
use App\Contracts\Modul1\Groups\GroupSummary;
use App\Models\User;
use App\Modules\Modul2\Features\Graduation\Models\GraduationLetter;
use App\Modules\Modul2\Features\Graduation\Services\ArtifactSamples;
use App\Modules\Modul2\Features\Graduation\Services\GraduationOverview;
use App\Modules\Modul2\Features\Graduation\Services\StudentGroupResolver;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * F11.3–F11.5: Kelulusan & Surat mahasiswa. Figma M11: "Menu terkunci" sampai BAAF menerbitkan surat; setelahnya
 * banner status yudisium, kartu STMS (nomor, kode verifikasi, Lihat PDF), kartu SKL, dan kartu Arsip & repositori.
 *
 * ?simulasi=terkunci|stms-terbit|lulus-lengkap (hanya local/testing) menampilkan keadaan contoh tanpa basis data.
 */
final class StudentGraduationPage extends Component
{
    public const SIMULATIONS = ['terkunci', 'stms-terbit', 'lulus-lengkap'];

    #[Url(as: 'simulasi', except: '')]
    public string $simulasi = '';

    public ?string $pesan = null;

    public function mount(): void
    {
        $this->group();

        if (! $this->simulating()) {
            $this->simulasi = '';
        }
    }

    /** Buka PDF surat (STMS/SKL) milik mahasiswa lewat URL bertanda tangan Modul 1 (F00.8). */
    public function lihatPdf(string $type, GraduationOverview $overview, FileAccessService $files): void
    {
        abort_unless(in_array($type, [GraduationLetter::TYPE_STMS, GraduationLetter::TYPE_SKL], true), 404);
        $this->pesan = null;

        if ($this->simulating()) {
            $this->pesan = 'Mode simulasi: PDF contoh tidak tersedia.';

            return;
        }

        $this->group();
        $fileId = $overview->letterFileId((int) auth()->id(), $type) ?? abort(404, 'Surat belum terbit.');

        try {
            $this->redirect($files->previewUrl($fileId, (int) auth()->id())->url);
        } catch (ContractException $e) {
            $this->pesan = 'PDF surat tidak dapat dibuka: '.$e->getMessage();
        }
    }

    public function render(GraduationOverview $overview): View
    {
        $group = $this->group();
        $data = $this->simulating() ? $this->simulation($group) : $overview->forStudent((int) auth()->id(), $group->id);

        return view('modul2-graduation::livewire.student-graduation-page', $data);
    }

    /** @return array<string, mixed> */
    private function simulation(GroupSummary $group): array
    {
        $issued = CarbonImmutable::create(2027, 7, 12);
        $stms = ['number' => '112/STMS/FITE/VII/2027', 'code' => 'SITA-STMS-91654E', 'issuedOn' => $issued, 'fileId' => 0, 'yudisiumReady' => false];
        $skl = ['number' => '087/SKL/S1IF/VIII/2027', 'code' => 'SITA-SKL-3F8A21', 'issuedOn' => $issued->addDays(20), 'fileId' => 0, 'yudisiumReady' => true];

        return match ($this->simulasi) {
            'terkunci' => ['locked' => true, 'stms' => null, 'skl' => null, 'yudisiumReady' => false, 'archive' => ['archivedAt' => null, 'published' => false]],
            'lulus-lengkap' => ['locked' => false, 'stms' => $stms, 'skl' => $skl, 'yudisiumReady' => true, 'archive' => ['archivedAt' => $issued->addDays(22), 'published' => true]],
            default => ['locked' => false, 'stms' => $stms, 'skl' => null, 'yudisiumReady' => false, 'archive' => ['archivedAt' => null, 'published' => false]],
        };
    }

    private function simulating(): bool
    {
        return in_array($this->simulasi, self::SIMULATIONS, true) && ArtifactSamples::allowed();
    }

    /** Hanya mahasiswa anggota kelompok; diperiksa ulang setiap aksi. */
    private function group(): GroupSummary
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        return app(StudentGroupResolver::class)->for($user) ?? abort(403, 'Halaman ini untuk mahasiswa anggota kelompok TA.');
    }
}
