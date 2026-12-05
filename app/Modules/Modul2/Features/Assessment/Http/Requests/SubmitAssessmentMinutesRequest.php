<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Assessment\Http\Requests;

use App\Modules\Modul2\Features\Assessment\Data\AssessmentOutcome;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Keputusan hasil sidang dan berita acara (F08.6).
 * Otorisasi "hanya Ketua Sidang / Pembimbing 1" menunggu Policy setelah tabel Modul 2 tersedia.
 */
final class SubmitAssessmentMinutesRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'outcome' => ['required', 'string', Rule::enum(AssessmentOutcome::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'outcome.required' => 'Keputusan hasil sidang wajib dipilih.',
            'outcome.enum' => 'Keputusan hasil sidang tidak dikenal.',
        ];
    }
}
