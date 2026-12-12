<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Assessment\Services;

use App\Contracts\Modul1\Common\Reason;
use App\Contracts\Modul1\Common\RuleViolationException;
use App\Modules\Modul2\Features\Assessment\Data\ScoreLockRecord;
use App\Modules\Modul2\Features\Assessment\Data\ScoreLockStatus;
use App\Modules\Modul2\Features\Assessment\Data\ScoreUnlockRecord;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Validation\ValidationException;

/**
 * F08.9: nilai terkunci begitu dikirim penilai; hanya Koordinator TA yang dapat membuka
 * kunci, wajib dengan alasan yang tercatat di riwayat (BR-14). Tanpa hash (spesifikasi v2.0).
 *
 * Logika murni tanpa database; dipakai untuk lembar nilai score_sheets (F08.4, F08.7, F08.8).
 * Otorisasi "hanya Koordinator TA" (AC-F08.9-05) dipasang di Policy setelah tabel Modul 2
 * dan GroupAccessGate nyata tersedia.
 */
final class ScoreLockService
{
    /**
     * Kunci nilai saat dikirim penilai (draft/unlocked → locked).
     *
     * @throws RuleViolationException 409 bila nilai sudah terkunci
     */
    public function lock(
        ScoreLockStatus $currentStatus,
        int $actorId,
        ?DateTimeImmutable $at = null,
    ): ScoreLockRecord {
        if ($currentStatus->isLocked()) {
            throw RuleViolationException::because([
                new Reason('score_already_locked', 'Nilai sudah terkunci dan tidak dapat dikirim ulang sebelum dibuka kembali.'),
            ]);
        }

        $timestamp = $at ?? $this->now();

        return new ScoreLockRecord(
            from: $currentStatus,
            to: ScoreLockStatus::Locked,
            lockedAt: $timestamp,
            actorId: $actorId,
            historyEntry: $this->buildHistoryEntry($timestamp, $actorId, 'lock', null, $currentStatus, ScoreLockStatus::Locked),
        );
    }

    /**
     * Pastikan nilai masih boleh diubah penilai (belum terkunci).
     *
     * @throws RuleViolationException 409 bila nilai sedang terkunci
     */
    public function assertEditable(ScoreLockStatus $currentStatus): void
    {
        if ($currentStatus->isLocked()) {
            throw RuleViolationException::because([
                new Reason('score_locked', 'Nilai sudah terkunci dan tidak dapat diubah sebelum dibuka kembali oleh Koordinator TA.'),
            ]);
        }
    }

    /**
     * Buka kunci nilai (locked → unlocked) dengan alasan wajib.
     *
     * @throws ValidationException 422 bila alasan pembukaan kunci kosong
     * @throws RuleViolationException 409 bila nilai tidak dalam status terkunci
     */
    public function unlock(
        ScoreLockStatus $currentStatus,
        ?string $reason,
        int $actorId,
        ?DateTimeImmutable $at = null,
    ): ScoreUnlockRecord {
        $reason = trim((string) $reason);

        if ($reason === '') {
            throw ValidationException::withMessages([
                'reason' => 'Alasan pembukaan kunci nilai wajib diisi.',
            ]);
        }

        if (! $currentStatus->isLocked()) {
            throw RuleViolationException::because([
                new Reason('score_not_locked', "Nilai berstatus {$currentStatus->label()} tidak dapat dibuka kuncinya."),
            ]);
        }

        $timestamp = $at ?? $this->now();

        return new ScoreUnlockRecord(
            from: $currentStatus,
            to: ScoreLockStatus::Unlocked,
            reason: $reason,
            unlockedAt: $timestamp,
            actorId: $actorId,
            historyEntry: $this->buildHistoryEntry($timestamp, $actorId, 'unlock', $reason, $currentStatus, ScoreLockStatus::Unlocked),
        );
    }

    private function now(): DateTimeImmutable
    {
        return new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta'));
    }

    /**
     * Entri sesuai kolom score_sheets.decision_history di ERD Modul 2 v2.0:
     * [{at, by, action, note, from, to}].
     *
     * @return array<string, mixed>
     */
    private function buildHistoryEntry(
        DateTimeImmutable $at,
        int $by,
        string $action,
        ?string $note,
        ScoreLockStatus $from,
        ScoreLockStatus $to,
    ): array {
        return [
            'at' => $at->format(DateTimeImmutable::ATOM),
            'by' => $by,
            'action' => $action,
            'note' => $note,
            'from' => $from->value,
            'to' => $to->value,
        ];
    }
}
