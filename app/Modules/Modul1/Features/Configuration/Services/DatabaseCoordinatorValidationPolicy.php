<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Configuration\Services;

use App\Modules\Modul1\Contracts\Configuration\CoordinatorValidationPolicy;
use App\Modules\Modul1\Features\Configuration\Models\RequiredDocument;

final class DatabaseCoordinatorValidationPolicy implements CoordinatorValidationPolicy
{
    /** @var array<int, bool> */
    private array $memo = [];

    public function requiresCoordinator(int $requiredDocumentId): bool
    {
        return in_array($requiredDocumentId, $this->filterRequiringCoordinator([$requiredDocumentId]), true);
    }

    public function filterRequiringCoordinator(array $requiredDocumentIds): array
    {
        $missing = array_values(array_diff($requiredDocumentIds, array_keys($this->memo)));
        if ($missing !== []) {
            $flags = RequiredDocument::query()->whereIn('id', $missing)->pluck('requires_coordinator_validation', 'id');
            foreach ($missing as $id) {
                $this->memo[$id] = (bool) ($flags[$id] ?? false);
            }
        }

        return array_values(array_filter($requiredDocumentIds, fn (int $id) => $this->memo[$id] ?? false));
    }
}
