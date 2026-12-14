<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Announcements\Services;

use App\Contracts\Modul1\Common\NotAuthorizedException;
use App\Contracts\Modul1\Files\FileRule;
use App\Contracts\Modul1\Files\FileStorageService;
use App\Contracts\Modul1\Files\FileStoreRequest;
use App\Contracts\Modul1\Notifications\NotificationData;
use App\Contracts\Modul1\Notifications\NotificationService;
use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul1\Features\Announcements\Models\Announcement;
use App\Modules\Modul1\Features\Announcements\Models\AnnouncementAttachment;
use App\Modules\Modul1\Features\Announcements\Models\AnnouncementTarget;
use App\Shared\Validation\ValidUploadedFile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Orkestrator pengumuman (FR-M00-08, FR-M00-13; Route API §4.4). Dipakai API, Livewire, dan
 * AnnouncementService (kontrak publik), jadi aturan ada di satu tempat:
 *
 * - Pembuat: akun Koordinator atau BAAF yang aktif. Hanya pembuat yang mengubah, menghapus,
 *   menerbitkan, menyematkan, dan mengelola lampiran (AS-06).
 * - Kategori per pembuat: Koordinator → `coordinator`, `info`; BAAF → `fite`, `baaf`, `info`.
 * - Target: BAAF `all` atau prodi mana pun; Koordinator hanya prodinya sendiri (R3).
 * - Draf boleh judul/isi kosong; terbit wajib judul, isi, dan Exp. Date belum lewat (AC1–AC2 → 422).
 * - Isi disimpan sebagai teks polos (tag HTML dibuang) dan ditampilkan ter-escape.
 * - Lampiran: PDF ≤ 10 MB lewat FileStorageService; lampiran baru menggantikan yang lama (M00-08).
 * - Saat terbit, akun aktif di target diberi notifikasi (setelah commit, lewat NotificationService).
 */
final class AnnouncementManager
{
    public const MAX_ATTACHMENT_MB = 10;

    public function __construct(
        private readonly FileStorageService $files,
        private readonly NotificationService $notifications,
    ) {}

    public static function canAuthor(User $user): bool
    {
        return $user->is_active && in_array($user->account_type, [AccountType::Coordinator, AccountType::Baaf], true);
    }

    /** @return list<string> */
    public static function categoriesFor(User $user): array
    {
        // Elemen pertama = kategori bawaan formulir. Mahasiswa/Dosen: hanya tampil bagi peran itu (AnnouncementAudience).
        return $user->isBaaf() ? ['fite', 'baaf', 'info', 'mahasiswa', 'dosen'] : ['coordinator', 'info', 'mahasiswa', 'dosen'];
    }

    /** @param array<string, mixed> $input */
    public function create(User $actor, array $input): Announcement
    {
        $this->ensureAuthor($actor);
        [$attributes, $programIds] = $this->validated($actor, $input);

        return DB::transaction(function () use ($actor, $attributes, $programIds) {
            $a = Announcement::query()->create([...$attributes, 'created_by' => $actor->id, 'published_at' => null]);
            $this->syncTargets($a, $programIds);

            return $a->load('targets');
        });
    }

    /** @param array<string, mixed> $input */
    public function update(Announcement $a, User $actor, array $input): Announcement
    {
        $this->ensureOwner($a, $actor);
        [$attributes, $programIds] = $this->validated($actor, $input, $a);
        if ($a->isPublished()) {
            $this->assertPublishable($attributes['title'], $attributes['content'], $attributes['expires_at']);
        }

        return DB::transaction(function () use ($a, $attributes, $programIds) {
            $a->fill($attributes)->save();
            $this->syncTargets($a, $programIds);

            return $a->load('targets');
        });
    }

    public function delete(Announcement $a, User $actor): void
    {
        $this->ensureOwner($a, $actor);
        $a->delete(); // announcement_study_program dan announcement_attachments ikut terhapus (ON DELETE CASCADE)
    }

    /** AC1–AC2: 422 bila judul/isi kosong atau Exp. Date sudah lewat. Menerbitkan ulang tidak mengubah waktu terbit. */
    public function publish(Announcement $a, User $actor): Announcement
    {
        $this->ensureOwner($a, $actor);
        $this->assertPublishable($a->title, $a->content, $a->expires_at->toDateString());
        if ($a->isPublished()) {
            return $a;
        }

        $published = DB::transaction(function () use ($a) {
            $locked = Announcement::query()->lockForUpdate()->findOrFail($a->id);
            if ($locked->isPublished()) {
                return null;
            }
            $locked->forceFill(['published_at' => now()])->save();

            return $locked;
        });

        if ($published !== null) {
            $this->notifyAudience($published->load('targets'), $actor);
        }

        return $a->refresh()->load('targets');
    }

    /** AC3: sematkan / lepas sematan. */
    public function pin(Announcement $a, User $actor, bool $pinned): Announcement
    {
        $this->ensureOwner($a, $actor);
        $a->forceFill(['is_pinned' => $pinned])->save();

        return $a;
    }

    /** M00-08: lampiran PDF ≤ 10 MB; menggantikan lampiran aktif sebelumnya. */
    public function attach(Announcement $a, User $actor, UploadedFile $file, string $field = 'file'): AnnouncementAttachment
    {
        $this->ensureOwner($a, $actor);
        Validator::make([$field => $file], [$field => ['required', new ValidUploadedFile(FileRule::pdfOnly(self::MAX_ATTACHMENT_MB))]])
            ->validate();

        return DB::transaction(function () use ($a, $actor, $file) {
            Announcement::query()->lockForUpdate()->findOrFail($a->id);
            $meta = $this->files->store($file, new FileStoreRequest(
                uploadedBy: $actor->id, kind: 'lampiran_pengumuman', rule: FileRule::pdfOnly(self::MAX_ATTACHMENT_MB),
            ));

            AnnouncementAttachment::query()->where('announcement_id', $a->id)->where('is_active', true)
                ->update(['is_active' => false, 'replaced_at' => now()]);

            return AnnouncementAttachment::query()->create([
                'announcement_id' => $a->id, 'file_id' => $meta->id, 'is_active' => true, 'uploaded_at' => now(),
            ]);
        });
    }

    /** @return bool false bila file itu bukan lampiran aktif pengumuman ini */
    public function detach(Announcement $a, User $actor, int $fileId): bool
    {
        $this->ensureOwner($a, $actor);

        return AnnouncementAttachment::query()->where('announcement_id', $a->id)->where('file_id', $fileId)
            ->where('is_active', true)->update(['is_active' => false, 'replaced_at' => now()]) > 0;
    }

    public function ensureAuthor(User $actor): void
    {
        if (! self::canAuthor($actor)) {
            throw NotAuthorizedException::for('membuat pengumuman (hanya Koordinator TA atau BAAF)');
        }
    }

    public function ensureOwner(Announcement $a, User $actor): void
    {
        $this->ensureAuthor($actor);
        if ($a->created_by !== $actor->id) {
            throw NotAuthorizedException::for('mengubah pengumuman milik akun lain');
        }
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array{0: array<string, mixed>, 1: list<int>}
     */
    private function validated(User $actor, array $input, ?Announcement $current = null): array
    {
        $data = Validator::make($input, [
            'category' => ['required', Rule::in(self::categoriesFor($actor))],
            'title' => ['nullable', 'string', 'max:255'],
            'body' => ['nullable', 'string', 'max:20000'],
            'target_type' => ['required', Rule::in(['all', 'program'])],
            'study_program_ids' => ['nullable', 'array', 'required_if:target_type,program'],
            'study_program_ids.*' => ['integer', 'distinct', Rule::exists('study_programs', 'id')],
            'expires_at' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.Announcement::todayString()],
            'published_place' => ['nullable', 'string', 'max:100'],
            'is_pinned' => ['nullable', 'boolean'],
        ], [
            'category.in' => 'Kategori tidak tersedia untuk akun Anda.',
            'expires_at.after_or_equal' => 'Exp. Date tidak boleh sebelum hari ini.',
            'study_program_ids.required_if' => 'Pilih minimal satu prodi target.',
        ], [
            'category' => 'kategori', 'title' => 'judul', 'body' => 'isi', 'target_type' => 'target',
            'study_program_ids' => 'prodi target', 'expires_at' => 'Exp. Date', 'published_place' => 'tempat terbit',
        ])->validate();

        $programIds = $data['target_type'] === 'program'
            ? array_values(array_unique(array_map('intval', $data['study_program_ids'] ?? [])))
            : [];

        if ($actor->isCoordinator() && ($data['target_type'] !== 'program' || $programIds !== [(int) $actor->study_program_id])) {
            throw ValidationException::withMessages([
                'target_type' => 'Koordinator TA hanya dapat menargetkan pengumuman ke prodinya sendiri.',
            ]);
        }

        $attributes = [
            'category' => $data['category'],
            'title' => trim((string) ($data['title'] ?? '')),
            'content' => self::plainText((string) ($data['body'] ?? '')),
            'target_type' => $data['target_type'],
            'expires_at' => $data['expires_at'],
            'published_place' => trim((string) ($data['published_place'] ?? '')) ?: ($current?->published_place ?? (string) config('modul1.announcements.default_place', 'Sitoluama')),
        ];
        if (array_key_exists('is_pinned', $data) && $data['is_pinned'] !== null) {
            $attributes['is_pinned'] = (bool) $data['is_pinned'];
        }

        return [$attributes, $programIds];
    }

    private function assertPublishable(string $title, string $content, string $expiresAt): void
    {
        $errors = [];
        if (trim($title) === '') {
            $errors['title'] = 'Judul wajib diisi sebelum diterbitkan.';
        }
        if (trim($content) === '') {
            $errors['body'] = 'Isi pengumuman wajib diisi sebelum diterbitkan.';
        }
        if ($expiresAt < Announcement::todayString()) {
            $errors['expires_at'] = 'Exp. Date sudah lewat; perbarui sebelum diterbitkan.';
        }
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    /** @param list<int> $programIds */
    private function syncTargets(Announcement $a, array $programIds): void
    {
        AnnouncementTarget::query()->where('announcement_id', $a->id)->delete();
        if ($programIds !== []) {
            AnnouncementTarget::query()->insert(array_map(
                fn (int $id) => ['announcement_id' => $a->id, 'study_program_id' => $id],
                $programIds,
            ));
        }
    }

    private function notifyAudience(Announcement $a, User $actor): void
    {
        $recipients = User::query()->where('is_active', true)->whereKeyNot($actor->id)
            ->where('account_type', '!=', AccountType::Service->value)
            ->when($a->target_type === 'program', fn ($q) => $q->whereIn('study_program_id', $a->programIds()))
            ->pluck('id')->map(fn ($id) => (int) $id)->all();

        foreach (array_chunk($recipients, 500) as $chunk) {
            $this->notifications->notifyMany($chunk, new NotificationData(
                type: 'm1.announcement_published',
                title: '['.$a->categoryLabel().'] '.Str::limit($a->title, 120),
                body: Str::limit($a->content, 200),
                routeName: 'm1.announcements.show',
                routeParams: ['announcement' => $a->id],
                dedupeKey: "m1.announcement_published:{$a->id}",
                context: ['announcement_id' => $a->id],
            ));
        }
    }

    /** Teks polos: tag HTML dibuang, baris baru disamakan (Route API: body disanitasi). */
    public static function plainText(string $value): string
    {
        $text = strip_tags(str_replace(["\r\n", "\r"], "\n", $value));

        return trim((string) preg_replace("/\n{3,}/", "\n\n", $text));
    }
}
