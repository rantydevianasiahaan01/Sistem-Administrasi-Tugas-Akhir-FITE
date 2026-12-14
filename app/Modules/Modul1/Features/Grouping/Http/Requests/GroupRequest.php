<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Grouping\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Body POST/PUT /groups (Route API §7.1): name, member_ids[].
 * Aturan bisnis (format nama TA<kode>-<n>, batas anggota, status Layak, sudah berkelompok)
 * diperiksa GroupService karena butuh data prodi dan periode. Hak akses dicek controller.
 */
final class GroupRequest extends FormRequest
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
    public static function rulesFor(string $members = 'member_ids'): array
    {
        return [
            'name' => ['required', 'string', 'max:20'],
            $members => ['required', 'array', 'min:1'],
            "$members.*" => ['integer', 'distinct'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return self::attributesFor();
    }

    /** @return array<string, string> */
    public static function attributesFor(string $members = 'member_ids'): array
    {
        return ['name' => 'nama kelompok', $members => 'anggota', "$members.*" => 'anggota'];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['member_ids.required' => 'Pilih minimal satu anggota.', 'member_ids.min' => 'Pilih minimal satu anggota.'];
    }
}
