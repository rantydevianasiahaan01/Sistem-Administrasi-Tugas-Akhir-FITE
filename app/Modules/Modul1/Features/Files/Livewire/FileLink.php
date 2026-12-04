<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Files\Livewire;

use App\Contracts\Modul1\Common\ContractException;
use App\Contracts\Modul1\Files\FileAccessService;
use App\Modules\Modul1\Features\Files\Models\StoredFile;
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

    /** Jendela pratinjau (mode preview): URL bertanda tangan, jenis tampilan, nama berkas. */
    public ?string $previewUrl = null;

    public string $previewKind = '';

    public string $previewName = '';

    public ?string $downloadUrl = null;

    public function open(FileAccessService $files): void
    {
        $this->problem = null;
        try {
            if (! $this->preview) {
                $this->redirect($files->downloadUrl($this->fileId, (int) Auth::id())->url);

                return;
            }

            // Pratinjau tidak mengunduh: tampilkan di jendela pratinjau (PDF di iframe, gambar sebagai <img>).
            $this->previewUrl = $files->previewUrl($this->fileId, (int) Auth::id())->url;
            $row = StoredFile::query()->find($this->fileId);
            $mime = (string) ($row?->mime_type);
            $this->previewKind = match (true) {
                $mime === 'application/pdf' => 'pdf',
                str_starts_with($mime, 'image/') => 'image',
                default => 'other',
            };
            $this->previewName = (string) ($row?->stored_name ?? '');
            try {
                $this->downloadUrl = $files->downloadUrl($this->fileId, (int) Auth::id())->url;
            } catch (ContractException) {
                $this->downloadUrl = null; // boleh melihat tetapi tidak mengunduh
            }
        } catch (ContractException $e) {
            $this->problem = $e->httpStatus() === 404 ? 'File tidak ditemukan.' : 'Anda tidak berhak membuka file ini.';
        }
    }

    public function closePreview(): void
    {
        $this->reset(['previewUrl', 'previewKind', 'previewName', 'downloadUrl']);
    }

    public function render(): View
    {
        return view('modul1-files::livewire.file-link');
    }
}
