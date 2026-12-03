<?php

declare(strict_types=1);

namespace App\Contracts\Modul1\Fakes;

use App\Contracts\Modul1\Announcements\AnnouncementDraft;
use App\Contracts\Modul1\Announcements\AnnouncementRef;
use App\Contracts\Modul1\Announcements\AnnouncementService;
use App\Contracts\Modul1\Common\NotAuthorizedException;
use DateTimeImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

/**
 * Pelaku harus Koordinator (K1) atau BAAF (B1). Lampiran PDF <= 10 MB.
 * Pengumuman dicatat di memori (per instance); id mulai 7001.
 */
final class FakeAnnouncementService implements AnnouncementService
{
    private const MAX_ATTACHMENT_BYTES = 10 * 1024 * 1024;

    /** @var list<array{ref: AnnouncementRef, draft: AnnouncementDraft, actorId: int, hasAttachment: bool}> */
    private array $published = [];

    private int $nextId = 7001;

    public function publish(AnnouncementDraft $draft, ?UploadedFile $attachment, int $actorId): AnnouncementRef
    {
        if (! in_array($actorId, [SampleData::K1, SampleData::B1], true)) {
            throw NotAuthorizedException::for('menerbitkan pengumuman');
        }

        if ($attachment !== null) {
            if (strtolower($attachment->getClientOriginalExtension()) !== 'pdf') {
                throw ValidationException::withMessages(['attachment' => 'Lampiran harus PDF.']);
            }
            if ($attachment->getSize() > self::MAX_ATTACHMENT_BYTES) {
                throw ValidationException::withMessages(['attachment' => 'Ukuran lampiran maksimal 10 MB.']);
            }
        }

        $ref = new AnnouncementRef($this->nextId++, $draft->title, new DateTimeImmutable);
        $this->published[] = ['ref' => $ref, 'draft' => $draft, 'actorId' => $actorId, 'hasAttachment' => $attachment !== null];

        return $ref;
    }

    /** @return list<array{ref: AnnouncementRef, draft: AnnouncementDraft, actorId: int, hasAttachment: bool}> (untuk tes) */
    public function published(): array
    {
        return $this->published;
    }
}
