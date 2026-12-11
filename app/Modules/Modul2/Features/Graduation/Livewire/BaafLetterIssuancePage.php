<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Graduation\Livewire;

use App\Contracts\Modul1\Common\NotAuthorizedException;
use App\Contracts\Modul1\Common\ResourceNotFoundException;
use App\Contracts\Modul1\Common\RuleViolationException;
use App\Models\User;
use App\Modules\Modul2\Features\Graduation\Data\LetterGroup;
use App\Modules\Modul2\Features\Graduation\Data\LetterRow;
use App\Modules\Modul2\Features\Graduation\Models\GraduationLetter;
use App\Modules\Modul2\Features\Graduation\Services\ArtifactSamples;
use App\Modules\Modul2\Features\Graduation\Services\GraduationDemo;
use App\Modules\Modul2\Features\Graduation\Services\LetterIssuance;
use Illuminate\Contracts\View\View;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Throwable;

/**
 * Kelulusan › Penerbitan Surat (BAAF, lintas seluruh prodi FITE): antrean dan riwayat penerbitan, lalu per kelompok
 * syarat penerbitan serta tabel STMS dan SKL per mahasiswa (Unggah berkas → Siap dikirim → Kirim → Terkirim).
 *
 * ?simulasi= (hanya local/testing): antrean | detail | stms-unggah | stms-kirim | skl-unggah | skl-kirim | selesai.
 */
final class BaafLetterIssuancePage extends Component
{
    use WithFileUploads;

    public const SIMULATIONS = ['antrean', 'detail', 'stms-unggah', 'stms-kirim', 'skl-unggah', 'skl-kirim', 'selesai'];

    #[Url(as: 'kelompok', except: null)]
    public ?int $detailGroupId = null;

    #[Url(as: 'simulasi', except: '')]
    public string $simulasi = '';

    /** Modal unggah: jenis surat (stms|skl) dan mahasiswa. */
    public ?string $unggahJenis = null;

    public ?int $unggahMahasiswa = null;

    /** @var TemporaryUploadedFile|null berkas PDF final surat */
    public $berkasSurat = null;

    /** Simulasi: nama berkas contoh yang tampil terpilih pada modal unggah. */
    public ?string $berkasContoh = null;

    /** Modal kirim: jenis surat dan mahasiswa. */
    public ?string $kirimJenis = null;

    public ?int $kirimMahasiswa = null;

    public ?string $pesanGalat = null;

    public ?string $pesanSukses = null;

    public function mount(): void
    {
        $user = $this->user();

        if ($this->simulasi !== '' && in_array($this->simulasi, self::SIMULATIONS, true) && ArtifactSamples::allowed()) {
            $this->simulate($user);
        }
        $this->simulasi = '';
    }

    public function bukaDetail(int $groupId): void
    {
        $this->user();
        $this->kembaliKeDaftar();
        $this->detailGroupId = $groupId;
    }

    public function kembaliKeDaftar(): void
    {
        $this->detailGroupId = null;
        $this->tutupUnggah();
        $this->tutupKirim();
        $this->pesanGalat = null;
        $this->pesanSukses = null;
    }

    public function bukaUnggah(string $type, int $studentId): void
    {
        $row = $this->rowOrFail($type, $studentId);
        if ($row->state === LetterRow::SENT) {
            return;
        }

        $this->tutupKirim();
        $this->resetValidation();
        $this->pesanGalat = null;
        $this->pesanSukses = null;
        $this->berkasSurat = null;
        $this->berkasContoh = null;
        $this->unggahJenis = $type;
        $this->unggahMahasiswa = $studentId;
    }

    public function tutupUnggah(): void
    {
        $this->unggahJenis = null;
        $this->unggahMahasiswa = null;
        $this->berkasSurat = null;
        $this->berkasContoh = null;
        $this->resetValidation('berkasSurat');
    }

    /** Tombol merah "Hapus" pada pratinjau berkas terpilih. */
    public function hapusBerkas(): void
    {
        $this->berkasSurat = null;
        $this->berkasContoh = null;
        $this->resetValidation('berkasSurat');
    }

    public function updatedBerkasSurat(): void
    {
        $this->berkasContoh = null;

        try {
            $this->validateFile();
        } catch (ValidationException $e) {
            $this->berkasSurat = null;

            throw $e;
        }
    }

    /** Modal unggah › Unggah: status baris menjadi "Siap dikirim". */
    public function unggah(LetterIssuance $service): void
    {
        if ($this->unggahJenis === null || $this->unggahMahasiswa === null || $this->detailGroupId === null) {
            return;
        }

        $row = $this->rowOrFail($this->unggahJenis, $this->unggahMahasiswa);
        $file = $this->berkasContoh !== null && ArtifactSamples::allowed()
            ? GraduationDemo::sampleLetter($this->unggahJenis, $row->nim)
            : null;

        if ($file === null) {
            $this->validateFile();
            $file = $this->berkasSurat;
        }

        try {
            $service->upload($this->user(), $this->detailGroupId, $row->studentId, $row->type, $file instanceof UploadedFile ? $file : abort(422));
        } catch (NotAuthorizedException $e) {
            abort(403, $e->getMessage());
        } catch (ResourceNotFoundException) {
            abort(404);
        } catch (ValidationException $e) {
            throw ValidationException::withMessages(['berkasSurat' => collect($e->errors())->flatten()->first() ?? 'Berkas surat tidak valid.']);
        } catch (RuleViolationException $e) {
            $this->pesanGalat = $e->reasons[0]->message ?? $e->getMessage();
            $this->tutupUnggah();

            return;
        }

        $label = $this->label($row->type);
        $this->tutupUnggah();
        $this->pesanSukses = "Berkas $label {$row->name} diunggah. Tekan Kirim untuk mengirimkannya ke mahasiswa.";
    }

    public function bukaKirim(string $type, int $studentId): void
    {
        $row = $this->rowOrFail($type, $studentId);
        if ($row->state !== LetterRow::DRAFT) {
            return;
        }

        $this->tutupUnggah();
        $this->pesanGalat = null;
        $this->pesanSukses = null;
        $this->kirimJenis = $type;
        $this->kirimMahasiswa = $studentId;
    }

    public function tutupKirim(): void
    {
        $this->kirimJenis = null;
        $this->kirimMahasiswa = null;
    }

    /** Modal konfirmasi › Ya, kirim: surat terbit dan terkirim ke mahasiswa. */
    public function kirim(LetterIssuance $service): void
    {
        if ($this->kirimJenis === null || $this->kirimMahasiswa === null || $this->detailGroupId === null) {
            return;
        }

        $row = $this->rowOrFail($this->kirimJenis, $this->kirimMahasiswa);

        try {
            $complete = $service->send($this->user(), $this->detailGroupId, $row->studentId, $row->type);
        } catch (NotAuthorizedException $e) {
            abort(403, $e->getMessage());
        } catch (ResourceNotFoundException) {
            abort(404);
        } catch (RuleViolationException $e) {
            $this->pesanGalat = $e->reasons[0]->message ?? $e->getMessage();
            $this->tutupKirim();

            return;
        }

        $this->tutupKirim();
        $this->pesanSukses = $complete
            ? 'Semua STMS dan SKL sudah terkirim. Kelompok ditandai siap yudisium dan tercatat di Arsip Digital.'
            : $this->label($row->type)." terkirim ke {$row->name}.";
    }

    public function render(LetterIssuance $service): View
    {
        $user = $this->user();
        $detail = $this->detailGroupId === null ? null : $this->detail();
        $viewUrls = [];

        foreach ([...($detail?->stms ?? []), ...($detail?->skl ?? [])] as $row) {
            // Draf (Siap dikirim) juga dapat ditinjau BAAF sebelum dikirim (temuan demo 40).
            if (in_array($row->state, [LetterRow::SENT, LetterRow::DRAFT], true) && $row->fileId !== null) {
                $viewUrls[$row->key()] = $service->viewUrl($row->fileId, $user);
            }
        }

        return view('modul2-graduation::livewire.baaf-letter-issuance-page', [
            'queue' => $this->detailGroupId === null ? $service->queue($user) : [],
            'history' => $this->detailGroupId === null ? $service->history($user) : [],
            'detail' => $detail,
            'viewUrls' => $viewUrls,
            'unggahRow' => $detail !== null && $this->unggahJenis !== null ? $detail->row($this->unggahJenis, (int) $this->unggahMahasiswa) : null,
            'kirimRow' => $detail !== null && $this->kirimJenis !== null ? $detail->row($this->kirimJenis, (int) $this->kirimMahasiswa) : null,
            'maxMb' => LetterIssuance::MAX_SIZE_MB,
        ]);
    }

    private function validateFile(): void
    {
        $this->validate(
            ['berkasSurat' => ['required', 'file', 'extensions:pdf', 'mimes:pdf', 'max:'.(LetterIssuance::MAX_SIZE_MB * 1024)]],
            [
                'berkasSurat.required' => 'Pilih berkas surat (PDF).',
                'berkasSurat.file' => 'Pilih berkas surat (PDF).',
                'berkasSurat.extensions' => 'Berkas surat harus berformat PDF.',
                'berkasSurat.mimes' => 'Berkas surat harus berformat PDF.',
                'berkasSurat.max' => 'Ukuran berkas surat maksimal '.LetterIssuance::MAX_SIZE_MB.' MB.',
            ],
        );
    }

    private function detail(): ?LetterGroup
    {
        if ($this->detailGroupId === null) {
            return null;
        }

        try {
            return app(LetterIssuance::class)->detail($this->user(), $this->detailGroupId);
        } catch (ResourceNotFoundException) {
            abort(404);
        } catch (NotAuthorizedException $e) {
            abort(403, $e->getMessage());
        }
    }

    private function rowOrFail(string $type, int $studentId): LetterRow
    {
        abort_unless(in_array($type, [GraduationLetter::TYPE_STMS, GraduationLetter::TYPE_SKL], true), 404);

        return $this->detail()?->row($type, $studentId) ?? abort(404);
    }

    private function label(string $type): string
    {
        return $type === GraduationLetter::TYPE_SKL ? 'SKL' : 'STMS';
    }

    /** ?simulasi= (local/testing): bangun keadaan contoh lewat layanan asli. */
    private function simulate(User $user): void
    {
        $demo = app(GraduationDemo::class);
        $group = $demo->group();
        if ($group === null) {
            return;
        }

        $service = app(LetterIssuance::class);

        try {
            $demo->lettersReady($group, $user);
            $service->forget();
            $members = $group->members;
            $stms = GraduationLetter::TYPE_STMS;
            $skl = GraduationLetter::TYPE_SKL;
            $send = function (string $type, array $members) use ($service, $user, $group): void {
                foreach ($members as $member) {
                    $service->upload($user, $group->id, $member->studentId, $type, GraduationDemo::sampleLetter($type, $member->username));
                    $service->send($user, $group->id, $member->studentId, $type);
                }
            };

            match ($this->simulasi) {
                'stms-kirim' => $service->upload($user, $group->id, $members[0]->studentId, $stms, GraduationDemo::sampleLetter($stms, $members[0]->username)),
                'skl-unggah', 'skl-kirim' => (function () use ($send, $service, $user, $group, $members, $stms, $skl): void {
                    $send($stms, $members);
                    $service->upload($user, $group->id, $members[0]->studentId, $skl, GraduationDemo::sampleLetter($skl, $members[0]->username));
                })(),
                'selesai' => (function () use ($send, $members, $stms, $skl): void {
                    $send($stms, $members);
                    $send($skl, $members);
                })(),
                default => null,
            };
        } catch (Throwable $e) {
            report($e);

            return;
        }

        $this->detailGroupId = $this->simulasi === 'antrean' ? null : $group->id;

        $target = match ($this->simulasi) {
            'stms-unggah', 'stms-kirim' => [$stms, $members[0] ?? null],
            'skl-unggah' => [$skl, $members[1] ?? $members[0] ?? null],
            'skl-kirim' => [$skl, $members[0] ?? null],
            default => [null, null],
        };

        if ($target[1] === null) {
            return;
        }

        if (str_ends_with($this->simulasi, '-unggah')) {
            $this->unggahJenis = $target[0];
            $this->unggahMahasiswa = $target[1]->studentId;
            $this->berkasContoh = GraduationDemo::sampleLetterName($target[0], $target[1]->username);
        } else {
            $this->kirimJenis = $target[0];
            $this->kirimMahasiswa = $target[1]->studentId;
        }
    }

    private function user(): User
    {
        $user = Auth::user();

        try {
            app(LetterIssuance::class)->authorize($user instanceof User ? $user : null);
        } catch (NotAuthorizedException $e) {
            abort(403, $e->getMessage());
        }

        return $user;
    }
}
