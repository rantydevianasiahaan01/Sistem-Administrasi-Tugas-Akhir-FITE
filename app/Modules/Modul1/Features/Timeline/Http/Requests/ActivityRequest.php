<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Timeline\Http\Requests;

use App\Modules\Modul1\Features\Timeline\Services\TimelineScope;
use Illuminate\Foundation\Http\FormRequest;

/**
 * POST/PUT CP/timeline/activities (FR-M01-03 AC3). Validasi urutan tanggal dan tahap
 * dilakukan TimelineService (juga dipakai impor) — di sini bentuk dan format saja.
 * PUT memakai aturan yang sama tetapi semua field `sometimes`.
 */
final class ActivityRequest extends FormRequest
{
    public function authorize(TimelineScope $scope): bool
    {
        $scope->authorizeEdit($this->user(), (int) $this->route('studyProgram'));

        return true;
    }

    public function rules(): array
    {
        $req = $this->isMethod('POST') ? 'required' : 'sometimes';

        return [
            'name' => [$req, 'string', 'max:150'],
            'activity_type' => [$req, 'in:ta_activity,info'],
            'week_number' => [$req, 'integer', 'min:0', 'max:52'],
            'stage_id' => ['sometimes', 'nullable', 'integer'],
            'normal_open_at' => ['sometimes', 'nullable', 'date'],
            'normal_close_at' => ['sometimes', 'nullable', 'date'],
            'extra_open_at' => ['sometimes', 'nullable', 'date'],
            'extra_close_at' => ['sometimes', 'nullable', 'date'],
        ];
    }

    public function messages(): array
    {
        return [
            'activity_type.in' => 'Tipe kegiatan harus ta_activity (Kegiatan TA) atau info.',
            'week_number.max' => 'Minggu maksimal 52.',
        ];
    }
}
