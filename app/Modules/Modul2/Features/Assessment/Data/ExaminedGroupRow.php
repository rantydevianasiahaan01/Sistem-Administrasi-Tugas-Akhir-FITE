<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Assessment\Data;

/**
 * Satu baris kelompok pada tabel halaman "Anak Penguji" (Modul 2 — F08.1 / F12.2).
 */
final readonly class ExaminedGroupRow
{
    /**
     * @param  list<string>  $memberNames
     */
    public function __construct(
        public int $groupId,
        public string $groupCode,
        public string $title,
        public array $memberNames,
        public string $roleKey,
        public string $roleLabel,
        public string $scheduleText,
        public string $stageStatusText,
        public ?string $roomUrl = null,
        public bool $isSample = false,
    ) {}

    public function membersJoined(): string
    {
        return $this->memberNames !== [] ? implode(', ', $this->memberNames) : '—';
    }
}
