<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Graduation\Data;

/** Tahap alur artefak akhir pada stepper halaman mahasiswa: Unggah → Pembimbing → BAAF → Diterima. */
enum ArtifactStage: int
{
    case Upload = 1;
    case Supervisor = 2;
    case Baaf = 3;
    case Accepted = 4;

    public function label(): string
    {
        return match ($this) {
            self::Upload => 'Unggah',
            self::Supervisor => 'Pembimbing',
            self::Baaf => 'BAAF',
            self::Accepted => 'Diterima',
        };
    }

    /**
     * Langkah stepper dengan keadaannya; tahap Diterima menandai semua langkah selesai.
     *
     * @return list<array{number: int, label: string, state: 'done'|'current'|'todo'}>
     */
    public function steps(): array
    {
        return array_map(fn (self $step): array => [
            'number' => $step->value,
            'label' => $step->label(),
            'state' => match (true) {
                $this === self::Accepted, $step->value < $this->value => 'done',
                $step === $this => 'current',
                default => 'todo',
            },
        ], self::cases());
    }
}
