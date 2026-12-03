<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Assessment\Services;

use App\Contracts\Modul1\Common\Reason;
use App\Contracts\Modul1\Common\RuleViolationException;
use App\Modules\Modul2\Features\Assessment\Data\IntegrityCheckResult;
use App\Modules\Modul2\Features\Assessment\Data\IntegrityStatus;
use App\Modules\Modul2\Features\Assessment\Data\ScoreLockRecord;
use App\Modules\Modul2\Features\Assessment\Data\ScoreLockStatus;
use App\Modules\Modul2\Features\Assessment\Data\ScoreUnlockRecord;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Validation\ValidationException;

/**
 * F08.8: penguncian nilai dengan hash SHA-256, verifikasi integritas, dan pembukaan kunci (BR-09, R6).
 *
 * Logika murni tanpa database; dipakai untuk lembar nilai rubrik (score_sheets),
 * nilai administrasi (administration_scores), dan finalisasi nilai akhir (final_grades).
 * Otorisasi (Koordinator TA / pemegang hak akses aktif) dipasang di Policy setelah
 * GroupAccessGate dan tabel Modul 2 tersedia.
 */
final class ScoreLockService
{
    /**
     * Hitung hash SHA-256 deterministik atas payload nilai.
     * Urutan kunci asosiatif dinormalkan secara rekursif agar tidak bergantung pada urutan array.
     *
     * @param  array<string|int, mixed>  $payload
     */
    public function computeHash(array $payload): string
    {
        $canonical = $this->canonicalize($payload);
        $json = json_encode($canonical, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return hash('sha256', $json);
    }

    /**
     * Kunci nilai (draft/unlocked → submitted) dan hasilkan hash SHA-256 beserta entri audit.
     *
     * @param  array<string|int, mixed>  $payload
     *
     * @throws RuleViolationException 409 bila nilai sudah terkunci atau payload kosong
     */
    public function lock(
        ScoreLockStatus $currentStatus,
        array $payload,
        int $actorId,
        ?DateTimeImmutable $at = null,
        ?string $actingAs = null,
        ?int $grantId = null,
    ): ScoreLockRecord {
        if ($currentStatus->isLocked()) {
            throw RuleViolationException::because([
                new Reason('score_already_locked', 'Nilai sudah terkunci dan tidak dapat dikunci ulang sebelum dibuka kembali.'),
            ]);
        }

        if ($payload === []) {
            throw RuleViolationException::because([
                new Reason('empty_score_payload', 'Data nilai tidak boleh kosong saat dikunci.'),
            ]);
        }

        $timestamp = $at ?? new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta'));
        $hash = $this->computeHash($payload);
        $historyEntry = $this->buildHistoryEntry(
            at: $timestamp,
            by: $actorId,
            actingAs: $actingAs,
            grantId: $grantId,
            action: 'lock',
            note: null,
            from: $currentStatus,
            to: ScoreLockStatus::Submitted,
        );

        return new ScoreLockRecord(
            from: $currentStatus,
            to: ScoreLockStatus::Submitted,
            hashSha256: $hash,
            lockedAt: $timestamp,
            actorId: $actorId,
            actingAs: $actingAs,
            grantId: $grantId,
            historyEntry: $historyEntry,
        );
    }

    /**
     * Pastikan nilai masih boleh diubah (belum terkunci).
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
     * Buka kunci nilai (submitted → unlocked) dengan alasan wajib (BR-09, R6).
     *
     * @throws ValidationException 422 bila alasan pembukaan kunci kosong
     * @throws RuleViolationException 409 bila nilai tidak dalam status terkunci
     */
    public function unlock(
        ScoreLockStatus $currentStatus,
        ?string $reason,
        int $actorId,
        ?DateTimeImmutable $at = null,
        ?string $actingAs = null,
        ?int $grantId = null,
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

        $timestamp = $at ?? new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta'));
        $historyEntry = $this->buildHistoryEntry(
            at: $timestamp,
            by: $actorId,
            actingAs: $actingAs,
            grantId: $grantId,
            action: 'unlock',
            note: $reason,
            from: $currentStatus,
            to: ScoreLockStatus::Unlocked,
        );

        return new ScoreUnlockRecord(
            from: $currentStatus,
            to: ScoreLockStatus::Unlocked,
            reason: $reason,
            unlockedAt: $timestamp,
            actorId: $actorId,
            actingAs: $actingAs,
            grantId: $grantId,
            historyEntry: $historyEntry,
        );
    }

    /**
     * Verifikasi integritas payload nilai terhadap hash SHA-256 yang tersimpan.
     *
     * @param  array<string|int, mixed>  $payload
     */
    public function verify(array $payload, ?string $storedHash): IntegrityCheckResult
    {
        $actualHash = $this->computeHash($payload);
        $expected = $storedHash !== null ? strtolower(trim($storedHash)) : '';

        if ($expected === '') {
            return new IntegrityCheckResult(
                status: IntegrityStatus::Unlocked,
                expectedHash: null,
                actualHash: $actualHash,
            );
        }

        $status = hash_equals($expected, $actualHash)
            ? IntegrityStatus::Valid
            : IntegrityStatus::Tampered;

        return new IntegrityCheckResult(
            status: $status,
            expectedHash: $expected,
            actualHash: $actualHash,
        );
    }

    /**
     * @param  array<string|int, mixed>  $data
     * @return array<string|int, mixed>
     */
    private function canonicalize(array $data): array
    {
        if (array_is_list($data)) {
            return array_map(
                fn (mixed $value): mixed => is_array($value) ? $this->canonicalize($value) : $value,
                $data,
            );
        }

        ksort($data);

        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $data[$key] = $this->canonicalize($value);
            }
        }

        return $data;
    }

    /**
     * Format entri audit sesuai kolom decision_history (jsonb) di ERD Modul 2.
     *
     * @return array<string, mixed>
     */
    private function buildHistoryEntry(
        DateTimeImmutable $at,
        int $by,
        ?string $actingAs,
        ?int $grantId,
        string $action,
        ?string $note,
        ScoreLockStatus $from,
        ScoreLockStatus $to,
    ): array {
        return [
            'at' => $at->format(DateTimeImmutable::ATOM),
            'by' => $by,
            'acting_as' => $actingAs,
            'grant_id' => $grantId,
            'action' => $action,
            'note' => $note,
            'from' => $from->value,
            'to' => $to->value,
        ];
    }
}
