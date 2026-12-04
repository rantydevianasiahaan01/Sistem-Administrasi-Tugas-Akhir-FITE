<?php

declare(strict_types=1);

// Disalin apa adanya dari Spesifikasi Kontrak Publik Modul 1 v1.0 (30 Nov 2026) §3.
// Bila berkas ini sudah ada di repo (pekerjaan F3), pakai yang di repo.

namespace App\Contracts\Modul1\Notifications;

final readonly class NotificationData
{
    /**
     * @param array<string,scalar|null> $routeParams
     * @param array<string,mixed>       $context     data tambahan, disimpan di kolom `data`
     */
    public function __construct(
        public string $type,
        public string $title,
        public string $body,
        public string $routeName,
        public array $routeParams = [],
        public ?int $groupId = null,
        public ?string $dedupeKey = null,
        public array $context = [],
    ) {}
}
