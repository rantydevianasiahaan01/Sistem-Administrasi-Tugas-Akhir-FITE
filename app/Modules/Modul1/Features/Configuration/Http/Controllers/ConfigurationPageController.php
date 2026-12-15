<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Configuration\Http\Controllers;

use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Contracts\Modul1\Groups\GroupRole;
use App\Contracts\Modul1\Groups\GroupSummary;
use App\Contracts\Modul1\MasterData\PeriodReader;
use App\Modules\Modul1\Contracts\Workspace\RoomActor;
use App\Modules\Modul1\Features\Configuration\Services\ConfigurationScope;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Halaman web Configuration (Route API §5 "Halaman web M01", §8 "Halaman web M04").
 * Pintu masuk menu (`/konfigurasi/dokumen-wajib`, `/konfigurasi/template-form`) mengarahkan
 * Koordinator ke prodi dan periode aktifnya.
 */
final class ConfigurationPageController
{
    public function __construct(
        private readonly ConfigurationScope $scope,
        private readonly PeriodReader $periods,
        private readonly GroupAccessGate $gate,
    ) {}

    public function requiredDocumentsHome(Request $request): RedirectResponse
    {
        return $this->toActive($request, 'm1.config.required-documents');
    }

    public function formTemplatesHome(Request $request): RedirectResponse
    {
        return $this->toActive($request, 'm1.config.form-templates');
    }

    /** /konfigurasi/{studyProgram}/{period}/dokumen-wajib (FR-M01-04). */
    public function requiredDocuments(Request $request, int $studyProgram, int $period): View
    {
        $this->scope->authorizeView($request->user(), $studyProgram);
        $this->scope->period($studyProgram, $period);

        return view('modul1-configuration::pages.required-documents', ['studyProgram' => $studyProgram, 'period' => $period]);
    }

    /** /konfigurasi/{studyProgram}/{period}/template-form (FR-M04-10 AC2–AC3). */
    public function formTemplates(Request $request, int $studyProgram, int $period): View
    {
        $this->scope->authorizeView($request->user(), $studyProgram);
        $this->scope->period($studyProgram, $period);

        return view('modul1-configuration::pages.form-templates', ['studyProgram' => $studyProgram, 'period' => $period]);
    }

    /** /kelompok/{group}/template (FR-M04-10 AC1): anggota dan pembimbing kelompok (+ Koordinator prodi). */
    public function groupTemplates(Request $request, GroupSummary $group): View
    {
        $roles = $this->gate->rolesIn($group->id, (int) $request->user()->id);
        $allowed = [GroupRole::Member, GroupRole::PrimarySupervisor, GroupRole::SecondarySupervisor, GroupRole::Coordinator];
        abort_if(array_intersect(array_map(fn ($r) => $r->value, $roles), array_map(fn ($r) => $r->value, $allowed)) === [], 403, 'Anda tidak terdaftar di kelompok ini.');

        return view('modul1-configuration::pages.group-templates', [
            'group' => $group,
            'actor' => RoomActor::of($this->gate, $group, $request->user()),
        ]);
    }

    private function toActive(Request $request, string $route): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->isCoordinator() && $user->study_program_id !== null, 403, 'Halaman ini untuk Koordinator TA.');
        $period = $this->periods->activePeriod($user->study_program_id);
        abort_if($period === null, 404, 'Prodi Anda belum punya periode aktif. Aktifkan periode di Master Data.');

        return redirect()->route($route, ['studyProgram' => $user->study_program_id, 'period' => $period->id]);
    }
}
