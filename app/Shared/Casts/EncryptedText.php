<?php

declare(strict_types=1);

namespace App\Shared\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

/**
 * Enkripsi AES-256 (APP_KEY, cipher aes-256-cbc) untuk kolom catatan bebas (FR-M00-11 AC1).
 * Toleran terhadap baris lama yang masih teks biasa: dibaca apa adanya, dan terenkripsi saat disimpan ulang
 * atau lewat `php artisan security:encrypt-columns`.
 *
 * @implements CastsAttributes<string|null, string|null>
 */
final class EncryptedText implements CastsAttributes
{
    /** Kolom yang memakai cast ini (dipakai perintah migrasi data). */
    public const COLUMNS = [
        'la_feedbacks' => ['content'],
        'mom_feedbacks' => ['content'],
        'weekly_activity_reports' => ['return_note', 'cancel_reason'],
        'minutes_of_meetings' => ['return_note', 'cancel_reason'],
        'guidance_forms' => ['revision_note'],
        'document_reviews' => ['comment'],
        'similarity_checks' => ['note'],
    ];

    public function get(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return $value === null ? null : self::decrypt((string) $value);
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return $value === null ? null : Crypt::encryptString((string) $value);
    }

    public static function decrypt(string $value): string
    {
        if (! self::looksEncrypted($value)) {
            return $value;
        }
        try {
            return Crypt::decryptString($value);
        } catch (DecryptException) {
            return $value;
        }
    }

    public static function looksEncrypted(string $value): bool
    {
        $json = json_decode((string) base64_decode($value, true), true);

        return is_array($json) && isset($json['iv'], $json['value'], $json['mac']);
    }
}
