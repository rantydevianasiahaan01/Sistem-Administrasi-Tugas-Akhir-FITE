<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Graduation\Data;

use App\Modules\Modul2\Features\Graduation\Models\GraduationLetter;
use DateTimeImmutable;

/**
 * Satu kelompok pada halaman Penerbitan Surat BAAF: baris antrean/riwayat sekaligus isi tampilan "Pratinjau".
 *
 * Syarat penerbitan (BR-13, BR-14):
 *  1. resultOk   : hasil Sidang TA-II minimal Lulus Dengan Perbaikan dan revisinya disetujui → STMS boleh diunggah/dikirim
 *  2. artifactsOk: seluruh artefak akhir diterima BAAF
 *  3. gradesOk   : nilai akhir tiap anggota sudah dipublikasikan dan tiap fase minimal BC (BR-21)
 * SKL hanya boleh diunggah/dikirim bila ketiga syarat terpenuhi.
 */
final readonly class LetterGroup
{
    /**
     * @param  list<array{id: int, name: string, nim: string, classLabel: string, initials: string}>  $members
     * @param  list<string>  $memberNames
     * @param  list<array{name: string, label: string}>  $results
     * @param  list<LetterRow>  $stms
     * @param  list<LetterRow>  $skl
     */
    public function __construct(
        public int $groupId,
        public string $groupCode,
        public string $studyProgramCode,
        public string $title,
        public string $field,
        public array $members,
        public array $memberNames,
        public string $primarySupervisor,
        public ?string $secondarySupervisor,
        public array $results,
        public bool $resultOk,
        public bool $artifactsOk,
        public bool $gradesOk,
        public array $stms,
        public array $skl,
        public ?DateTimeImmutable $completedAt,
    ) {}

    /** @return list<LetterRow> */
    public function rows(string $type): array
    {
        return $type === GraduationLetter::TYPE_SKL ? $this->skl : $this->stms;
    }

    public function row(string $type, int $studentId): ?LetterRow
    {
        foreach ($this->rows($type) as $row) {
            if ($row->studentId === $studentId) {
                return $row;
            }
        }

        return null;
    }

    public function sentCount(string $type): int
    {
        return count(array_filter($this->rows($type), static fn (LetterRow $r): bool => $r->state === LetterRow::SENT));
    }

    public function allSent(string $type): bool
    {
        return $this->rows($type) !== [] && $this->sentCount($type) === count($this->rows($type));
    }

    /** Semua STMS dan SKL anggota terkirim: kelompok siap yudisium. */
    public function complete(): bool
    {
        return $this->allSent(GraduationLetter::TYPE_STMS) && $this->allSent(GraduationLetter::TYPE_SKL);
    }

    public function allows(string $type): bool
    {
        return $type === GraduationLetter::TYPE_SKL ? $this->resultOk && $this->artifactsOk && $this->gradesOk : $this->resultOk;
    }

    /** Jenis surat yang masih punya baris belum terkirim (lencana menu Penerbitan Surat). */
    public function pendingTypes(): int
    {
        return ($this->allSent(GraduationLetter::TYPE_STMS) ? 0 : 1) + ($this->allSent(GraduationLetter::TYPE_SKL) ? 0 : 1);
    }

    /** Kolom "Status surat" antrean. */
    public function statusLabel(): string
    {
        $rows = [...$this->stms, ...$this->skl];
        $sent = count(array_filter($rows, static fn (LetterRow $r): bool => $r->state === LetterRow::SENT));
        $drafts = count(array_filter($rows, static fn (LetterRow $r): bool => $r->state === LetterRow::DRAFT));

        return match (true) {
            $sent > 0 => 'Sebagian terkirim',
            $drafts > 0 => 'Siap dikirim',
            default => 'Belum diunggah',
        };
    }
}
