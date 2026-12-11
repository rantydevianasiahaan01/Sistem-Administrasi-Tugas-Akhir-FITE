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
 * F06.3, F06.4, F06.5, F06.6: transisi persetujuan, penolakan bercatatan, dan pengajuan ulang (BR-04).
 *
 * Logika murni tanpa database. Otorisasi (pemegang langkah berjalan, anggota kelompok)
 * dipasang di service/Policy melalui GroupAccessGate.
 */
final class SubmissionWorkflow
{
    /**
     * Setujui pengajuan pada langkah yang sedang berjalan dan majukan ke langkah berikutnya pada rantai.
     *
     * @param  list<ApprovalStep>|null  $chain  rantai dari snapshot konfigurasi; null = rantai bawaan
     *
     * @throws RuleViolationException 409 bila pengajuan tidak sedang menunggu keputusan
     */
    public function approve(SubmissionStatus $status, ?array $chain = null, ?string $note = null): SubmissionTransition
    {
        $step = $status->currentStep();

        if ($step === null) {
            throw RuleViolationException::because([
                new Reason('submission_not_pending', "Pengajuan berstatus {$status->label()} tidak sedang menunggu persetujuan."),
            ]);
        }

        $chain ??= ApprovalStep::defaultChain();
        $index = array_search($step, $chain, true);

        $nextStep = ($index !== false && isset($chain[$index + 1]))
            ? $chain[$index + 1]
            : null;

        $nextStatus = $nextStep !== null
            ? $nextStep->pendingStatus()
            : SubmissionStatus::Approved;

        $cleanNote = $note !== null && trim($note) !== '' ? trim($note) : null;

        return new SubmissionTransition($status, $nextStatus, $step, $cleanNote);
    }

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
     * Ajukan ulang pengajuan yang ditolak. Temuan demo 28: pengajuan kembali langsung ke langkah yang menolak
     * (Pembimbing, BAAF, atau Koordinator) tanpa mengulang langkah yang sudah menyetujui. Bila langkah penolak
     * tidak diketahui atau tidak ada pada rantai, kembali ke langkah pertama.
     *
     * @param  list<ApprovalStep>|null  $chain  rantai dari snapshot konfigurasi; null = rantai bawaan
     * @param  ApprovalStep|null  $rejectedStep  langkah yang menolak pengajuan
     *
     * @throws RuleViolationException 409 bila pengajuan tidak berstatus ditolak
     */
    public function resubmit(SubmissionStatus $status, ?array $chain = null, ?string $note = null, ?ApprovalStep $rejectedStep = null): SubmissionTransition
    {
        if ($status !== SubmissionStatus::Rejected) {
            throw RuleViolationException::because([
                new Reason('submission_not_rejected', 'Hanya pengajuan yang ditolak yang dapat diajukan ulang.'),
            ]);
        }

        $chain ??= ApprovalStep::defaultChain();
        $first = $chain[0] ?? throw new \InvalidArgumentException('Rantai approval tidak boleh kosong.');

        if ($rejectedStep !== null && in_array($rejectedStep, $chain, true)) {
            $first = $rejectedStep;
        }

        $note = $note !== null ? trim($note) : null;

        return new SubmissionTransition($status, $first->pendingStatus(), $first, $note === '' ? null : $note);
    }
}
