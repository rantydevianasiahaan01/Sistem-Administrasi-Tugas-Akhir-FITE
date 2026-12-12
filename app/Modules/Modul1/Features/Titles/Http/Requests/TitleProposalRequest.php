<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Titles\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Body POST /groups/{group}/title-proposals (FR-M03-03 AC1–AC2): title, description, field.
 * Berkas proposal singkat (short_proposal_file) menunggu fitur Files (S5). Hak akses dicek controller.
 */
final class TitleProposalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return self::rulesFor();
    }

    /** @return array<string, list<string>> dipakai juga komponen Livewire */
    public static function rulesFor(): array
    {
        return [
            'title' => ['required', 'string', 'min:10', 'max:255'],
            'description' => ['required', 'string', 'min:20', 'max:5000'],
            'field' => ['required', 'string', 'max:150'],
            'proposal' => ['required', 'file', 'mimes:pdf', 'max:10240'],
            'topic_id' => ['nullable', 'integer'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return self::attributesFor();
    }

    /** @return array<string, string> */
    public static function attributesFor(): array
    {
        return ['title' => 'judul', 'description' => 'deskripsi', 'field' => 'bidang'];
    }
}
