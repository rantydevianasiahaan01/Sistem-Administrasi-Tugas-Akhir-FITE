<?php

declare(strict_types=1);

// Disalin apa adanya dari Spesifikasi Kontrak Publik Modul 1 v1.0 (30 Nov 2026) §3.
// Bila berkas ini sudah ada di repo (pekerjaan F3), pakai yang di repo.

namespace App\Contracts\Modul1\Configuration;

final readonly class StageConfig
{
    /**
     * @param list<ApprovalStep>        $approvalSteps urut `order`; kosong bila mode `timeline_only`
     * @param list<AssessmentComponent> $components
     */
    public function __construct(
        public int $id,
        public string $name,
        public int $order,
        public string $phase,
        public string $mode,
        public bool $isActive,
        public array $approvalSteps,
        public array $components,
    ) {}
}
