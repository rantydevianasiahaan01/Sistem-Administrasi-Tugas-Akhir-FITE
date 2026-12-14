<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Assessment\Services;

use App\Contracts\Modul1\Common\Reason;
use App\Contracts\Modul1\Common\RuleViolationException;
use Illuminate\Validation\ValidationException;

/**
 * F08.10: aturan tautan rekaman sidang daring yang disimpan BAAF.
 * Tautan Zoom sendiri ditetapkan dan diperbarui BAAF pada "Ruang & Tautan Zoom" (F07.2), bukan di sini.
 * Kelas ini tidak menyentuh database; penyimpanan dilakukan OnlineSessionWorkspace.
 */
final class OnlineSessionService
{
    public const MAX_LENGTH = 500;

    /**
     * Periksa tautan rekaman dan kembalikan nilai yang siap disimpan (null = rekaman dikosongkan).
     *
     * @param  bool  $hasMeetingLink  jadwal memiliki tautan Zoom dari penjadwalan (F07.2)
     * @param  bool  $examHeld  tanggal pelaksanaan sudah tiba atau lewat
     *
     * @throws RuleViolationException 409 bila jadwal tidak memiliki tautan Zoom (tidak dilaksanakan daring)
     * @throws ValidationException 422 bila tautan tidak valid, terlalu panjang, atau diisi sebelum sidang dilaksanakan
     */
    public function prepareRecording(bool $hasMeetingLink, bool $examHeld, ?string $recordingUrl): ?string
    {
        if (! $hasMeetingLink) {
            throw RuleViolationException::because([new Reason('schedule_not_online', 'Jadwal ini tidak memiliki tautan Zoom, sehingga tidak ada rekaman sidang daring.')]);
        }

        $recording = trim((string) $recordingUrl);

        if ($recording === '') {
            return null;
        }

        $message = match (true) {
            mb_strlen($recording) > self::MAX_LENGTH => 'Tautan rekaman maksimal '.self::MAX_LENGTH.' karakter.',
            ! $this->isValidUrl($recording) => 'Tautan rekaman tidak valid. Gunakan alamat lengkap yang diawali https://.',
            ! $examHeld => 'Tautan rekaman baru dapat disimpan setelah sidang dilaksanakan.',
            default => null,
        };

        if ($message !== null) {
            throw ValidationException::withMessages(['recording_url' => [$message]]);
        }

        return $recording;
    }

    /** URL http/https lengkap dengan nama host dan tanpa spasi. */
    private function isValidUrl(string $url): bool
    {
        $parts = parse_url($url);

        return preg_match('/\s/', $url) !== 1
            && filter_var($url, FILTER_VALIDATE_URL) !== false
            && is_array($parts)
            && in_array(strtolower((string) ($parts['scheme'] ?? '')), ['http', 'https'], true)
            && str_contains((string) ($parts['host'] ?? ''), '.');
    }
}
