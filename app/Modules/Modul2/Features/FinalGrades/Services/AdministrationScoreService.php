<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\FinalGrades\Services;

use App\Contracts\Modul1\Common\Reason;
use App\Contracts\Modul1\Common\RuleViolationException;
use App\Modules\Modul2\Features\FinalGrades\Data\AdministrationScoreEntry;
use Illuminate\Validation\ValidationException;

/**
 * F10.1: aturan input nilai administrasi oleh Koordinator TA (satu skor per mahasiswa untuk setiap fase).
 * Kelas ini tidak menyentuh database; penyimpanan dilakukan FinalGradeWorkspace.
 */
final class AdministrationScoreService
{
    public const MIN_SCORE = 0.0;

    public const MAX_SCORE = 100.0;

    public const NOTE_MAX_LENGTH = 500;

    /**
     * Periksa syarat dan isi nilai administrasi satu fase, lalu kembalikan nilai yang siap disimpan.
     *
     * @param  bool  $finalStageCompleted  kelompok sudah menyelesaikan kegiatan asesmen terakhir (Sidang TA-II)
     * @param  bool  $rubricConfigured  komponen administrasi fase ini ada di konfigurasi prodi
     * @param  bool  $finalized  nilai akhir fase ini sudah difinalisasi
     * @param  list<int>  $studentIds  mahasiswa aktif kelompok
     * @param  array<int|string, mixed>  $scores  skor per id mahasiswa
     * @param  array<int|string, mixed>  $notes  catatan alasan per id mahasiswa (opsional)
     * @return list<AdministrationScoreEntry>
     *
     * @throws RuleViolationException 409 bila syarat belum terpenuhi atau nilai akhir sudah difinalisasi
     * @throws ValidationException 422 bila skor kosong atau di luar rentang, atau catatan terlalu panjang
     */
    public function prepare(bool $finalStageCompleted, bool $rubricConfigured, bool $finalized, array $studentIds, array $scores, array $notes = []): array
    {
        if (! $rubricConfigured) {
            throw RuleViolationException::because([new Reason('administration_rubric_missing', 'Komponen nilai administrasi fase ini belum dikonfigurasi pada Konfigurasi Prodi.')]);
        }

        if (! $finalStageCompleted) {
            throw RuleViolationException::because([new Reason('final_stage_not_completed', 'Nilai administrasi dapat diinput setelah kelompok menyelesaikan kegiatan asesmen terakhir.')]);
        }

        if ($finalized) {
            throw RuleViolationException::because([new Reason('final_grade_finalized', 'Nilai akhir fase ini sudah difinalisasi, sehingga nilai administrasi tidak dapat diubah.')]);
        }

        if ($studentIds === []) {
            throw RuleViolationException::because([new Reason('no_active_student', 'Kelompok ini tidak memiliki mahasiswa aktif.')]);
        }

        $errors = [];
        $entries = [];

        foreach ($studentIds as $studentId) {
            $raw = $scores[$studentId] ?? null;
            $raw = is_string($raw) ? str_replace(',', '.', trim($raw)) : $raw;
            $note = trim((string) ($notes[$studentId] ?? ''));

            if ($raw === null || $raw === '') {
                $errors["scores.{$studentId}"] = ['Skor administrasi wajib diisi.'];
            } elseif (! is_numeric($raw)) {
                $errors["scores.{$studentId}"] = ['Skor administrasi harus berupa angka.'];
            } elseif ((float) $raw < self::MIN_SCORE || (float) $raw > self::MAX_SCORE) {
                $errors["scores.{$studentId}"] = ['Skor administrasi harus di antara 0 dan 100.'];
            }

            if (mb_strlen($note) > self::NOTE_MAX_LENGTH) {
                $errors["notes.{$studentId}"] = ['Catatan alasan maksimal '.self::NOTE_MAX_LENGTH.' karakter.'];
            }

            if (! isset($errors["scores.{$studentId}"])) {
                $entries[] = new AdministrationScoreEntry($studentId, round((float) $raw, 2), $note === '' ? null : $note);
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return $entries;
    }
}
