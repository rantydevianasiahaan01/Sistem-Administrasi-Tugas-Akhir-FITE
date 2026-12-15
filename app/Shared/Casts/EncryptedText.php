<?php

declare(strict_types=1);

namespace App\Shared\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;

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
        } catch (DecryptException $e) {
            // K-03: kunci salah (rotasi keliru) atau MAC rusak (data diubah) harus terlihat di log, bukan diam-diam.
            // Isi nilai tidak dicatat; ciphertext tetap dikembalikan agar halaman tidak gagal.
            Log::warning('Dekripsi kolom terenkripsi gagal: kunci tidak cocok atau data diubah.', [
                'error' => $e->getMessage(), 'length' => strlen($value),
            ]);

            return $value;
        }
    }

    /**
     * Enkripsi ulang nilai dengan APP_KEY saat ini (K-03, rotasi kunci). Nilai yang terbaca oleh kunci
     * lama (APP_PREVIOUS_KEYS) didekripsi lalu dienkripsi lagi. Null bila nilai tidak dapat didekripsi.
     */
    public static function reencrypt(string $value): ?string
    {
        if (! self::looksEncrypted($value)) {
            return Crypt::encryptString($value);
        }
        try {
            return Crypt::encryptString(Crypt::decryptString($value));
        } catch (DecryptException) {
            return null;
        }
    }

    public static function looksEncrypted(string $value): bool
    {
        $json = json_decode((string) base64_decode($value, true), true);

        return is_array($json) && isset($json['iv'], $json['value'], $json['mac']);
    }
}
