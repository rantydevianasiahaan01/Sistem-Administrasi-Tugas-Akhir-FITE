<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\UserManagement\Livewire;

use App\Models\User;
use App\Modules\Modul1\Features\UserManagement\Models\UserImport;
use App\Modules\Modul1\Features\UserManagement\Services\UserImportService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * Tab "Impor akun dari Excel" di /kelola/akun (FR-M00-03 AC1–AC2, AC5).
 * Berkas diproses di antrean (ProcessUserImport); daftar kata sandi awal hanya bisa
 * diunduh sekali oleh BAAF pengimpor (R9, unduhan lewat route m1.akun.import-credentials).
 */
final class ImportAccounts extends Component
{
    use WithFileUploads;

    /** @var TemporaryUploadedFile|null */
    public $file = null;

    public ?string $notice = null;

    public function mount(): void
    {
        Gate::authorize('import', User::class);
    }

    public function upload(UserImportService $imports): void
    {
        Gate::authorize('import', User::class);
        $this->notice = null;

        // Sama dengan StoreUserImportRequest (API).
        $this->validate([
            'file' => ['required', 'file', 'max:5120', 'extensions:xlsx,csv'],
        ], [
            'file.required' => 'Pilih berkas .xlsx atau .csv.',
            'file.max' => 'Ukuran berkas maksimal 5 MB.',
            'file.extensions' => 'Format berkas harus .xlsx atau .csv.',
        ]);

        /** @var UploadedFile $file */
        $file = $this->file;
        $import = $imports->start($file, $this->actor());

        $this->reset('file');
        $this->notice = "Berkas {$import->file_name} diterima dan sedang diproses. Hasilnya muncul di tabel di bawah.";
    }

    public function render(): View
    {
        $imports = UserImport::query()
            ->where('imported_by', Auth::id())
            ->orderByDesc('id')
            ->limit(10)
            ->get();

        return view('modul1-user-management::livewire.import-accounts', [
            'imports' => $imports,
            'pending' => $imports->contains(fn (UserImport $i) => ! in_array($i->status, ['done', 'failed'], true)),
        ]);
    }

    private function actor(): User
    {
        /** @var User $actor */
        $actor = Auth::user();

        return $actor;
    }
}
