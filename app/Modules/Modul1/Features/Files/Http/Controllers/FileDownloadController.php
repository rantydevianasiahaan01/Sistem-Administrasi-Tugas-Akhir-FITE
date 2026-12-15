<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Files\Http\Controllers;

use App\Contracts\Modul1\Common\NotAuthorizedException;
use App\Contracts\Modul1\Files\FileAction;
use App\Modules\Modul1\Features\Files\Models\StoredFile;
use App\Modules\Modul1\Features\Files\Services\DatabaseFileAccessService;
use App\Modules\Modul1\Features\Files\Services\FileDisk;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Unduh/pratinjau lewat signed URL (FR-M00-05 AC4, FR-M05-06; BR-42).
 * Middleware: stack WEB + `auth` + `signed` (signature salah/kedaluwarsa = 403).
 * Hak akses diperiksa ULANG untuk pengguna yang membuka URL, jadi URL yang bocor
 * tidak bisa dipakai akun lain. Checksum SHA-256 dicek sebelum berkas dikirim (AS-05).
 */
final class FileDownloadController
{
    /** Tipe berkas yang aman ditampilkan langsung (X-Content-Type-Options: nosniff tetap dikirim). */
    public const INLINE_TYPES = ['application/pdf', 'image/png', 'image/jpeg'];

    public function __construct(
        private readonly DatabaseFileAccessService $access,
        private readonly FileDisk $disk,
    ) {}

    public function download(Request $request, int $file): StreamedResponse
    {
        try {
            $row = $this->access->authorize($file, (int) $request->user()->id, FileAction::Download);
        } catch (NotAuthorizedException) {
            abort(403, 'Anda tidak berhak mengunduh file ini.');
        }

        return $this->send($row, 'attachment');
    }

    /** PDF ditampilkan inline; format lain tetap diunduh. */
    public function preview(Request $request, int $file): StreamedResponse
    {
        try {
            $row = $this->access->authorize($file, (int) $request->user()->id, FileAction::View);
        } catch (NotAuthorizedException) {
            abort(403, 'Anda tidak berhak membuka file ini.');
        }

        // PDF dan gambar ditampilkan di browser (jendela pratinjau), bukan diunduh. Tipe lain tetap diunduh.
        return $this->send($row, in_array($row->mime_type, self::INLINE_TYPES, true) ? 'inline' : 'attachment');
    }

    private function send(StoredFile $row, string $disposition): StreamedResponse
    {
        abort_unless($this->disk->exists($row), 404, 'Berkas tidak ditemukan di penyimpanan.');

        if (! $this->disk->intact($row)) {
            Log::error('modul1.files: checksum tidak cocok', ['file_id' => $row->id]);
            abort(409, 'Berkas rusak (checksum tidak cocok). Hubungi Koordinator atau BAAF.');
        }

        $fallback = (string) preg_replace('/[^A-Za-z0-9._-]/', '_', $row->stored_name);

        return $this->disk->filesystem()->response($row->path, $row->stored_name, [
            'Content-Type' => $row->mime_type,
            'Content-Disposition' => HeaderUtils::makeDisposition($disposition, $row->stored_name, $fallback),
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ], $disposition);
    }
}
