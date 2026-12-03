<?php

declare(strict_types=1);

namespace App\Contracts\Modul1\Documents;

final readonly class SubmittedDocument
{
    public function __construct(
        public int $id,
        public int $requiredDocumentId,
        public string $name,
        public ?int $studentId,
        public ?int $fileId,
        public SubmissionStatus $status,
        public ?SimilarityResult $similarity,
    ) {}
}
