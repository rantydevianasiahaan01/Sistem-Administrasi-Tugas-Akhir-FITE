<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Timeline\Http\Requests;

use App\Modules\Modul1\Features\Timeline\Services\TimelineScope;
use Illuminate\Foundation\Http\FormRequest;

/** POST CP/timeline/import — .xlsx/.csv ≤ 5 MB; mode append (bawaan) atau replace. */
final class ImportTimelineRequest extends FormRequest
{
    public function authorize(TimelineScope $scope): bool
    {
        $scope->authorizeEdit($this->user(), (int) $this->route('studyProgram'));

        return true;
    }

    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'mimes:xlsx,csv,txt', 'max:5120'],
            'mode' => ['sometimes', 'in:append,replace'],
        ];
    }

    public function messages(): array
    {
        return ['file.mimes' => 'File harus .xlsx atau .csv (unduh Google Sheets sebagai .xlsx/.csv).'];
    }
}
