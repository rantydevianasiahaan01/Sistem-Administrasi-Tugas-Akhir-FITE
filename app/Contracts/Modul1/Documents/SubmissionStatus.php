<?php

declare(strict_types=1);

namespace App\Contracts\Modul1\Documents;

enum SubmissionStatus: string
{
    case NotUploaded = 'not_uploaded';
    case PendingReview = 'pending_review';
    case Approved = 'approved';
    case RevisionNeeded = 'revision_needed';
}
