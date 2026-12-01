<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Submissions\Services;

use App\Contracts\Modul1\Common\Reason;
use App\Contracts\Modul1\Common\RuleViolationException;
use App\Modules\Modul2\Features\Submissions\Data\ApprovalStep;
use App\Modules\Modul2\Features\Submissions\Data\SubmissionStatus;
use App\Modules\Modul2\Features\Submissions\Data\SubmissionTransition;
use Illuminate\Validation\ValidationException;

/**
 * F06.6: penolakan bercatatan dan pengajuan ulang (BR-04).
 *
 * Logika murni tanpa database. Otorisasi (pemegang langkah berjalan, anggota kelompok)
 * dipasang di Policy setelah GroupAccessGate tersedia.
 */
final class SubmissionWorkflow
{
    /**
     * Tolak pengajuan pada langkah yang sedang berjalan.
     *
     * @throws ValidationException 422 bila catatan kosong
     * @throws RuleViolationException 409 bila pengajuan tidak sedang menunggu keputusan
     */
    public function reject(SubmissionStatus $status, ?string $note): SubmissionTransition
    {
        $note = trim((string) $note);

        if ($note === '') {
            throw ValidationException::withMessages([
                'note' => 'Catatan penolakan wajib diisi.',
            ]);
        }

        $step = $status->currentStep();

        if ($step === null) {
            throw RuleViolationException::because([
                new Reason('submission_not_pending', "Pengajuan berstatus {$status->label()} tidak dapat ditolak."),
            ]);
        }

        return new SubmissionTransition($status, SubmissionStatus::Rejected, $step, $note);
    }

    /**
     * Ajukan ulang pengajuan yang ditolak; kembali ke langkah pertama rantai.
     *
     * @param  list<ApprovalStep>|null  $chain  rantai dari snapshot konfigurasi; null = rantai bawaan
     *
     * @throws RuleViolationException 409 bila pengajuan tidak berstatus ditolak
     */
    public function resubmit(SubmissionStatus $status, ?array $chain = null, ?string $note = null): SubmissionTransition
    {
        if ($status !== SubmissionStatus::Rejected) {
            throw RuleViolationException::because([
                new Reason('submission_not_rejected', 'Hanya pengajuan yang ditolak yang dapat diajukan ulang.'),
            ]);
        }

        $chain ??= ApprovalStep::defaultChain();
        $first = $chain[0] ?? throw new \InvalidArgumentException('Rantai approval tidak boleh kosong.');

        $note = $note !== null ? trim($note) : null;

        return new SubmissionTransition($status, $first->pendingStatus(), $first, $note === '' ? null : $note);
    }
}
