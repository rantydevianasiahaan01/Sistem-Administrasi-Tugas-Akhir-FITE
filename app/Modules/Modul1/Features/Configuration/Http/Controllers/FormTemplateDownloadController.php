<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Configuration\Http\Controllers;

use App\Contracts\Modul1\Files\FileAccessService;
use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Contracts\Modul1\MasterData\PeriodReader;
use App\Modules\Modul1\Features\Configuration\Models\FormTemplate;
use App\Modules\Modul1\Features\Configuration\Services\FormTemplateService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * GET /template-form/{jenis}/unduh (masukan 8 Des 2026): mahasiswa mengunduh template form, mengisinya di komputer
 * masing-masing, lalu mengunggahnya kembali (MoM, LA, lembar bimbingan, SPM Seminar Proposal).
 *
 *  - Template aktif prodi-periode (diunggah Koordinator TA) → diarahkan ke URL unduh bertanda tangan (Files, 5 menit).
 *  - Belum ada template prodi, atau ?bawaan=1 → template bawaan sistem (resources/templates/form/{jenis}.docx).
 *
 * Prodi-periode diambil dari ?kelompok={id} (hak lihat kelompok diperiksa) atau dari prodi & periode aktif pengguna.
 */
final class FormTemplateDownloadController
{
    /**
     * Nama berkas unduhan template bawaan. MoM, LA, dan SPM Sempro memakai template resmi TA 2026/2027
     * (diserahkan 9 Des 2026); lembar bimbingan masih template buatan sistem.
     */
    public const NAMA_BAWAAN = [
        'mom' => 'Template-MoM-TA-2026.docx',
        'la' => 'Template-LA-TAIF-2026-2027.docx',
        'lembar_bimbingan' => 'Template-Lembar-Bimbingan-TA.docx',
        'spm_sempro' => 'Surat-Pernyataan-Siap-Maju-SEMPRO-2026-2027.docx',
    ];

    public function __construct(
        private readonly FormTemplateService $templates,
        private readonly FileAccessService $files,
        private readonly PeriodReader $periods,
        private readonly GroupAccessGate $gate,
    ) {}

    public function __invoke(Request $request, string $jenis): RedirectResponse|BinaryFileResponse
    {
        abort_unless(array_key_exists($jenis, FormTemplate::TYPES), 404);
        $user = $request->user();

        if (! $request->boolean('bawaan')) {
            [$programId, $periodId] = $this->prodiPeriode($request);
            if ($programId !== null && $periodId !== null) {
                $aktif = $this->templates->active($programId, $periodId)[$jenis] ?? null;
                if ($aktif !== null && $this->templates->canDownload($user, $aktif)) {
                    return redirect()->away($this->files->downloadUrl($aktif->file_id, (int) $user->id)->url);
                }
            }
        }

        return response()->download(self::berkasBawaan($jenis), self::NAMA_BAWAAN[$jenis], [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ]);
    }

    public static function berkasBawaan(string $jenis): string
    {
        return resource_path("templates/form/{$jenis}.docx");
    }

    /** @return array{0: ?int, 1: ?int} */
    private function prodiPeriode(Request $request): array
    {
        $user = $request->user();
        $groupId = $request->integer('kelompok');
        if ($groupId > 0) {
            abort_if($this->gate->rolesIn($groupId, (int) $user->id) === [] && ! $user->isBaaf()
                && ! $user->isCoordinatorOf($this->gate->summary($groupId)->studyProgramId), 403);
            $group = $this->gate->summary($groupId);

            return [$group->studyProgramId, $group->periodId];
        }
        if ($user->study_program_id === null) {
            return [null, null];
        }

        return [(int) $user->study_program_id, $this->periods->activePeriod((int) $user->study_program_id)?->id];
    }
}
