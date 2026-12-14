<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Graduation\Services;

use App\Modules\Modul2\Features\Graduation\Models\GraduationLetter;
use App\Modules\Modul2\Features\Graduation\Models\RepositoryEntry;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Data halaman Kelulusan & Surat mahasiswa (F11.3, F11.4, F11.5).
 *
 * - STMS: graduation_letters type 'stms' (tanda tangan digital BAAF).
 * - SKL: graduation_letters type 'skl' (tanda tangan basah/resmi Prodi, pindaian diunggah BAAF); is_yudisium_ready = siap yudisium.
 * - Kode verifikasi surat diturunkan dari checksum SHA-256 berkas PDF-nya: SITA-STMS-91654E.
 * - Arsip & repositori: repository_entries kelompok (baris ada = judul & abstrak diarsipkan; is_published = tayang).
 * Menu terkunci selama belum ada surat yang terbit untuk mahasiswa.
 */
final class GraduationOverview
{
    /**
     * @return array{locked: bool, stms: ?array<string, mixed>, skl: ?array<string, mixed>, yudisiumReady: bool, archive: array<string, mixed>}
     */
    public function forStudent(int $studentId, int $groupId): array
    {
        $letters = DB::table('graduation_letters as g')->leftJoin('files as f', 'f.id', '=', 'g.file_id')
            ->where('g.student_id', $studentId)
            ->get(['g.type', 'g.letter_number', 'g.file_id', 'g.issued_on', 'g.is_yudisium_ready', 'f.checksum_sha256'])
            ->keyBy('type');

        $stms = $this->letter($letters->get(GraduationLetter::TYPE_STMS));
        $skl = $this->letter($letters->get(GraduationLetter::TYPE_SKL));
        $entry = RepositoryEntry::query()->where('ta_group_id', $groupId)->first();

        return [
            'locked' => $stms === null && $skl === null,
            'stms' => $stms,
            'skl' => $skl,
            'yudisiumReady' => (bool) ($skl['yudisiumReady'] ?? false),
            'archive' => [
                'archivedAt' => $entry?->created_at === null ? null : CarbonImmutable::instance($entry->created_at),
                'published' => (bool) $entry?->is_published,
            ],
        ];
    }

    /** Mahasiswa sudah punya minimal satu surat (lencana gembok menu "Kelulusan & Surat"). */
    public function hasLetter(int $studentId): bool
    {
        return DB::table('graduation_letters')->where('student_id', $studentId)->exists();
    }

    /** file_id surat milik mahasiswa menurut jenisnya; null bila belum terbit. */
    public function letterFileId(int $studentId, string $type): ?int
    {
        $id = DB::table('graduation_letters')->where('student_id', $studentId)->where('type', $type)->value('file_id');

        return $id === null ? null : (int) $id;
    }

    public static function verificationCode(string $type, string $checksum): string
    {
        return 'SITA-'.strtoupper($type).'-'.strtoupper(substr($checksum, 0, 6));
    }

    /** @return array<string, mixed>|null */
    private function letter(?object $row): ?array
    {
        if ($row === null) {
            return null;
        }

        return [
            'number' => (string) $row->letter_number,
            'code' => self::verificationCode((string) $row->type, (string) $row->checksum_sha256),
            'issuedOn' => CarbonImmutable::parse($row->issued_on),
            'fileId' => (int) $row->file_id,
            'yudisiumReady' => (bool) $row->is_yudisium_ready,
        ];
    }
}
