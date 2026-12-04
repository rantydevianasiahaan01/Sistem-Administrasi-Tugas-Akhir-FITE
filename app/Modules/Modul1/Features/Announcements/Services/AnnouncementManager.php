<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Announcements\Services;

use App\Contracts\Modul1\Files\FileRule;
use App\Contracts\Modul1\Files\FileStorageService;
use App\Contracts\Modul1\Files\FileStoreRequest;
use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul1\Features\Announcements\Data\AnnouncementCategory;
use App\Modules\Modul1\Features\Announcements\Models\Announcement;
use App\Modules\Modul1\Features\Announcements\Models\AnnouncementAttachment;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Logika pengumuman (FR-M00-08, FR-M00-13): terbit langsung saat dibuat, target semua prodi atau
 * prodi tertentu, disematkan di atas, tayang sampai Exp. Date, satu lampiran PDF aktif (≤ 10 MB).
 * Koordinator hanya boleh menargetkan "semua" atau prodinya sendiri; BAAF boleh prodi mana pun.
 * Hanya pembuat yang boleh mengubah, menyematkan, atau menghapus (AnnouncementPolicy).
 */
final class AnnouncementManager
{
    public const MAX_ATTACHMENT_MB = 10;

    public function __construct(private readonly FileStorageService $files) {}

    /**
     * @param  array{category: string, title: string, content: string, target_type: string, program_ids?: list<int>, expires_at: string, is_pinned?: bool}  $data
     */
    public function create(User $actor, array $data, ?UploadedFile $attachment = null): Announcement
    {
        $data = $this->normalize($actor, $data);
        $this->validateAttachment($attachment);

        return DB::transaction(function () use ($actor, $data, $attachment) {
            $announcement = Announcement::query()->create([
                'category' => $data['category'],
                'title' => $data['title'],
                'content' => $data['content'],
                'target_type' => $data['target_type'],
                'is_pinned' => $data['is_pinned'],
                'expires_at' => $data['expires_at'],
                'published_place' => $this->creatorLabel($actor),
                'published_at' => CarbonImmutable::now(),
                'created_by' => $actor->id,
            ]);
            $this->syncPrograms($announcement, $data['program_ids']);
            if ($attachment !== null) {
                $this->attach($announcement, $attachment, $actor);
            }

            return $announcement;
        });
    }

    /** @param array{category: string, title: string, content: string, target_type: string, program_ids?: list<int>, expires_at: string, is_pinned?: bool} $data */
    public function update(Announcement $announcement, User $actor, array $data, ?UploadedFile $attachment = null): Announcement
    {
        $data = $this->normalize($actor, $data);
        $this->validateAttachment($attachment);

        return DB::transaction(function () use ($announcement, $actor, $data, $attachment) {
            $announcement->update([
                'category' => $data['category'],
                'title' => $data['title'],
                'content' => $data['content'],
                'target_type' => $data['target_type'],
                'is_pinned' => $data['is_pinned'],
                'expires_at' => $data['expires_at'],
            ]);
            $this->syncPrograms($announcement, $data['program_ids']);
            if ($attachment !== null) {
                $this->attach($announcement, $attachment, $actor);
            }

            return $announcement->refresh();
        });
    }

    public function togglePin(Announcement $announcement): Announcement
    {
        $announcement->update(['is_pinned' => ! $announcement->is_pinned]);

        return $announcement;
    }

    public function delete(Announcement $announcement): void
    {
        // Pivot dan lampiran ikut terhapus (ON DELETE CASCADE); berkas fisik dibersihkan files:prune-orphans.
        $announcement->delete();
    }

    /** Pengumuman yang boleh dilihat pengguna: tayang, target semua prodi atau prodinya. BAAF melihat semua. */
    public function visibleTo(User $user, bool $includeExpired = false): Builder
    {
        $query = Announcement::query()
            ->orderByDesc('is_pinned')
            ->orderByDesc('published_at');

        if (! $includeExpired) {
            $query->whereDate('expires_at', '>=', CarbonImmutable::today('Asia/Jakarta'));
        }
        if ($user->account_type === AccountType::Baaf) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($user) {
            $q->where('target_type', 'all')
                ->orWhere('created_by', $user->id)
                ->orWhereIn('id', DB::table('announcement_study_program')
                    ->select('announcement_id')
                    ->where('study_program_id', $user->study_program_id ?? 0));
        });
    }

    /** @return list<AnnouncementCategory> */
    public function categoriesFor(User $user): array
    {
        return AnnouncementCategory::allowedFor($user->account_type);
    }

    /** Prodi yang boleh dijadikan target: BAAF semua, Koordinator hanya prodinya. @return Collection<int, object{id: int, code: string, name: string}> */
    public function targetPrograms(User $user): Collection
    {
        $query = DB::table('study_programs')->orderBy('code')->select('id', 'code', 'name');
        if ($user->account_type !== AccountType::Baaf) {
            $query->where('id', $user->study_program_id ?? 0);
        }

        return $query->get();
    }

    /** @return array<int, list<string>> id pengumuman → kode prodi target */
    public function programCodes(array $announcementIds): array
    {
        return DB::table('announcement_study_program as asp')
            ->join('study_programs as sp', 'sp.id', '=', 'asp.study_program_id')
            ->whereIn('asp.announcement_id', $announcementIds ?: [0])
            ->orderBy('sp.code')
            ->get(['asp.announcement_id', 'sp.code'])
            ->groupBy('announcement_id')
            ->map(fn (Collection $rows) => $rows->pluck('code')->all())
            ->all();
    }

    /** @return list<int> */
    public function programIdsOf(Announcement $announcement): array
    {
        return DB::table('announcement_study_program')->where('announcement_id', $announcement->id)
            ->pluck('study_program_id')->map(fn ($id) => (int) $id)->all();
    }

    /** Lampiran aktif per pengumuman. @return array<int, array{file_id: int, nama: string, ukuran: string}> */
    public function activeAttachments(array $announcementIds): array
    {
        return DB::table('announcement_attachments as aa')
            ->join('files as f', 'f.id', '=', 'aa.file_id')
            ->whereIn('aa.announcement_id', $announcementIds ?: [0])
            ->where('aa.is_active', true)
            ->get(['aa.announcement_id', 'aa.file_id', 'f.original_name', 'f.size'])
            ->mapWithKeys(fn ($r) => [(int) $r->announcement_id => [
                'file_id' => (int) $r->file_id,
                'nama' => (string) $r->original_name,
                'ukuran' => self::formatSize((int) $r->size),
            ]])
            ->all();
    }

    public function creatorLabel(User $user): string
    {
        if ($user->account_type === AccountType::Baaf) {
            return 'BAAF FITE';
        }
        $code = DB::table('study_programs')->where('id', $user->study_program_id ?? 0)->value('code');

        return trim('Koordinator TA '.($code ?? ''));
    }

    public static function formatSize(int $bytes): string
    {
        return $bytes >= 1048576 ? round($bytes / 1048576, 1).' MB' : max(1, (int) round($bytes / 1024)).' KB';
    }

    /**
     * Aturan kategori/target per peran; dipanggil Livewire dan kontrak publik.
     *
     * @return array{category: string, title: string, content: string, target_type: string, program_ids: list<int>, expires_at: string, is_pinned: bool}
     */
    private function normalize(User $actor, array $data): array
    {
        $allowed = array_map(fn (AnnouncementCategory $c) => $c->value, $this->categoriesFor($actor));
        if (! in_array($data['category'] ?? null, $allowed, true)) {
            throw ValidationException::withMessages(['category' => 'Kategori tidak boleh dipakai akun Anda.']);
        }
        if (CarbonImmutable::parse($data['expires_at'])->lt(CarbonImmutable::today('Asia/Jakarta'))) {
            throw ValidationException::withMessages(['expires_at' => 'Exp. Date tidak boleh sebelum hari ini.']);
        }

        $programIds = [];
        if (($data['target_type'] ?? 'all') === 'program') {
            $allowedIds = $this->targetPrograms($actor)->pluck('id')->map(fn ($id) => (int) $id)->all();
            $programIds = array_values(array_unique(array_map('intval', $data['program_ids'] ?? [])));
            if ($programIds === []) {
                throw ValidationException::withMessages(['program_ids' => 'Pilih minimal satu prodi target.']);
            }
            if (array_diff($programIds, $allowedIds) !== []) {
                throw ValidationException::withMessages(['program_ids' => 'Anda hanya boleh menargetkan prodi Anda sendiri.']);
            }
        }

        return [
            'category' => $data['category'],
            'title' => trim($data['title']),
            'content' => trim($data['content']),
            'target_type' => $programIds === [] ? 'all' : 'program',
            'program_ids' => $programIds,
            'expires_at' => CarbonImmutable::parse($data['expires_at'])->toDateString(),
            'is_pinned' => (bool) ($data['is_pinned'] ?? false),
        ];
    }

    private function validateAttachment(?UploadedFile $attachment): void
    {
        if ($attachment === null) {
            return;
        }
        try {
            $this->files->validate($attachment, FileRule::pdfOnly(self::MAX_ATTACHMENT_MB));
        } catch (ValidationException $e) {
            throw ValidationException::withMessages(['attachment' => $e->validator->errors()->first() ?: 'Lampiran harus PDF maksimal 10 MB.']);
        }
    }

    /** @param list<int> $programIds */
    private function syncPrograms(Announcement $announcement, array $programIds): void
    {
        DB::table('announcement_study_program')->where('announcement_id', $announcement->id)->delete();
        foreach ($programIds as $id) {
            DB::table('announcement_study_program')->insert(['announcement_id' => $announcement->id, 'study_program_id' => $id]);
        }
    }

    private function attach(Announcement $announcement, UploadedFile $file, User $actor): void
    {
        $stored = $this->files->store($file, new FileStoreRequest(
            uploadedBy: $actor->id,
            kind: 'pengumuman',
            rule: FileRule::pdfOnly(self::MAX_ATTACHMENT_MB),
            ownerUserId: $actor->id,
        ));
        $now = CarbonImmutable::now();
        AnnouncementAttachment::query()->where('announcement_id', $announcement->id)->where('is_active', true)
            ->update(['is_active' => false, 'replaced_at' => $now]);
        AnnouncementAttachment::query()->create([
            'announcement_id' => $announcement->id,
            'file_id' => $stored->id,
            'is_active' => true,
            'uploaded_at' => $now,
        ]);
    }
}
