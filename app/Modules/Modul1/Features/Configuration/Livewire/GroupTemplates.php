<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Configuration\Livewire;

use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Modules\Modul1\Features\Configuration\Services\FormTemplateService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * Halaman /kelompok/{group}/template (FR-M04-10 AC1, AC4): template aktif prodi dan periode
 * kelompok, tombol unduh (signed URL lewat Files). Hak buka halaman dicek ConfigurationPageController.
 */
final class GroupTemplates extends Component
{
    public int $groupId;

    public function render(GroupAccessGate $gate, FormTemplateService $templates): View
    {
        $group = $gate->summary($this->groupId);

        return view('modul1-configuration::livewire.group-templates', [
            'group' => $group,
            'catalog' => $templates->catalog($group->studyProgramId, $group->periodId, Auth::user()),
        ]);
    }
}
