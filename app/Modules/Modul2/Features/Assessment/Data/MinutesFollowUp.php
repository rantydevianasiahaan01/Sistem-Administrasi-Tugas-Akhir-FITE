<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Assessment\Data;

/**
 * Tindak lanjut setelah seluruh dosen mengonfirmasi berita acara (AC-F08.6-05).
 */
enum MinutesFollowUp: string
{
    case CompleteStage = 'complete_stage';
    case OpenRevisions = 'open_revisions';
    case CloseSessionFailed = 'close_session_failed';

    public function label(): string
    {
        return match ($this) {
            self::CompleteStage => 'Selesaikan kegiatan',
            self::OpenRevisions => 'Buka revisi',
            self::CloseSessionFailed => 'Tutup sesi sebagai Gagal',
        };
    }
}
