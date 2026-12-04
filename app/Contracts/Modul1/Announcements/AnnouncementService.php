<?php

declare(strict_types=1);

namespace App\Contracts\Modul1\Announcements;

use App\Contracts\Modul1\Common\NotAuthorizedException;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

interface AnnouncementService
{
    /**
     * @throws NotAuthorizedException
     * @throws ValidationException
     */
    public function publish(AnnouncementDraft $draft, ?UploadedFile $attachment, int $actorId): AnnouncementRef;
}
