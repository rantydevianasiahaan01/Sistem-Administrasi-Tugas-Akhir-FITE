<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Assessment\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Kirim lembar masukan dosen untuk kelompok (F08.3 v2.1).
 * Minimal salah satu dari isi masukan (content) atau berkas PDF/DOCX (maks 10 MB) wajib diisi.
 */
final class SubmitFeedbackSheetRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'content' => ['nullable', 'string'],
            'file' => ['nullable', 'file', 'mimes:pdf,docx', 'max:10240'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.mimes' => 'Berkas lembar masukan harus berformat PDF atau DOCX.',
            'file.max' => 'Ukuran berkas lembar masukan maksimal 10 MB.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $content = $validator->getData()['content'] ?? null;
            $file = $validator->getData()['file'] ?? null;

            $hasContent = is_string($content) && trim($content) !== '';
            $hasFile = $file !== null;

            if (! $hasContent && ! $hasFile) {
                $validator->errors()->add('content', 'Isi masukan atau berkas feedback wajib diisi.');
            }
        });
    }
}
