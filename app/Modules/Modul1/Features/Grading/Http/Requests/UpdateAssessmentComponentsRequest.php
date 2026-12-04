<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Grading\Http\Requests;

use App\Modules\Modul1\Features\Grading\Services\GradingScope;
use Illuminate\Foundation\Http\FormRequest;

/**
 * PUT CP/stages/{stage}/assessment-components (FR-M01-06 AC1–AC2). Otorisasi sebelum validasi
 * (Koordinator prodi lain/BAAF = 403). Isi pohon diperiksa AssessmentComponentService karena
 * kedalamannya bebas (sampai 3 tingkat) dan butuh cek total per tingkat.
 */
final class UpdateAssessmentComponentsRequest extends FormRequest
{
    public function authorize(GradingScope $scope): bool
    {
        $scope->authorizeEdit($this->user(), (int) $this->route('studyProgram'));

        return true;
    }

    public function rules(): array
    {
        return [
            'components' => ['present', 'array'],
        ];
    }

    public function messages(): array
    {
        return [
            'components.present' => 'Kirim daftar komponen (boleh kosong).',
            'components.array' => 'Komponen harus berupa daftar.',
        ];
    }
}
