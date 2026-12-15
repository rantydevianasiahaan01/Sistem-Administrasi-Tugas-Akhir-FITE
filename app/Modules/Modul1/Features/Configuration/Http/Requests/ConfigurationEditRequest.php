<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Configuration\Http\Requests;

use App\Modules\Modul1\Features\Configuration\Services\ConfigurationScope;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Dasar Form Request pengubah konfigurasi: otorisasi dijalankan SEBELUM validasi,
 * jadi Koordinator prodi lain mendapat 403, bukan 422 (FR-M01-01 AC4, FR-M01-02 AC4).
 */
abstract class ConfigurationEditRequest extends FormRequest
{
    public function authorize(ConfigurationScope $scope): Response
    {
        return $scope->canEdit($this->user(), (int) $this->route('studyProgram'))
            ? Response::allow()
            : Response::deny('Hanya Koordinator TA prodi ini yang dapat mengubah konfigurasi.');
    }

    protected function failedAuthorization(): void
    {
        throw new AuthorizationException('Hanya Koordinator TA prodi ini yang dapat mengubah konfigurasi.');
    }
}
