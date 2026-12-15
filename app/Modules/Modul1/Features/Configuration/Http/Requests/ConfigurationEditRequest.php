<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Configuration\Http\Requests;

use App\Modules\Modul1\Features\Configuration\Services\ConfigurationScope;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Dasar Form Request pengubah konfigurasi: otorisasi dijalankan SEBELUM validasi,
 * jadi Koordinator prodi lain mendapat 403, bukan 422 (FR-M01-01 AC4, FR-M01-02 AC4).
 */
abstract class ConfigurationEditRequest extends FormRequest
{
    public function authorize(ConfigurationScope $scope): bool
    {
        return $scope->canEdit($this->user(), (int) $this->route('studyProgram'));
    }

    protected function failedAuthorization(): void
    {
        throw new AuthorizationException('Anda tidak berhak mengubah konfigurasi program studi lain.');
    }
}
