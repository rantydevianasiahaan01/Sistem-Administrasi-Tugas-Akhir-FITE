<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Grading\Http\Requests;

use App\Modules\Modul1\Features\Grading\Services\GradingScope;
use Illuminate\Foundation\Http\FormRequest;

/**
 * PUT CP/grade-scale (FR-M01-07 AC1–AC2). Otorisasi sebelum validasi (Koordinator prodi lain/BAAF = 403).
 * Isi skala dan klasifikasi diperiksa GradeScaleService (cakupan 0–100 butuh cek lintas baris).
 */
final class UpdateGradeScaleRequest extends FormRequest
{
    public function authorize(GradingScope $scope): bool
    {
        $scope->authorizeEdit($this->user(), (int) $this->route('studyProgram'));

        return true;
    }

    public function rules(): array
    {
        return [
            'bands' => ['present'],
            'classifications' => ['present'],
        ];
    }

    public function messages(): array
    {
        return [
            'bands.present' => 'Kirim skala nilai (`bands`).',
            'classifications.present' => 'Kirim klasifikasi hasil (`classifications`, boleh kosong).',
        ];
    }
}
