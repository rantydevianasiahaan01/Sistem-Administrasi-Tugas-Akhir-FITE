<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Files\Livewire;

use App\Contracts\Modul1\Common\ContractException;
use App\Contracts\Modul1\Files\FileAccessService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * Tombol unduh/pratinjau satu file (FR-M00-05, FR-M05-06) untuk dipakai view fitur lain:
 *   <livewire:modul1-files::file-link :file-id="$fileId" />
 *   <livewire:modul1-files::file-link :file-id="$fileId" label="Lihat bukti" :preview="true" />
 * URL bertanda tangan baru dibuat saat tombol diklik (berlaku 5 menit, BR-42).
 */
final class FileLink extends Component
{
    public int $fileId;

    public string $label = 'Unduh';

    public bool $preview = false;

    public ?string $problem = null;

    public function open(FileAccessService $files): void
    {
        $this->problem = null;
        try {
            $signed = $this->preview
                ? $files->previewUrl($this->fileId, (int) Auth::id())
                : $files->downloadUrl($this->fileId, (int) Auth::id());
            $this->redirect($signed->url);
        } catch (ContractException $e) {
            $this->problem = $e->httpStatus() === 404 ? 'File tidak ditemukan.' : 'Anda tidak berhak membuka file ini.';
        }
    }

    public function render(): View
    {
        return view('modul1-files::livewire.file-link');
    }
}
