# Spesifikasi Kontrak Publik Modul 1 v1.0 — 30 November 2026

Disusun 30 Nov 2026 · Kelompok 4 · Basis: ERD v1.8, Route API v3 (§17), Keputusan Struktur Repo 30 Nov (§3.5), SRS Rev30Nov (NFR-24, Bagian 5).
Menutup poin terbuka "daftar kontrak publik menunggu persetujuan Kelompok 5" (Keputusan §9 no. 2, Route API §19.3).

> **Status:** draf untuk disetujui tim Kelompok 4. Semua kode di dokumen ini sudah saya periksa **sintaksnya** (`php -l`, PHP 8.3), tetapi **belum dijalankan** terhadap Laravel 13, Pest, atau database. Bagian 9 mencatat yang belum terverifikasi.

---

## 1. Ringkasan

Kelompok 5 menyerahkan penentuan nama, metode, dan daftar kontrak kepada Kelompok 4. Jadi keputusan ada di dokumen ini, dan Kelompok 5 tidak perlu lagi memutuskan apa pun soal bentuk kontrak.

**Hasil:** 15 interface publik di 10 domain (`App\Contracts\Modul1\<Domain>`), 1 interface masukan dari Modul 2 (`App\Contracts\Modul2\Assessment\AssessmentStatusProvider`), versi **1.0.0**.

**Empat temuan yang mengubah dokumen sebelumnya:**

| # | Temuan | Akibat |
|---|---|---|
| 1 | Daftar di Keputusan §3.5 dan Route API v3 §17.1 **kurang tiga kontrak** yang dibutuhkan route Modul 2: ruangan untuk penjadwalan (F07.2), berkas sidang dari Modul 1 (F08.1), progres per peran dan kalender (F12.1–F12.3, F12.7) | Ditambah `RoomReader`, `DocumentReader`, `ProgressReader` |
| 2 | `FileAccessResolver` di Keputusan §3.5 tertulis kontrak **internal**, padahal Route API v3 §4.4 sudah menyebut Modul 2 mendaftarkan resolver-nya sendiri | Dipindah menjadi kontrak **publik** (Modul 2 yang mengimplementasikan) |
| 3 | Saya sebelumnya menulis kontrak dibekukan "sebelum Sprint 5". Padahal F06, F07.2–F07.4, dan F12.1–F12.3 Modul 2 ada di **Sprint 4** | v1.0.0 berlaku **mulai awal Sprint 4**. Sebelum fitur aslinya selesai, kontrak dijawab oleh **Fake** (bagian 5) |
| 4 | Route API memakai `{group}` dengan route model binding, padahal model `Group` privat milik Modul 1 (R2) | Modul 2 menerima `GroupSummary` (DTO), bukan model (bagian 2.5) |

**Yang membuat poin ini tidak perlu diperhatikan lagi:**

1. Nama, metode, DTO, dan kode kesalahan sudah ditetapkan (bagian 3).
2. Setiap route Modul 2 sudah dipetakan ke metode kontrak (bagian 4), jadi tidak ada kebutuhan yang tertinggal.
3. Kelompok 5 bisa langsung bekerja di Sprint 4 memakai Fake dan data contoh (bagian 5).
4. Perubahan setelah v1.0.0 dijaga tes otomatis dan aturan dua golongan, sehingga perubahan tambahan tidak perlu menunggu persetujuan (bagian 6).
5. Tindakan yang tersisa untuk Kelompok 5 hanya dua dan tidak menyangkut nama: mengimplementasikan `AssessmentStatusProvider` dan mendaftarkan `FileAccessResolver` untuk file milik Modul 2 (bagian 7).

---

## 2. Konvensi

### 2.1 Namespace, tipe, dan berkas

- Satu interface atau satu class per berkas. Blok kode di bawah menggabungkan satu domain supaya mudah dibaca. Setiap berkas asli diawali `<?php` dan `declare(strict_types=1);`.
- DTO dan enum berada di **namespace domain yang sama** dengan interface-nya (tanpa sub-folder `Data/`), supaya Kelompok 5 cukup satu `use` per domain. Ini mengubah Keputusan §7.1 (yang menulis `Data/`).
- Semua id bertipe `int` (kolom `BIGINT` di ERD v1.8). Uuid hanya untuk `notifications.id`, dan tidak keluar dari kontrak.
- Waktu bertipe `DateTimeImmutable` (zona WIB saat dikirim lewat API; di dalam kontrak mengikuti zona aplikasi).
- DTO `final readonly class`, tanpa Eloquent, tanpa `Collection`. Daftar bertipe `list<...>` (array).
- Enum `string`-backed. Nilai string-nya sama dengan nilai di ERD dan Route API.

### 2.2 Aturan pemakaian

| # | Aturan |
|---|---|
| K1 | Kontrak adalah **satu-satunya** jalur Modul 2 ke data dan layanan Modul 1. Modul 2 tidak memakai `App\Modules\Modul1` dan tidak membaca tabel Modul 1 (dipaksa tes Arch). Pengecualian tunggal: `App\Models\User` |
| K2 | Metode baca mengembalikan DTO, bukan model. Metode untuk halaman daftar mengembalikan **seluruh daftar dalam satu panggilan** (`summariesFor`, `forGroups`), supaya tidak terjadi N+1 |
| K3 | Setiap metode tulis atomik sendiri-sendiri. Pemanggil (orkestrator Modul 2) boleh membungkusnya dengan `DB::transaction`. Notifikasi dikirim setelah commit (`afterCommit`), jadi tidak terkirim bila transaksi pemanggil dibatalkan |
| K4 | Setiap metode yang menerima `$actorId` memeriksa hak aktor sendiri (pertahanan kedua setelah Policy Modul 2). Hak yang gagal melempar `NotAuthorizedException` |
| K5 | Kontrak tidak melakukan I/O ke luar aplikasi (tidak ada HTTP ke Modul 1) |
| K6 | Kode di `reasons[].code` dan `NotificationData::type` bersifat **opaque** bagi pemanggil. Modul 2 boleh menampilkan `message`, tetapi tidak boleh bercabang logika berdasarkan `code` kecuali yang tertulis eksplisit di dokumen ini. Menambah kode baru bukan perubahan yang merusak |
| K7 | Awalan `type` notifikasi: `m1.` untuk Modul 1 dan `m2.` untuk Modul 2 (mis. `m2.schedule.published`) |

### 2.3 Kesalahan dan kode HTTP

Semua kesalahan aturan bisnis adalah turunan `ContractException`. Validasi input (422) memakai `Illuminate\Validation\ValidationException` bawaan Laravel.

| Exception | HTTP | Dilempar saat |
|---|---|---|
| `ResourceNotFoundException` | 404 | Kelompok, tahap, file, periode, atau ruangan tidak ada |
| `NotAuthorizedException` | 403 | Aktor tidak berhak atas objek (file, kelompok, penetapan penguji) |
| `RuleViolationException` | 409 | Aturan status/bisnis dilanggar. Membawa `reasons[]` |
| `WindowClosedException` | 409 | Jendela kegiatan tutup (BR-38). Membawa `window` |
| `ExaminerConflictException` | 409 | Penguji melanggar BR-33 |
| `ValidationException` (Laravel) | 422 | Input salah, termasuk file (kolom `file`) |

Pemetaan ke respons Route API §3.4 dipasang satu kali di `bootstrap/app.php` (kode di 2.4).

### 2.4 Pemetaan kesalahan ke respons

```text
// bootstrap/app.php  →  ->withExceptions(function (Exceptions $exceptions) { ... })
$exceptions->render(function (ContractException $e, Request $request) {
    if (! $request->expectsJson()) {
        return response($e->getMessage(), $e->httpStatus());
    }
    return response()->json([
        'message' => $e->getMessage(),
        'reasons' => array_map(
            fn (Reason $r) => ['code' => $r->code, 'message' => $r->message, 'student_id' => $r->studentId],
            $e->reasons,
        ),
    ], $e->httpStatus());
});
```

### 2.5 Parameter route `{group}` untuk Modul 2

Route Modul 2 memakai `/groups/{group}/...`. Model `Group` privat milik Modul 1, jadi untuk route yang namanya berawalan `api.v1.m2.` dan `m2.`, binding `{group}` mengembalikan **`GroupSummary`** (DTO), bukan model. Controller dan Policy Modul 2 menerima `GroupSummary $group`. Binding dipasang oleh `Grouping` dan memeriksa awalan nama route:

```text
// Features/Grouping, dipanggil dari Modul1ServiceProvider::boot()
Route::bind('group', function (string $value, \Illuminate\Routing\Route $route) {
    $name = (string) $route->getName();
    if (str_starts_with($name, 'api.v1.m2.') || str_starts_with($name, 'm2.')) {
        return app(GroupAccessGate::class)->summary((int) $value);   // 404 bila tidak ada
    }
    return Group::query()->findOrFail($value);                        // route Modul 1: model
});
```

Cadangan bila ternyata nama route belum tersedia saat binding berjalan (belum diuji): ganti nama parameter di route Modul 2 menjadi `{groupId}` dan panggil `summary()` di controller.

---

## 3. Kontrak

Urutan: Common → Groups → Examiners → Timeline → Configuration → Files → Notifications → Announcements → MasterData → Documents → Readiness → Progress → (masukan) Assessment.

### 3.1 Common

```php
namespace App\Contracts\Modul1\Common;

final readonly class Reason
{
    public function __construct(
        public string $code,
        public string $message,
        public ?int $studentId = null,
    ) {}
}

abstract class ContractException extends \RuntimeException
{
    /** @param list<Reason> $reasons */
    public function __construct(
        string $message,
        public readonly array $reasons = [],
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }

    abstract public function httpStatus(): int;
}

final class ResourceNotFoundException extends ContractException
{
    public function httpStatus(): int
    {
        return 404;
    }
}

final class NotAuthorizedException extends ContractException
{
    public function httpStatus(): int
    {
        return 403;
    }
}

class RuleViolationException extends ContractException
{
    public function httpStatus(): int
    {
        return 409;
    }
}
```

### 3.2 Groups — `GroupAccessGate` (disediakan `Grouping`)

Peran pembimbing dan penguji hanya dihitung bila **aktif dan sudah dipublikasikan** (`group_lecturers.is_active`, `ta_groups.is_published`). Koordinator dikenali dari akun Koordinator dengan `study_program_id` sama dengan prodi kelompok. BAAF dikenali dari peran `baaf`.

```php
namespace App\Contracts\Modul1\Groups;

use App\Contracts\Modul1\Common\ResourceNotFoundException;

enum GroupRole: string
{
    case Member = 'member';
    case PrimarySupervisor = 'primary_supervisor';
    case SecondarySupervisor = 'secondary_supervisor';
    case Examiner1 = 'examiner_1';
    case Examiner2 = 'examiner_2';
    case Coordinator = 'coordinator';
    case Baaf = 'baaf';
}

final readonly class GroupMember
{
    public function __construct(
        public int $studentId,
        public string $name,
        public string $username,
    ) {}
}

final readonly class GroupLecturer
{
    public function __construct(
        public int $lecturerId,
        public string $name,
        public GroupRole $role,
    ) {}
}

final readonly class GroupSummary
{
    /**
     * @param list<GroupMember>   $members   anggota aktif
     * @param list<GroupLecturer> $lecturers pembimbing dan penguji aktif
     */
    public function __construct(
        public int $id,
        public string $name,
        public string $officialCode,
        public int $studyProgramId,
        public int $periodId,
        public ?string $currentTitle,
        public string $roomStage,
        public bool $supervisorsPublished,
        public array $members,
        public array $lecturers,
    ) {}
}

interface GroupAccessGate
{
    /** @return list<GroupRole> kosong = tidak punya hubungan dengan kelompok */
    public function rolesIn(int $groupId, int $userId): array;

    public function isMember(int $groupId, int $userId): bool;

    public function isPrimarySupervisor(int $groupId, int $userId): bool;

    public function isSecondarySupervisor(int $groupId, int $userId): bool;

    public function isExaminer(int $groupId, int $userId): bool;

    public function isCoordinatorOf(int $groupId, int $userId): bool;

    /** @throws ResourceNotFoundException */
    public function summary(int $groupId): GroupSummary;

    /** @return list<GroupSummary> kelompok tempat pengguna berperan (anggota/pembimbing/penguji) */
    public function summariesFor(int $userId, ?int $periodId = null): array;
}
```

Contoh Policy Modul 2:

```php
namespace App\Modules\Modul2\Features\Submissions\Policies;

use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Contracts\Modul1\Groups\GroupSummary;
use App\Models\User;

final class AssessmentSubmissionPolicy
{
    public function __construct(private readonly GroupAccessGate $gate) {}

    public function submitAssessment(User $user, GroupSummary $group): bool
    {
        return $this->gate->isMember($group->id, $user->id);
    }

    public function fillReadiness(User $user, GroupSummary $group): bool
    {
        return $this->gate->isPrimarySupervisor($group->id, $user->id);
    }
}
```

### 3.3 Examiners — `ExaminerCandidateProvider`, `ExaminerAssignmentService` (disediakan `Grouping`)

Aturan: `assign` mengganti penguji aktif sebelumnya (mencabut baris lama, menambah baris baru) dalam satu transaksi. Pelaku harus Koordinator prodi kelompok. Penguji harus dosen aktif di prodi yang sama, bukan pembimbing kelompok itu (BR-33), dan Penguji 1 ≠ Penguji 2. **Modul 2 bertanggung jawab melarang penggantian penguji setelah jadwal dipublikasikan**; kontrak ini tidak mengetahui jadwal.

```php
namespace App\Contracts\Modul1\Examiners;

use App\Contracts\Modul1\Common\NotAuthorizedException;
use App\Contracts\Modul1\Common\ResourceNotFoundException;
use App\Contracts\Modul1\Common\RuleViolationException;
use DateTimeImmutable;
use Illuminate\Validation\ValidationException;

final readonly class ExaminerCandidate
{
    public function __construct(
        public int $lecturerId,
        public string $name,
        public string $username,
        public int $activeExaminingCount,
    ) {}
}

final readonly class ExaminerAssignment
{
    public function __construct(
        public int $groupId,
        public int $examiner1Id,
        public int $examiner2Id,
        public int $assignedBy,
        public DateTimeImmutable $assignedAt,
    ) {}
}

final class ExaminerConflictException extends RuleViolationException {}

interface ExaminerCandidateProvider
{
    /**
     * Dosen aktif prodi kelompok, tanpa Pembimbing 1/2 kelompok itu, urut nama.
     *
     * @return list<ExaminerCandidate>
     * @throws ResourceNotFoundException
     */
    public function candidatesFor(int $groupId): array;
}

interface ExaminerAssignmentService
{
    /**
     * @throws ExaminerConflictException  penguji adalah pembimbing kelompok (BR-33)
     * @throws NotAuthorizedException     aktor bukan Koordinator prodi kelompok
     * @throws ResourceNotFoundException  kelompok tidak ada
     * @throws ValidationException        Penguji 1 = Penguji 2, atau bukan dosen aktif prodi
     */
    public function assign(int $groupId, int $examiner1Id, int $examiner2Id, int $actorId): ExaminerAssignment;

    public function current(int $groupId): ?ExaminerAssignment;
}
```

### 3.4 Timeline — `TimelineWindowService` (disediakan `Timeline`)

Fase `Normal` dan `Extra` sama-sama dianggap **terbuka** oleh `isOpen` dan `assertOpen`; `phase` memberi tahu yang mana (asumsi bagian 9).

```php
namespace App\Contracts\Modul1\Timeline;

use App\Contracts\Modul1\Common\ResourceNotFoundException;
use App\Contracts\Modul1\Common\RuleViolationException;
use DateTimeImmutable;

enum WindowPhase: string
{
    case NotOpen = 'not_open';
    case Normal = 'normal';
    case Extra = 'extra';
    case Closed = 'closed';
}

final readonly class ActivityWindow
{
    public function __construct(
        public int $activityId,
        public string $name,
        public string $activityType,
        public ?int $stageId,
        public int $weekNumber,
        public ?DateTimeImmutable $normalOpenAt,
        public ?DateTimeImmutable $normalCloseAt,
        public ?DateTimeImmutable $extraOpenAt,
        public ?DateTimeImmutable $extraCloseAt,
        public WindowPhase $phase,
    ) {}
}

final class WindowClosedException extends RuleViolationException
{
    public function __construct(public readonly ActivityWindow $window, string $message)
    {
        parent::__construct($message);
    }
}

interface TimelineWindowService
{
    /**
     * Kegiatan utama tahap (kegiatan pertama bertipe `ta_activity` pada tahap itu)
     * di periode kelompok.
     *
     * @throws ResourceNotFoundException tahap tanpa kegiatan di timeline
     */
    public function windowForStage(int $groupId, int $stageId, ?DateTimeImmutable $at = null): ActivityWindow;

    /** @return list<ActivityWindow> semua kegiatan pada tahap itu, urut minggu */
    public function activitiesForStage(int $groupId, int $stageId): array;

    public function isOpen(int $groupId, int $stageId, ?DateTimeImmutable $at = null): bool;

    /** @throws WindowClosedException */
    public function assertOpen(int $groupId, int $stageId, ?DateTimeImmutable $at = null): void;

    /** @return list<ActivityWindow> kegiatan prodi yang beririsan dengan rentang (untuk kalender) */
    public function between(int $periodId, DateTimeImmutable $from, DateTimeImmutable $to): array;
}
```

### 3.5 Configuration — `ConfigurationReader` (disediakan `Configuration`; isi bobot dan skala dari `Grading`)

`snapshotForGroup` membaca `ta_groups.config_snapshot` (BR-36), **bukan** konfigurasi terbaru. Bentuk JSON snapshot milik Modul 1; Modul 2 hanya melihat DTO ini. `requiredDocumentsForStage` membaca konfigurasi periode kelompok saat ini (bukan snapshot).

Bentuk `rubric` ditetapkan di sini (karena Kelompok 5 menyerahkannya): larik objek `{label, description?, max_score}`. Fitur `Grading` memvalidasi bentuk ini saat menyimpan, dan seeder memakainya.

```php
namespace App\Contracts\Modul1\Configuration;

use App\Contracts\Modul1\Common\ResourceNotFoundException;

final readonly class AssessorShare
{
    public function __construct(
        public string $assessorRole,
        public float $percent,
    ) {}
}

final readonly class RubricCriterion
{
    public function __construct(
        public string $label,
        public ?string $description,
        public float $maxScore,
    ) {}
}

final readonly class AssessmentComponent
{
    /**
     * @param list<AssessorShare>   $shares
     * @param list<RubricCriterion> $rubric
     */
    public function __construct(
        public int $id,
        public ?int $parentId,
        public string $phase,
        public string $name,
        public float $weightPercent,
        public string $responsibleRole,
        public array $shares,
        public array $rubric,
    ) {}
}

final readonly class ApprovalStep
{
    public function __construct(
        public int $order,
        public string $approverRole,
    ) {}
}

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

final readonly class GradeBand
{
    public function __construct(
        public string $letter,
        public float $gradePoint,
        public float $minScore,
        public float $maxScore,
        public bool $isMinPass,
        public bool $isMaxExtraWindow,
    ) {}
}

final readonly class ResultClassification
{
    public function __construct(
        public int $id,
        public string $name,
        public ?string $description,
        public int $order,
    ) {}
}

final readonly class GroupConfigSnapshot
{
    /**
     * @param array<string,mixed>        $parameters parameter prodi (informatif)
     * @param list<StageConfig>          $stages
     * @param list<GradeBand>            $gradeScale
     * @param list<ResultClassification> $classifications
     */
    public function __construct(
        public int $groupId,
        public int $version,
        public array $parameters,
        public array $stages,
        public array $gradeScale,
        public array $classifications,
    ) {}

    /** @throws ResourceNotFoundException */
    public function stage(int $stageId): StageConfig
    {
        foreach ($this->stages as $stage) {
            if ($stage->id === $stageId) {
                return $stage;
            }
        }

        throw new ResourceNotFoundException("Tahap $stageId tidak ada di snapshot kelompok {$this->groupId}.");
    }

    public function gradeFor(float $score): ?GradeBand
    {
        foreach ($this->gradeScale as $band) {
            if ($score >= $band->minScore && $score <= $band->maxScore) {
                return $band;
            }
        }

        return null;
    }
}

final readonly class RequiredDocument
{
    /** @param list<string> $allowedFormats mis. ['pdf', 'docx'] */
    public function __construct(
        public int $id,
        public int $stageId,
        public string $name,
        public array $allowedFormats,
        public int $maxSizeMb,
        public string $scope,
        public bool $isRequired,
        public ?float $turnitinLimit,
        public ?float $genaiLimit,
    ) {}
}

interface ConfigurationReader
{
    /** @throws ResourceNotFoundException */
    public function snapshotForGroup(int $groupId): GroupConfigSnapshot;

    /**
     * @return list<RequiredDocument> hanya yang aktif
     * @throws ResourceNotFoundException
     */
    public function requiredDocumentsForStage(int $groupId, int $stageId): array;
}
```

### 3.6 Files — `FileStorageService`, `FileAccessService`, `FileAccessResolver` (disediakan `Files`)

`store` memvalidasi file (MIME asli, ekstensi, ukuran), membentuk nama internal `NIM_Tahap_Jenis_vN`, menyimpan berkas, dan mencatat baris `files`. Baris `files` ikut transaksi pemanggil; berkas fisik yatim akibat rollback dibersihkan job berkala (asumsi bagian 9).

`FileAccessService` menanyai semua `FileAccessResolver` (tag `modul1.file_access`) sampai satu mengenali file itu. Tidak ada yang mengenali = `ResourceNotFoundException`. **Kelompok 5 mendaftarkan resolver untuk setiap tabel Modul 2 yang memegang `file_id`** (lembar nilai terlampir, revisi, artefak akhir, surat kelulusan, SPM, berita acara).

```php
namespace App\Contracts\Modul1\Files;

use App\Contracts\Modul1\Common\NotAuthorizedException;
use App\Contracts\Modul1\Common\ResourceNotFoundException;
use DateTimeImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

enum FileAction: string
{
    case View = 'view';
    case Download = 'download';
}

final readonly class FileRule
{
    /** @param list<string> $extensions huruf kecil, tanpa titik */
    public function __construct(
        public array $extensions,
        public int $maxSizeMb = 10,
    ) {}

    public static function pdfOnly(int $maxSizeMb = 10): self
    {
        return new self(['pdf'], $maxSizeMb);
    }

    /** Dari kolom `required_documents.allowed_formats`, mis. "pdf,docx". */
    public static function fromAllowedFormats(string $allowedFormats, int $maxSizeMb): self
    {
        $extensions = array_values(array_filter(array_map(
            static fn (string $e): string => strtolower(trim($e, " .\t")),
            explode(',', $allowedFormats),
        )));

        return new self($extensions, $maxSizeMb);
    }
}

final readonly class FileStoreRequest
{
    /**
     * @param string $kind label jenis untuk nama berkas, mis. 'spm_siap_maju', 'revisi'
     */
    public function __construct(
        public int $uploadedBy,
        public string $kind,
        public FileRule $rule,
        public ?int $groupId = null,
        public ?int $stageId = null,
        public ?int $ownerUserId = null,
    ) {}
}

final readonly class FileMetadata
{
    public function __construct(
        public int $id,
        public string $originalName,
        public string $storedName,
        public string $mimeType,
        public int $size,
        public string $checksumSha256,
        public int $version,
        public bool $isActive,
        public int $uploadedBy,
        public ?int $groupId,
        public ?int $stageId,
        public DateTimeImmutable $uploadedAt,
    ) {}
}

final readonly class SignedFileUrl
{
    public function __construct(
        public string $url,
        public DateTimeImmutable $expiresAt,
    ) {}
}

interface FileStorageService
{
    /** @throws ValidationException kolom `file` */
    public function store(UploadedFile $file, FileStoreRequest $request): FileMetadata;

    /**
     * Versi baru dari file yang sama; versi lama menjadi tidak aktif.
     *
     * @throws ValidationException
     * @throws NotAuthorizedException
     * @throws ResourceNotFoundException
     */
    public function replace(int $fileId, UploadedFile $file, int $actorId): FileMetadata;

    /** @throws ValidationException */
    public function validate(UploadedFile $file, FileRule $rule): void;
}

interface FileAccessService
{
    /**
     * @throws ResourceNotFoundException
     * @throws NotAuthorizedException
     */
    public function metadata(int $fileId, int $userId): FileMetadata;

    public function canView(int $fileId, int $userId): bool;

    public function canDownload(int $fileId, int $userId): bool;

    /**
     * URL bertanda tangan, berlaku 5 menit (BR-42).
     *
     * @throws ResourceNotFoundException
     * @throws NotAuthorizedException
     */
    public function downloadUrl(int $fileId, int $userId): SignedFileUrl;

    /** @throws ResourceNotFoundException @throws NotAuthorizedException */
    public function previewUrl(int $fileId, int $userId): SignedFileUrl;
}

/** Diimplementasikan fitur pemilik file. Modul 2 mendaftarkannya lewat tag `modul1.file_access`. */
interface FileAccessResolver
{
    /** null = file ini bukan milik fitur saya; true/false = keputusan hak akses. */
    public function resolve(int $fileId, int $userId, FileAction $action): ?bool;
}
```

### 3.7 Notifications — `NotificationService` (disediakan `Notifications`)

Hanya notifikasi in-app (tanpa email). Tujuan dinyatakan dengan **nama route**, bukan URL, supaya tidak rusak bila URL web berubah. `dedupeKey` mencegah notifikasi ganda (mis. pengingat scheduler): notifikasi dengan kunci sama untuk pengguna yang sama tidak dibuat dua kali.

```php
namespace App\Contracts\Modul1\Notifications;

use App\Contracts\Modul1\Groups\GroupRole;

final readonly class NotificationData
{
    /**
     * @param array<string,scalar|null> $routeParams
     * @param array<string,mixed>       $context     data tambahan, disimpan di kolom `data`
     */
    public function __construct(
        public string $type,
        public string $title,
        public string $body,
        public string $routeName,
        public array $routeParams = [],
        public ?int $groupId = null,
        public ?string $dedupeKey = null,
        public array $context = [],
    ) {}
}

interface NotificationService
{
    public function notify(int $userId, NotificationData $data): void;

    /** @param list<int> $userIds */
    public function notifyMany(array $userIds, NotificationData $data): void;

    /**
     * Ke semua pengguna yang berperan tertentu pada kelompok, mis. [Member, PrimarySupervisor].
     *
     * @param list<GroupRole> $roles
     */
    public function notifyGroup(int $groupId, array $roles, NotificationData $data): void;
}
```

### 3.8 Announcements — `AnnouncementService` (disediakan `Announcements`)

Dipakai untuk SK Penguji dan berita acara umum. Pelaku harus Koordinator atau BAAF. Lampiran divalidasi PDF ≤ 10 MB. `studyProgramIds` kosong berarti semua prodi.

```php
namespace App\Contracts\Modul1\Announcements;

use App\Contracts\Modul1\Common\NotAuthorizedException;
use DateTimeImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

final readonly class AnnouncementDraft
{
    /** @param list<int> $studyProgramIds */
    public function __construct(
        public string $category,
        public string $title,
        public string $body,
        public DateTimeImmutable $expiresAt,
        public array $studyProgramIds = [],
        public bool $pinned = false,
    ) {}
}

final readonly class AnnouncementRef
{
    public function __construct(
        public int $id,
        public string $title,
        public DateTimeImmutable $publishedAt,
    ) {}
}

interface AnnouncementService
{
    /**
     * @throws NotAuthorizedException
     * @throws ValidationException
     */
    public function publish(AnnouncementDraft $draft, ?UploadedFile $attachment, int $actorId): AnnouncementRef;
}
```

### 3.9 MasterData — `PeriodReader`, `RoomReader` (disediakan `MasterData`)

```php
namespace App\Contracts\Modul1\MasterData;

use App\Contracts\Modul1\Common\ResourceNotFoundException;
use DateTimeImmutable;

final readonly class StudyProgramData
{
    public function __construct(
        public int $id,
        public string $code,
        public string $name,
        public bool $isActive,
    ) {}
}

final readonly class PeriodData
{
    public function __construct(
        public int $id,
        public int $studyProgramId,
        public string $name,
        public string $semester,
        public DateTimeImmutable $startDate,
        public DateTimeImmutable $endDate,
        public bool $isActive,
    ) {}
}

final readonly class RoomData
{
    public function __construct(
        public int $id,
        public string $name,
        public string $location,
        public int $capacity,
        public bool $isActive,
    ) {}
}

interface PeriodReader
{
    public function activePeriod(int $studyProgramId): ?PeriodData;

    public function find(int $periodId): ?PeriodData;

    /** @return list<PeriodData> terbaru dulu */
    public function forStudyProgram(int $studyProgramId): array;

    /** @throws ResourceNotFoundException */
    public function studyProgram(int $studyProgramId): StudyProgramData;

    /** @return list<StudyProgramData> */
    public function studyPrograms(bool $activeOnly = true): array;
}

interface RoomReader
{
    /** @return list<RoomData> urut nama */
    public function all(bool $activeOnly = true): array;

    public function find(int $roomId): ?RoomData;
}
```

### 3.10 Documents — `DocumentReader` (disediakan `Documents`)

Untuk berkas sidang (F08.1) dan tautan bukti pada Surat Siap Maju (F06.3). Hanya membaca. File diunduh lewat `FileAccessService::downloadUrl`.

```php
namespace App\Contracts\Modul1\Documents;

enum SubmissionStatus: string
{
    case NotUploaded = 'not_uploaded';
    case PendingReview = 'pending_review';
    case Approved = 'approved';
    case RevisionNeeded = 'revision_needed';
}

final readonly class SimilarityResult
{
    /** @param string $validation 'pending' | 'pass' | 'fail' (divalidasi Koordinator TA) */
    public function __construct(
        public ?float $turnitinPercent,
        public ?float $genaiPercent,
        public bool $exceedsLimit,
        public string $validation,
        public ?int $turnitinProofFileId,
        public ?int $genaiProofFileId,
    ) {}
}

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

interface DocumentReader
{
    /**
     * Seluruh item checklist tahap, termasuk yang belum diunggah.
     *
     * @return list<SubmittedDocument>
     */
    public function forStage(int $groupId, int $stageId): array;
}
```

### 3.11 Readiness — `ReadinessService` (disediakan `Readiness`)

`evaluate` selalu menghitung ulang dari data terkini (tidak menyimpan hasil). Modul 2 memanggilnya ulang di server saat pengajuan (F06.2); hasil di layar tidak dipercaya. Modul 2 hanya boleh bergantung pada `ready`, `members[].ready`, dan `reasons[].message`; `code` bersifat opaque (K6).

```php
namespace App\Contracts\Modul1\Readiness;

use App\Contracts\Modul1\Common\Reason;
use App\Contracts\Modul1\Common\ResourceNotFoundException;
use DateTimeImmutable;

final readonly class ReadinessCheck
{
    /** @param list<int> $evidenceFileIds bukti yang mendukung syarat ini */
    public function __construct(
        public string $code,
        public string $label,
        public bool $passed,
        public ?string $detail,
        public array $evidenceFileIds = [],
    ) {}
}

final readonly class MemberReadiness
{
    /** @param list<ReadinessCheck> $checks */
    public function __construct(
        public int $studentId,
        public string $name,
        public bool $ready,
        public array $checks,
    ) {}
}

final readonly class GroupReadiness
{
    /**
     * @param list<MemberReadiness> $members
     * @param list<Reason>          $reasons syarat yang gagal, siap dipakai sebagai `reasons[]` HTTP 409
     */
    public function __construct(
        public int $groupId,
        public int $stageId,
        public bool $ready,
        public array $members,
        public array $reasons,
        public DateTimeImmutable $evaluatedAt,
    ) {}
}

interface ReadinessService
{
    /** @throws ResourceNotFoundException */
    public function evaluate(int $groupId, int $stageId): GroupReadiness;
}
```

### 3.12 Progress — `ProgressReader` (disediakan `Monitoring`)

Untuk dashboard progres (F12.1–F12.3), peringatan dini (F12.5), dan kalender (F12.7). Data progres sisi Modul 1 saja; Modul 2 menambahkan status asesmennya sendiri.

```php
namespace App\Contracts\Modul1\Progress;

use DateTimeImmutable;

final readonly class GuidanceProgress
{
    public function __construct(
        public int $validCount,
        public int $minimum,
    ) {}
}

final readonly class GroupProgress
{
    public function __construct(
        public int $groupId,
        public string $groupName,
        public string $officialCode,
        public ?string $currentTitle,
        public string $roomStage,
        public bool $supervisorsPublished,
        public GuidanceProgress $guidance,
        public ?DateTimeImmutable $lastGuidanceAt,
        public ?DateTimeImmutable $lastWeeklyReportAt,
        public int $missingWeeklyReports,
        public bool $isInactive,
    ) {}
}

final readonly class CalendarEvent
{
    /**
     * @param string                    $type        'guidance' | 'timeline'
     * @param array<string,scalar|null> $routeParams
     */
    public function __construct(
        public string $type,
        public string $title,
        public DateTimeImmutable $startsAt,
        public ?DateTimeImmutable $endsAt,
        public ?int $groupId,
        public string $routeName,
        public array $routeParams = [],
    ) {}
}

interface ProgressReader
{
    /** null bila mahasiswa belum dipetakan ke kelompok */
    public function forStudent(int $userId): ?GroupProgress;

    /** @return list<GroupProgress> kelompok bimbingan dan ujian dosen */
    public function forLecturer(int $userId): array;

    /** @return list<GroupProgress> */
    public function forCoordinator(int $studyProgramId, ?int $periodId = null, ?int $stageId = null): array;

    /** @return list<CalendarEvent> bimbingan terkonfirmasi dan kegiatan timeline untuk pengguna */
    public function calendarFor(int $userId, DateTimeImmutable $from, DateTimeImmutable $to): array;
}
```

### 3.13 Assessment — `AssessmentStatusProvider` (masukan; **disediakan Kelompok 5**)

Dibaca `Dashboard` dan `Workspace` Modul 1 untuk menampilkan kemajuan tahap. Sampai Kelompok 5 mendaftarkannya, Modul 1 memakai `NullAssessmentStatusProvider` (semua tahap `NotStarted`), jadi Modul 1 tidak terblokir. Bentuk ini ditetapkan Kelompok 4; Kelompok 5 hanya mengimplementasikan.

```php
namespace App\Contracts\Modul2\Assessment;

use DateTimeImmutable;

enum AssessmentPhase: string
{
    case NotStarted = 'not_started';
    case Submitted = 'submitted';
    case Scheduled = 'scheduled';
    case Held = 'held';
    case Revision = 'revision';
    case Completed = 'completed';
}

final readonly class StageAssessmentStatus
{
    public function __construct(
        public int $groupId,
        public int $stageId,
        public AssessmentPhase $phase,
        public ?DateTimeImmutable $scheduledAt,
        public ?string $resultLabel,
    ) {}
}

interface AssessmentStatusProvider
{
    /** @return list<StageAssessmentStatus> */
    public function forGroup(int $groupId): array;

    /**
     * @param  list<int> $groupIds
     * @return array<int, list<StageAssessmentStatus>> dikunci `groupId`
     */
    public function forGroups(array $groupIds): array;
}
```

---

## 4. Pemetaan route Modul 2 ke kontrak

Sumber: Route API v2/v3 bagian 10–16 dan §19.2. Kolom "Sprint K5" adalah sprint pertama fitur Modul 2 itu (dari §19.2). "Asli siap" adalah sprint fitur Modul 1 yang mengimplementasikan kontrak (dari Keputusan §3.2). Selama belum siap, kontrak dijawab Fake.

| Fitur Modul 2 | Endpoint | Metode kontrak yang dipakai | Sprint K5 |
|---|---|---|---|
| F06.1, F06.2 | `assessment-eligibility`, `POST assessment-submissions` | `GroupAccessGate::isMember`, `ReadinessService::evaluate`, `TimelineWindowService::assertOpen` | S4 |
| F06.3 | `readiness-data`, `readiness-statement` | `ReadinessService::evaluate` (bukti), `DocumentReader::forStage`, `GroupAccessGate::isPrimarySupervisor`, `FileStorageService::store` | S4 |
| F06.4–F06.7 | verifikasi, approve, reject, resubmit, daftar | `ConfigurationReader::snapshotForGroup` (rantai approval), `NotificationService::notify` | S4 |
| F07.1 | `examiner-candidates`, `PUT examiners` | `ExaminerCandidateProvider::candidatesFor`, `ExaminerAssignmentService::assign` | S5 |
| F07.2, F07.3 | `POST assessment-schedules` | `RoomReader::find/all`, `GroupAccessGate::summary`, `PeriodReader::find` | S4 |
| F07.4 | `publish` | `NotificationService::notifyGroup` | S4 |
| F07.5 | `exports/examiner-sk` + SK | `AnnouncementService::publish` | S6 |
| F00.9 | tanda tangan, verifikasi QR | `GroupAccessGate::rolesIn`, `FileStorageService::store` | S5 |
| F08.1 | `.../documents` | `DocumentReader::forStage`, `FileAccessService::downloadUrl` | S5 |
| F08.3–F08.7 | masukan, lembar nilai, keputusan | `GroupAccessGate::rolesIn`, `ConfigurationReader::snapshotForGroup` (rubrik, bobot, skala, klasifikasi) | S5 |
| F08.2 | daftar hadir | `GroupAccessGate::summary` | S5 |
| F09.1–F09.5 | revisi | `GroupAccessGate`, `FileStorageService::store/replace`, `TimelineWindowService::windowForStage` (tenggat), `NotificationService` | S5–S6 |
| F10.1–F10.6 | nilai akhir | `ConfigurationReader::snapshotForGroup` (`gradeFor`, bobot), `GroupAccessGate::summary` | S6 |
| F11.1–F11.5 | artefak, surat kelulusan | `ConfigurationReader::requiredDocumentsForStage`, `FileStorageService`, `FileAccessService`, `NotificationService` | S6 |
| F12.1–F12.3 | `progress/*` | `ProgressReader::forStudent/forLecturer/forCoordinator`, `AssessmentStatusProvider` (arah sebaliknya) | S4 |
| F12.5 | peringatan dini | `ProgressReader::forCoordinator` (`isInactive`, `guidance`) | Should |
| F12.7 | `calendar` | `ProgressReader::calendarFor`, `TimelineWindowService::between` | Should |
| Semua | `/groups/{group}/...` | `GroupAccessGate`, binding `GroupSummary` (2.5) | S4 |
| Semua unggah/unduh | — | `FileStorageService`, `FileAccessService`, `FileAccessResolver` (K5 mengimplementasikan) | S4 |

**Asli siap (Modul 1):** `GroupAccessGate` S4 · `TimelineWindowService` S4 · `PeriodReader`/`RoomReader` S4 · `ConfigurationReader` S4 (rantai approval), bobot dan rubrik S5, skala dan klasifikasi S6 · `FileStorageService`/`FileAccessService` S5 (versi sederhana S4) · `NotificationService` S5 · `ExaminerCandidateProvider`/`ExaminerAssignmentService` S5 · `AnnouncementService` S5 · `DocumentReader` S6 · `ReadinessService` S6 · `ProgressReader` S6.

Akibatnya, **Fake dipakai K5 di Sprint 4** untuk: `ReadinessService`, `ProgressReader`, `DocumentReader`, `FileStorageService`, `NotificationService`, dan bagian `ConfigurationReader` yang belum ada (bobot, rubrik, skala).

---

## 5. Fake, data contoh, dan skenario

Tujuan: Kelompok 5 bekerja penuh di Sprint 4 tanpa menunggu implementasi asli, dan perilaku kontrak sama sebelum dan sesudah diganti.

### 5.1 Dua lapis

| Lapis | Isi | Dipakai | Kapan |
|---|---|---|---|
| **Fake** | Class `Fake*` di `app/Contracts/Modul1/Fakes/` yang mengembalikan DTO tetap dari `SampleData`, tanpa database | Pengembangan dan tes Modul 2 | Hari pertama |
| **Seeder** | `ContractSampleSeeder` mengisi database dengan skenario yang sama (id yang sama) | Implementasi asli Modul 1 yang sudah jadi | Awal Sprint 4 (sesuai SRS Bagian 5) |

Fake hanya aktif untuk kontrak yang **belum punya implementasi asli**. Implementasi asli selalu menang. Mode `MODUL1_CONTRACTS=fake` memaksa semua kontrak memakai Fake (mis. untuk tes Modul 2 yang tidak memerlukan database).

### 5.2 Pendaftaran Fake

Provider ini ada di `App\Shared`, mendaftarkan Fake **setelah** semua provider fitur selesai `register()` (karena itu memakai `boot()`).

```php
namespace App\Shared\Providers;

use App\Contracts\Modul1\Announcements\AnnouncementService;
use App\Contracts\Modul1\Configuration\ConfigurationReader;
use App\Contracts\Modul1\Documents\DocumentReader;
use App\Contracts\Modul1\Examiners\ExaminerAssignmentService;
use App\Contracts\Modul1\Examiners\ExaminerCandidateProvider;
use App\Contracts\Modul1\Fakes;
use App\Contracts\Modul1\Files\FileAccessService;
use App\Contracts\Modul1\Files\FileStorageService;
use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Contracts\Modul1\MasterData\PeriodReader;
use App\Contracts\Modul1\MasterData\RoomReader;
use App\Contracts\Modul1\Notifications\NotificationService;
use App\Contracts\Modul1\Progress\ProgressReader;
use App\Contracts\Modul1\Readiness\ReadinessService;
use App\Contracts\Modul1\Timeline\TimelineWindowService;
use Illuminate\Support\ServiceProvider;

final class Modul1ContractFallbackProvider extends ServiceProvider
{
    /** @var array<class-string, class-string> */
    private const FAKES = [
        GroupAccessGate::class => Fakes\FakeGroupAccessGate::class,
        ExaminerCandidateProvider::class => Fakes\FakeExaminerCandidateProvider::class,
        ExaminerAssignmentService::class => Fakes\FakeExaminerAssignmentService::class,
        TimelineWindowService::class => Fakes\FakeTimelineWindowService::class,
        ConfigurationReader::class => Fakes\FakeConfigurationReader::class,
        FileStorageService::class => Fakes\FakeFileStorageService::class,
        FileAccessService::class => Fakes\FakeFileAccessService::class,
        NotificationService::class => Fakes\FakeNotificationService::class,
        AnnouncementService::class => Fakes\FakeAnnouncementService::class,
        PeriodReader::class => Fakes\FakePeriodReader::class,
        RoomReader::class => Fakes\FakeRoomReader::class,
        DocumentReader::class => Fakes\FakeDocumentReader::class,
        ReadinessService::class => Fakes\FakeReadinessService::class,
        ProgressReader::class => Fakes\FakeProgressReader::class,
    ];

    public function boot(): void
    {
        $forceFake = config('modul1.contracts') === 'fake';

        foreach (self::FAKES as $contract => $fake) {
            if ($forceFake || ! $this->app->bound($contract)) {
                $this->app->bind($contract, $fake);
            }
        }
    }
}
```

`config/modul1.php` berisi `'contracts' => env('MODUL1_CONTRACTS', 'auto')`. Daftarkan provider ini **setelah** `Modul1ServiceProvider` di `bootstrap/providers.php`.

### 5.3 Skenario contoh (id tetap)

Dipakai bersama oleh Fake dan `ContractSampleSeeder`. Prodi id 1 (`S1IF`), periode aktif id 1 (`2026/2027`), tahap Sempro id 1 dan Sidang TA-II id 2.

| Kelompok | Keadaan | Untuk menguji di Modul 2 |
|---|---|---|
| id 1, `TAIF-1` | Pembimbing sudah dipublikasikan; bimbingan 8 dari 8; dokumen disetujui; Turnitin/GenAI lulus; `ready = true`; jendela Normal terbuka | Jalur sukses F06: gate lolos, rantai approval, penjadwalan, notifikasi |
| id 2, `TAIF-2` | Bimbingan 6 dari 8; Turnitin belum divalidasi; `ready = false` dengan 2 `reasons` | Gate gagal 409 + `reasons[]`, pengajuan ditolak |
| id 3, `TAIF-3` | Pembimbing **belum** dipublikasikan; belum punya penguji | Akses terbatas, `rolesIn` tanpa peran dosen |
| id 4, `TAIF-4` | Jendela kegiatan Normal sudah tutup, jendela Tambahan terbuka; sudah punya penguji | `WindowClosedException`, `phase = Extra`, `ExaminerAssignment` sudah ada |

Pengguna contoh: mahasiswa M1–M3 di `TAIF-1`; dosen D1 (Pembimbing 1 `TAIF-1`), D2 (Pembimbing 2), D3 dan D4 (calon penguji); Koordinator K1 (prodi 1); BAAF B1. Kasus BR-33: `assign(1, D1, D3, K1)` harus `ExaminerConflictException` karena D1 pembimbing `TAIF-1`.

### 5.4 Tes kontrak yang sama untuk Fake dan implementasi asli

Satu berkas tes dijalankan terhadap Fake dan implementasi asli (bila sudah terikat). Ini yang menjaga Fake tidak menyimpang dari yang asli.

```php
use App\Contracts\Modul1\Examiners\ExaminerAssignmentService;
use App\Contracts\Modul1\Examiners\ExaminerConflictException;
use App\Contracts\Modul1\Fakes\FakeExaminerAssignmentService;

function examinerService(string $impl): ExaminerAssignmentService
{
    if ($impl === 'fake') {
        return new FakeExaminerAssignmentService();
    }

    $real = app(ExaminerAssignmentService::class);

    if ($real instanceof FakeExaminerAssignmentService) {
        test()->markTestSkipped('Implementasi asli ExaminerAssignmentService belum ada.');
    }

    return $real;
}

it('menolak pembimbing kelompok sebagai penguji (BR-33)', function (string $impl) {
    $service = examinerService($impl);

    expect(fn () => $service->assign(groupId: 1, examiner1Id: 101, examiner2Id: 103, actorId: 201))
        ->toThrow(ExaminerConflictException::class);
})->with(['fake', 'real']);

it('menyimpan dua penguji yang valid', function (string $impl) {
    $assignment = examinerService($impl)->assign(groupId: 3, examiner1Id: 103, examiner2Id: 104, actorId: 201);

    expect($assignment->examiner1Id)->toBe(103)
        ->and($assignment->examiner2Id)->toBe(104);
})->with(['fake', 'real']);
```

Id pengguna di atas (101 = D1, 103 = D3, 104 = D4, 201 = K1) adalah penetapan `SampleData`; sesuaikan dengan id yang dipakai seeder.

---

## 6. Pembekuan dan aturan perubahan

### 6.1 Tes permukaan kontrak (kunci v1.0.0)

Tes ini membaca semua berkas di `app/Contracts`, merangkum tanda tangan publik (metode, parameter, tipe, nilai bawaan, properti DTO, case enum), dan membandingkannya dengan `tests/Contracts/surface.lock.json`. Perubahan apa pun pada kontrak membuat CI gagal sampai kunci diperbarui dalam PR yang sama. Dengan begitu tidak ada perubahan kontrak yang lolos tanpa terlihat.

```php
use Symfony\Component\Finder\Finder;

function contractSurface(): array
{
    $surface = [];
    $files = (new Finder())->files()->in(base_path('app/Contracts'))->name('*.php')->notPath('Fakes');

    foreach ($files as $file) {
        $class = 'App\\Contracts\\'.str_replace(['/', '.php'], ['\\', ''], $file->getRelativePathname());

        if (enum_exists($class)) {
            $surface[$class] = array_map(
                static fn (UnitEnum $case): string => $case->name.'='.$case->value,
                $class::cases(),
            );
            continue;
        }

        if (! interface_exists($class) && ! class_exists($class)) {
            continue;
        }

        $methods = [];
        foreach ((new ReflectionClass($class))->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            $params = array_map(
                static fn (ReflectionParameter $p): string => ($p->getType() ?? 'mixed').' $'.$p->getName()
                    .($p->isDefaultValueAvailable() ? ' = '.var_export($p->getDefaultValue(), true) : ''),
                $method->getParameters(),
            );
            $methods[$method->getName()] = '('.implode(', ', $params).'): '.($method->getReturnType() ?? 'mixed');
        }
        ksort($methods);
        $surface[$class] = $methods;
    }

    ksort($surface);

    return $surface;
}

it('permukaan kontrak publik sama dengan kunci v1.0.0', function () {
    $lockFile = base_path('tests/Contracts/surface.lock.json');
    $current = contractSurface();

    if (getenv('UPDATE_CONTRACT_LOCK') === '1') {
        file_put_contents($lockFile, json_encode($current, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n");
    }

    $lock = json_decode((string) file_get_contents($lockFile), true, 512, JSON_THROW_ON_ERROR);

    expect($current)->toEqual($lock);
});
```

Memperbarui kunci: jalankan `UPDATE_CONTRACT_LOCK=1 vendor/bin/pest tests/Contracts` (di PowerShell: `$env:UPDATE_CONTRACT_LOCK='1'; vendor/bin/pest tests/Contracts`), lalu periksa diff `surface.lock.json` di PR.

### 6.2 Dua golongan perubahan

Kelompok 4 mengimplementasikan hampir semua kontrak. Kelompok 5 hanya **memanggil**, kecuali `FileAccessResolver` dan `AssessmentStatusProvider` yang diimplementasikan Kelompok 5 dan dipanggil Kelompok 4. Karena itu menambah hal baru tidak merusak kode Kelompok 5.

| Golongan | Contoh | Prosedur | Versi |
|---|---|---|---|
| **Tambahan** | Interface atau metode baru; properti baru pada DTO **keluaran**; case enum baru; parameter opsional (berdefault, di belakang) pada metode atau DTO **masukan** (`NotificationData`, `FileStoreRequest`, `FileRule`, `AnnouncementDraft`); kode `reasons` baru | PR Kelompok 4 dengan label `contract:additive`. Kelompok 5 **diberi tahu**, tidak perlu menyetujui. Catat di `CHANGELOG-kontrak.md` | naik minor (1.1.0) |
| **Merusak** | Mengubah nama, urutan, atau tipe parameter; menghapus atau mengubah metode, properti, atau case; mengubah arti nilai; menambah parameter **wajib** ke DTO masukan; mengubah exception atau kode HTTP; mengubah apa pun pada `FileAccessResolver` atau `AssessmentStatusProvider` | Label `ack:k5` dan persetujuan Kelompok 5. Metode lama ditandai `#[\Deprecated]` dan bertahan satu sprint | naik major (2.0.0) |
| **Perilaku** | Aturan gate atau urutan hasil berubah tanpa mengubah tanda tangan | Dicatat di CHANGELOG; tes kontrak (5.4) diperbarui. Bila mengubah hasil pada skenario contoh (5.3), label `ack:k5` | patch atau minor |

Ini membuat NFR-24 SRS Rev30Nov ("perubahan kontrak publik hanya lewat PR berlabel `ack:k5`") perlu dipersempit menjadi: perubahan **merusak** dan perubahan pada kontrak yang diimplementasikan Kelompok 5 memerlukan `ack:k5`; perubahan tambahan cukup diberitahukan (bagian 8).

### 6.3 CODEOWNERS (tambahan untuk Keputusan §6)

```
/app/Contracts/Modul1/                 @NAMA-ORG/kelompok-4
/app/Contracts/Modul2/                 @NAMA-ORG/kelompok-5
/tests/Contracts/surface.lock.json     @NAMA-ORG/kelompok-4 @NAMA-ORG/kelompok-5
/CHANGELOG-kontrak.md                  @NAMA-ORG/kelompok-4
```

Berkas kunci dimiliki kedua kelompok, sehingga setiap perubahan kontrak otomatis meminta ulasan Kelompok 5. Catatan: syarat peninjau kode pemilik di repo private memerlukan paket GitHub yang mendukung (Keputusan §6), dan satu baris dengan dua team umumnya cukup disetujui salah satu. Untuk perubahan merusak, `ack:k5` tetap lewat label dan workflow.

### 6.4 Tes Arch tambahan

```php
arch('kontrak publik tidak memakai Eloquent')
    ->expect('App\Contracts')
    ->not->toUse('Illuminate\Database\Eloquent');

arch('Fake tidak memakai modul')
    ->expect('App\Contracts\Modul1\Fakes')
    ->not->toUse('App\Modules');

arch('DTO kontrak bersifat readonly')
    ->expect('App\Contracts\Modul1')
    ->classes()
    ->toBeReadonly()
    ->ignoring([
        'App\Contracts\Modul1\Common\ContractException',
        'App\Contracts\Modul1\Common\ResourceNotFoundException',
        'App\Contracts\Modul1\Common\NotAuthorizedException',
        'App\Contracts\Modul1\Common\RuleViolationException',
        'App\Contracts\Modul1\Examiners\ExaminerConflictException',
        'App\Contracts\Modul1\Timeline\WindowClosedException',
        'App\Contracts\Modul1\Fakes',
    ]);
```

Sintaks `->classes()`, `->toBeReadonly()`, dan `->ignoring([...])` perlu dicoba di versi Pest yang terpasang.

---

## 7. Pekerjaan yang perlu dilakukan

### 7.1 Kelompok 4 (urut)

| # | Pekerjaan | Hasil |
|---|---|---|
| 1 | Setujui dokumen ini di tim Kelompok 4 | v1.0.0 sah |
| 2 | Buat berkas PHP dari bagian 3 di `app/Contracts/Modul1/<Domain>/` dan `app/Contracts/Modul2/Assessment/`, satu class per berkas | Kontrak ada di repo |
| 3 | Buat `Fakes/` dan `SampleData` mengikuti skenario 5.3, daftarkan `Modul1ContractFallbackProvider` (5.2) | Kelompok 5 bisa bekerja tanpa database |
| 4 | Buat `tests/Contracts/surface.lock.json` (6.1) dan tes Arch (6.4) | Kontrak beku, CI menjaga |
| 5 | Buat `ContractSampleSeeder` dengan id yang sama dengan `SampleData` | Implementasi asli punya data contoh |
| 6 | Pasang binding `{group}` (2.5) dan pemetaan `ContractException` (2.4) | Modul 2 bisa memakai `GroupSummary` dan menerima respons seragam |
| 7 | Tambahkan tag `modul1.file_access` dan `NullAssessmentStatusProvider` di provider Modul 1 | Modul 1 tidak terblokir oleh Kelompok 5 |
| 8 | Buat `CHANGELOG-kontrak.md` dan ADR singkat `docs/adr/0002-kontrak-publik.md` yang mencatat bahwa Kelompok 5 menyerahkan keputusan ini kepada Kelompok 4 (30 Nov 2026) | Ada jejak tertulis |
| 9 | Tag `contracts-v1.0.0` pada commit yang memuat 2–7 | Titik acuan versi |
| 10 | Tiap fitur asli: ganti Fake dengan implementasi saat selesai, jalankan tes kontrak 5.4 terhadap keduanya | Fake tetap sesuai yang asli |

### 7.2 Kelompok 5 (tanpa keputusan nama)

| # | Pekerjaan | Kapan |
|---|---|---|
| 1 | Membaca dokumen ini dan memberi tanda sudah diterima (cukup satu komentar di PR kontrak). Bila ada kebutuhan yang tidak tertutup bagian 4, ajukan sebagai **tambahan** (6.2) | Sekarang |
| 2 | Memakai Fake (`MODUL1_CONTRACTS=fake` atau otomatis) di Sprint 4 | Sprint 4 |
| 3 | Mengimplementasikan `AssessmentStatusProvider` (3.13) dan mendaftarkannya | Sebelum Beranda dan ruang kelompok Modul 1 menampilkan kemajuan tahap |
| 4 | Mendaftarkan `FileAccessResolver` untuk setiap tabel Modul 2 yang memegang `file_id`, lewat tag `modul1.file_access` | Bersama unggahan Modul 2 pertama (Sprint 4–5) |
| 5 | Memakai awalan `m2.` pada `NotificationData::type` | Terus-menerus |

---

## 8. Perubahan pada dokumen lain

| Dokumen | Perubahan |
|---|---|
| Keputusan Struktur Repo 30 Nov, §3.5 | Daftar publik menjadi 15 kontrak: tambah `RoomReader`, `DocumentReader`, `ProgressReader`. Pindahkan `FileAccessResolver` dari tabel internal ke publik. Tambah baris `ProgressReader` dengan penyedia `Monitoring` dan `DocumentReader` dengan penyedia `Documents` |
| Keputusan §7.1 | Hapus sub-folder `Data/` pada kontrak publik dan internal (DTO sepadan di namespace domain) |
| Keputusan §9 no. 2 | Tandai selesai: daftar kontrak publik ditetapkan Kelompok 4 (dokumen ini) |
| Route API v3 §17.1 | Tambah tiga baris kontrak baru (F07.2 → `RoomReader`; F08.1 dan F06.3 → `DocumentReader`; F12.* → `ProgressReader`). Tambah satu kalimat tentang binding `GroupSummary` untuk `{group}` Modul 2 (2.5). Ubah kolom "Dipakai route" agar sama dengan bagian 4 |
| Route API v3 §19.3 | Tandai selesai: daftar kontrak dan bentuk `ReadinessService`/`AssessmentStatusProvider` dibekukan di v1.0.0 |
| SRS Rev30Nov NFR-24 | Ganti kalimat "perubahan kontrak publik atau skema ... hanya lewat PR berlabel ack:k5" menjadi: perubahan **merusak** pada kontrak publik, dan setiap perubahan pada kontrak yang diimplementasikan Kelompok 5, hanya lewat PR berlabel `ack:k5`; perubahan **tambahan** cukup diberitahukan; permukaan kontrak dijaga tes kunci. Hapus kalimat "Perlu konfirmasi: daftar kontrak publik ... disetujui Kelompok 5" |
| SRS Rev30Nov Bagian 5 | Ganti "Daftar kontrak publik masih menunggu persetujuan Kelompok 5 dan dibekukan sebelum Sprint 5" menjadi "Daftar kontrak publik v1.0.0 ditetapkan Kelompok 4 (30 November 2026) atas penyerahan Kelompok 5 dan berlaku sejak awal Sprint 4". Perbarui daftar nama pada baris Antarmuka |
| Panduan Repo v4 | Tambah `config/modul1.php`, `Modul1ContractFallbackProvider`, folder `tests/Contracts`, dan `CHANGELOG-kontrak.md` |

---

## 9. Asumsi dan hal yang belum diverifikasi

1. **Delegasi Kelompok 5 diterima secara lisan.** Saya hanya diberi tahu bahwa Kelompok 5 menyerahkan keputusan nama, metode, dan daftar kontrak ke Kelompok 4. Simpan jejak tertulis (pekerjaan 7.1 no. 8) dan beri Kelompok 5 kesempatan membaca sebelum tag v1.0.0. Bila mereka punya kebutuhan yang tidak tertutup bagian 4, itu masuk sebagai tambahan.
2. **Kode belum dijalankan.** Hanya sintaks yang diperiksa. Belum diuji: binding `{group}` berdasarkan nama route (2.5), `afterCommit` pada notifikasi, sintaks Pest Arch (6.4), tes kunci (6.1), dan perilaku `bound()` pada `boot()` (5.2).
3. **Bentuk `rubric`** (`{label, description?, max_score}`) saya tetapkan sendiri; ERD hanya menyebut kolom `JSONB`. `Grading` harus memvalidasi bentuk ini saat menyimpan.
4. **Nilai status.** `PeriodData::isActive` diturunkan dari `academic_periods.status`; nilai pasti kolom itu belum saya lihat. `SimilarityResult::validation` (`pending`/`pass`/`fail`) dan `SubmissionStatus` mengikuti Route API, bukan ERD.
5. **Tenggat revisi (F09.4).** Kontrak memberi `windowForStage` dan `activitiesForStage`. Belum ada aturan bahwa tenggat revisi adalah kegiatan tertentu di timeline. Perlu ditetapkan bersama Koordinator saat F09.4 dikerjakan (mis. kegiatan bertipe tertentu pada tahap sidang).
6. **Fase `Extra` dianggap terbuka.** Bila BR-38 menyatakan jendela Tambahan hanya terbuka untuk kelompok tertentu atau memerlukan persetujuan, `isOpen` harus memeriksanya; ini mengubah perilaku, bukan tanda tangan.
7. **Berkas yatim.** Rollback transaksi pemanggil dapat meninggalkan berkas fisik tanpa baris `files`. Perlu job pembersih berkala di `Files` (belum ada di Keputusan).
8. **Peran Koordinator, BAAF, dan dosen** pada `GroupAccessGate` mengikuti ERD v1.8 (satu peran global per akun, `users.study_program_id`, `coordinator_account_holders`). Cara membaca peran lewat spatie tanpa mode teams perlu diuji.
9. **`ExaminerAssignmentService::assign` mengganti penguji aktif** tanpa menghormati jadwal; larangan penggantian setelah jadwal dipublikasikan ada di Modul 2 (3.3).
10. **Jumlah kontrak.** 15 interface adalah rekomendasi. `ProgressReader` dan `DocumentReader` bisa digabung ke satu `GroupReadModel` bila terasa terlalu banyak, tanpa mengubah skema.
