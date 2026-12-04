<?php

declare(strict_types=1);

// Announcements — FR-M00-08, FR-M00-13: Koordinator TA & BAAF menerbitkan pengumuman (kategori sesuai
// peran, target semua/prodi, sematkan, Exp. Date, lampiran PDF), hanya pembuat yang mengubah,
// pembaca melihat sesuai prodi, Beranda ikut menampilkan, kontrak publik AnnouncementService.

use App\Contracts\Modul1\Announcements\AnnouncementDraft;
use App\Contracts\Modul1\Announcements\AnnouncementService;
use App\Contracts\Modul1\Common\NotAuthorizedException;
use App\Contracts\Modul1\Files\FileAccessService;
use App\Models\AccountType;
use App\Modules\Modul1\Features\Announcements\Livewire\Feed;
use App\Modules\Modul1\Features\Announcements\Livewire\Manage;
use App\Modules\Modul1\Features\Announcements\Models\Announcement;
use App\Modules\Modul1\Features\Announcements\Services\AnnouncementManager;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Features\Modul1\Support\Seed;
use Tests\TestCase;

uses(TestCase::class, DatabaseTransactions::class);

function pengumumanPdf(string $name = 'SK.pdf'): UploadedFile
{
    $path = tempnam(sys_get_temp_dir(), 'm1a');
    file_put_contents($path, "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF\n");

    return new UploadedFile($path, $name, null, null, true);
}

function dataPengumuman(array $override = []): array
{
    return $override + [
        'category' => 'coordinator', 'title' => 'Pembekalan TA S1IF', 'content' => 'Pembekalan peserta TA hari Jumat pukul 09.00 WIB.',
        'target_type' => 'all', 'program_ids' => [], 'expires_at' => now()->addDays(10)->toDateString(), 'is_pinned' => false,
    ];
}

beforeEach(function () {
    Seed::bindRealReaders();
    Storage::fake('local');
    $this->if = Seed::program('IF');
    $this->te = Seed::program('TE');
    $this->koor = Seed::user(AccountType::Coordinator, $this->if);
    $this->koorTe = Seed::user(AccountType::Coordinator, $this->te);
    $this->baaf = Seed::user(AccountType::Baaf);
    $this->mhsIf = Seed::user(AccountType::Student, $this->if);
    $this->mhsTe = Seed::user(AccountType::Student, $this->te);
    $this->dosen = Seed::user(AccountType::Lecturer, $this->if);
    $this->m = app(AnnouncementManager::class);
});

it('Koordinator menerbitkan pengumuman lewat halaman kelola; tampil di daftar dan Beranda mahasiswa', function () {
    $this->actingAs($this->koor);
    Livewire::test(Manage::class)
        ->call('create')
        ->assertSet('category', 'coordinator')
        ->set('title', 'Pembekalan TA S1IF')
        ->set('content', 'Pembekalan peserta TA hari Jumat pukul 09.00 WIB di Auditorium.')
        ->set('targetType', 'program')
        ->set('programIds', [$this->if])
        ->set('pinned', true)
        ->call('save')
        ->assertHasNoErrors()
        ->assertSee('diterbitkan')
        ->assertSee('Pembekalan TA S1IF');

    $a = Announcement::query()->firstOrFail();
    expect($a->published_place)->toBe('Koordinator TA IF')->and($a->is_pinned)->toBeTrue()->and($a->target_type)->toBe('program');

    $this->actingAs($this->mhsIf)->get('/pengumuman')->assertOk()->assertSeeLivewire(Feed::class)->assertSee('Pembekalan TA S1IF');
    $this->actingAs($this->mhsIf)->get('/dashboard')->assertOk()->assertSee('Pembekalan TA S1IF')->assertSee('Disematkan');
    $this->actingAs($this->mhsTe)->get('/pengumuman')->assertOk()->assertDontSee('Pembekalan TA S1IF');
});

it('validasi: judul/isi wajib, prodi target wajib bila "prodi tertentu"', function () {
    $this->actingAs($this->koor);
    Livewire::test(Manage::class)->call('create')
        ->set('title', '')->set('content', 'pendek')->set('targetType', 'program')
        ->call('save')
        ->assertHasErrors(['title', 'content', 'programIds']);
    expect(Announcement::query()->count())->toBe(0);
});

it('kategori dan target dibatasi peran: Koordinator tidak boleh [BAAF] atau prodi lain', function () {
    expect(fn () => $this->m->create($this->koor, dataPengumuman(['category' => 'baaf'])))->toThrow(ValidationException::class)
        ->and(fn () => $this->m->create($this->koor, dataPengumuman(['target_type' => 'program', 'program_ids' => [$this->te]])))->toThrow(ValidationException::class)
        ->and(fn () => $this->m->create($this->koor, dataPengumuman(['expires_at' => now()->subDay()->toDateString()])))->toThrow(ValidationException::class);

    $a = $this->m->create($this->baaf, dataPengumuman(['category' => 'fite', 'target_type' => 'program', 'program_ids' => [$this->if, $this->te]]));
    expect($this->m->programIdsOf($a))->toEqualCanonicalizing([$this->if, $this->te])->and($a->published_place)->toBe('BAAF FITE');
});

it('hanya pembuat yang boleh mengubah, menyematkan, dan menghapus', function () {
    $a = $this->m->create($this->koor, dataPengumuman());

    $this->actingAs($this->koorTe);
    Livewire::test(Manage::class)->call('edit', $a->id)->assertForbidden();
    Livewire::test(Manage::class)->call('delete', $a->id)->assertForbidden();

    $this->actingAs($this->koor);
    Livewire::test(Manage::class)->call('togglePin', $a->id)->assertSee('disematkan');
    expect($a->refresh()->is_pinned)->toBeTrue();
    Livewire::test(Manage::class)->call('delete', $a->id)->assertSee('dihapus');
    expect(Announcement::query()->whereKey($a->id)->exists())->toBeFalse();
});

it('mahasiswa dan dosen tidak bisa membuka halaman kelola', function () {
    $this->actingAs($this->mhsIf);
    Livewire::test(Manage::class)->assertForbidden();
    $this->actingAs($this->dosen)->get('/pengumuman')->assertOk()->assertSeeLivewire(Feed::class)->assertDontSeeLivewire(Manage::class);
});

it('pengumuman lewat Exp. Date tidak tayang untuk pembaca, tetap terlihat (Kedaluwarsa) di halaman kelola', function () {
    $a = $this->m->create($this->koor, dataPengumuman(['title' => 'Jadwal lama semester lalu']));
    $a->update(['expires_at' => now()->subDays(2)->toDateString()]);

    $this->actingAs($this->mhsIf)->get('/pengumuman')->assertDontSee('Jadwal lama semester lalu');
    $this->actingAs($this->koor);
    Livewire::test(Manage::class)->assertSee('Jadwal lama semester lalu')->assertSee('Kedaluwarsa');
});

it('lampiran PDF: tersimpan, menggantikan yang lama, dan hanya bisa diunduh pembaca yang berhak', function () {
    $a = $this->m->create($this->koor, dataPengumuman(['target_type' => 'program', 'program_ids' => [$this->if]]), pengumumanPdf('SOP_v1.pdf'));
    $this->m->update($a, $this->koor, dataPengumuman(['target_type' => 'program', 'program_ids' => [$this->if]]), pengumumanPdf('SOP_v2.pdf'));

    $lampiran = $this->m->activeAttachments([$a->id])[$a->id];
    expect($lampiran['nama'])->toBe('SOP_v2.pdf')
        ->and(DB::table('announcement_attachments')->where('announcement_id', $a->id)->count())->toBe(2);

    $files = app(FileAccessService::class);
    expect($files->downloadUrl($lampiran['file_id'], $this->mhsIf->id)->url)->toContain('/unduh')
        ->and(fn () => $files->downloadUrl($lampiran['file_id'], $this->mhsTe->id))->toThrow(NotAuthorizedException::class);

    expect(fn () => $this->m->create($this->koor, dataPengumuman(), realUploadText()))->toThrow(ValidationException::class);
});

function realUploadText(): UploadedFile
{
    $path = tempnam(sys_get_temp_dir(), 'm1t');
    file_put_contents($path, 'bukan pdf');

    return new UploadedFile($path, 'palsu.pdf', null, null, true);
}

it('kontrak publik AnnouncementService (asli) menerbitkan pengumuman berlampiran; non-Koordinator/BAAF ditolak', function () {
    $service = app(AnnouncementService::class);
    $ref = $service->publish(new AnnouncementDraft('baaf', 'SK Penguji Seminar Proposal', 'SK penguji terlampir.', new DateTimeImmutable('+30 days'), [$this->if]), pengumumanPdf(), $this->baaf->id);

    expect(Announcement::query()->find($ref->id)?->title)->toBe('SK Penguji Seminar Proposal')
        ->and($this->m->activeAttachments([$ref->id]))->toHaveKey($ref->id)
        ->and(fn () => $service->publish(new AnnouncementDraft('info', 'Judul uji coba', 'Isi uji coba pengumuman.', new DateTimeImmutable('+3 days')), null, $this->mhsIf->id))
        ->toThrow(NotAuthorizedException::class);
});
