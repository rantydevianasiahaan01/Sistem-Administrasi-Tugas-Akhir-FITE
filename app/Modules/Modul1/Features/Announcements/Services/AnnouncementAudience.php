<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Announcements\Services;

use App\Models\User;
use App\Modules\Modul1\Features\Announcements\Models\Announcement;
use App\Modules\Modul1\Features\Announcements\Models\AnnouncementTarget;
use Illuminate\Database\Eloquent\Builder;

/**
 * Siapa melihat pengumuman apa (FR-M00-13; Route API §4.4):
 * - Terbit (published_at terisi) dan belum lewat Exp. Date (`expires_at` >= hari ini WIB).
 * - Target `all` untuk semua akun; target `program` hanya untuk akun prodi itu.
 * - BAAF (lintas prodi) melihat semua pengumuman terbit.
 * - Pembuat selalu melihat pengumumannya sendiri (draf, terbit, kedaluwarsa).
 * Urutan: disematkan di atas, lalu terbaru.
 */
final class AnnouncementAudience
{
    public const ALLOW = 'allow';

    public const FORBIDDEN = 'forbidden'; // terbit tetapi di luar target → 403 (AC4)

    public const HIDDEN = 'hidden';       // draf/kedaluwarsa milik orang lain → 404

    /** @return Builder<Announcement> */
    public function visibleTo(User $user): Builder
    {
        $query = Announcement::query()
            ->whereNotNull('published_at')
            ->where('expires_at', '>=', Announcement::todayString());

        if (! ($user->isBaaf() && $user->is_active)) {
            $programId = $user->study_program_id;
            $query->where(function (Builder $q) use ($programId) {
                $q->where('target_type', 'all');
                if ($programId !== null) {
                    $q->orWhere(fn (Builder $w) => $w->where('target_type', 'program')->whereIn(
                        'id',
                        AnnouncementTarget::query()->select('announcement_id')->where('study_program_id', $programId),
                    ));
                }
            });
        }

        return $query->orderByDesc('is_pinned')->orderByDesc('published_at')->orderByDesc('id');
    }

    public function decide(User $user, Announcement $a): string
    {
        if ($a->created_by === $user->id) {
            return self::ALLOW;
        }
        if (! $a->isPublished() || $a->isExpired()) {
            return self::HIDDEN;
        }
        if ($a->target_type === 'all' || ($user->isBaaf() && $user->is_active)) {
            return self::ALLOW;
        }

        return $user->study_program_id !== null && in_array($user->study_program_id, $a->programIds(), true)
            ? self::ALLOW
            : self::FORBIDDEN;
    }

    public function canView(User $user, Announcement $a): bool
    {
        return $this->decide($user, $a) === self::ALLOW;
    }
}
