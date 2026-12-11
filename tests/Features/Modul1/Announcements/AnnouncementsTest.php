<?php

declare(strict_types=1);

// Announcements — FR-M00-13 (kelola pengumuman: kategori, target prodi, draf → terbit, sematkan,
// Exp. Date, hanya pembuat yang mengubah) dan FR-M00-08 (lampiran PDF ≤ 10 MB, menggantikan yang lama).
// Acuan: Route API v3 §4.4, §4.6; Spesifikasi Kontrak §3.8; AS-06.

use App\Contracts\Modul1\Announcements\AnnouncementDraft;
use App\Contracts\Modul1\Announcements\AnnouncementService;
use App\Contracts\Modul1\Common\NotAuthorizedException;
use App\Contracts\Modul1\Files\FileAccessService;
use App\Models\AccountType;
use App\Modules\Modul1\Contracts\Announcements\AnnouncementFeed;
use App\Modules\Modul1\Features\Announcements\Livewire\Manage;
use App\Modules\Modul1\Features\Announcements\Livewire\Show;
use App\Modules\Modul1\Features\Announcements\Services\DatabaseAnnouncementService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use Tests\Features\Modul1\Support\Seed;

const ANN_PDF = "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF\n";

function annPdf(string $name = 'SK.pdf', string $extra = ''): UploadedFile
{
    $path = tempnam(sys_get_temp_dir(), 'ann');
    file_put_contents($path, ANN_PDF.$extra);

    return new UploadedFile($path, $name, null, null, true);
}

function annInput(array $overrides = []): array
{
    return array_merge([
        'category' => 'baaf', 'title' => 'Jadwal Sidang TA', 'body' => "Sidang dimulai 10 Desember.\nHarap hadir.",
        'target_type' => 'all', 'expires_at' => now('Asia/Jakarta')->addDays(7)->toDateString(),
    ], $overrides);
}

beforeEach(function () {
    Seed::bindRealReaders();
    Storage::fake('local');
    $this->if = Seed::program('IF');
    $this->te = Seed::program('TE');

    $this->baaf = Seed::user(AccountType::Baaf);
    $this->baaf2 = Seed::user(AccountType::Baaf);
    $this->koor = Seed::user(AccountType::Coordinator, $this->if);
    $this->koorTe = Seed::user(AccountType::Coordinator, $this->te);
    $this->dosen = Seed::user(AccountType::Lecturer, $this->if);
    $this->mhs = Seed::user(AccountType::Student, $this->if);
    $this->mhsTe = Seed::user(AccountType::Student, $this->te);
});

/** Buat draf lewat API sebagai $user dan kembalikan id. */
function annDraft($test, $user, array $overrides = []): int
{
    Sanctum::actingAs($user, ['modul1:*']);

    return (int) $test->postJson('/api/v1/announcements', annInput($overrides))->assertCreated()->json('data.id');
}

function annPublish($test, $user, int $id)
{
    Sanctum::actingAs($user, ['modul1:*']);

    return $test->postJson("/api/v1/announcements/$id/publish");
}

describe('kelola (FR-M00-13)', function () {
    it('BAAF membuat draf; draf tidak terlihat orang lain', function () {
        $id = annDraft($this, $this->baaf);

        $this->getJson("/api/v1/announcements/$id")->assertOk()
            ->assertJsonPath('data.status', 'draft')->assertJsonPath('data.published_at', null)
            ->assertJsonPath('data.category_label', 'BAAF')->assertJsonPath('data.published_place', 'Sitoluama')
            ->assertJsonPath('data.can_edit', true);

        Sanctum::actingAs($this->mhs, ['modul1:*']);
        $this->getJson("/api/v1/announcements/$id")->assertNotFound();
        $this->getJson('/api/v1/announcements')->assertOk()->assertJsonCount(0, 'data');
    });

    it('hanya Koordinator dan BAAF yang boleh membuat; 401 tanpa login', function () {
        $this->postJson('/api/v1/announcements', annInput())->assertUnauthorized();
        foreach ([$this->mhs, $this->dosen] as $u) {
            Sanctum::actingAs($u, ['modul1:*']);
            $this->postJson('/api/v1/announcements', annInput())->assertForbidden();
        }
    });

    it('kategori dibatasi per pembuat; Koordinator hanya menargetkan prodinya', function () {
        Sanctum::actingAs($this->koor, ['modul1:*']);
        $this->postJson('/api/v1/announcements', annInput(['category' => 'baaf', 'target_type' => 'program', 'study_program_ids' => [$this->if]]))
            ->assertUnprocessable()->assertJsonValidationErrors('category');
        $this->postJson('/api/v1/announcements', annInput(['category' => 'coordinator']))
            ->assertUnprocessable()->assertJsonValidationErrors('target_type');
        $this->postJson('/api/v1/announcements', annInput(['category' => 'coordinator', 'target_type' => 'program', 'study_program_ids' => [$this->te]]))
            ->assertUnprocessable()->assertJsonValidationErrors('target_type');
        $this->postJson('/api/v1/announcements', annInput(['category' => 'coordinator', 'target_type' => 'program', 'study_program_ids' => [$this->if]]))
            ->assertCreated()->assertJsonPath('data.study_program_ids', [$this->if]);

        Sanctum::actingAs($this->baaf, ['modul1:*']);
        $this->postJson('/api/v1/announcements', annInput(['category' => 'coordinator']))->assertUnprocessable();
        $this->postJson('/api/v1/announcements', annInput(['target_type' => 'program', 'study_program_ids' => []]))
            ->assertUnprocessable()->assertJsonValidationErrors('study_program_ids');
        $this->postJson('/api/v1/announcements', annInput(['expires_at' => now('Asia/Jakarta')->subDay()->toDateString()]))
            ->assertUnprocessable()->assertJsonValidationErrors('expires_at');
    });

    it('isi disanitasi: tag HTML dibuang', function () {
        $id = annDraft($this, $this->baaf, ['body' => '<script>alert(1)</script><b>Penting</b> hadir']);

        expect(DB::table('announcements')->where('id', $id)->value('content'))->toBe('alert(1)Penting hadir');
    });

    it('terbit: 422 bila judul/isi kosong (AC1) atau Exp. Date lewat (AC2); sukses mengisi published_at', function () {
        $id = annDraft($this, $this->baaf, ['title' => '', 'body' => '']);
        annPublish($this, $this->baaf, $id)->assertUnprocessable()->assertJsonValidationErrors(['title', 'body']);

        DB::table('announcements')->where('id', $id)->update(['title' => 'Judul', 'content' => 'Isi', 'expires_at' => now('Asia/Jakarta')->subDay()->toDateString()]);
        annPublish($this, $this->baaf, $id)->assertUnprocessable()->assertJsonValidationErrors('expires_at');

        DB::table('announcements')->where('id', $id)->update(['expires_at' => now('Asia/Jakarta')->toDateString()]);
        annPublish($this, $this->baaf, $id)->assertOk()->assertJsonPath('data.status', 'published');
        expect(DB::table('announcements')->where('id', $id)->value('published_at'))->not->toBeNull();
    });

    it('hanya pembuat yang mengubah, menerbitkan, menyematkan, dan menghapus (AS-06)', function () {
        $id = annDraft($this, $this->baaf);

        Sanctum::actingAs($this->baaf2, ['modul1:*']);
        $this->putJson("/api/v1/announcements/$id", annInput(['title' => 'Diubah']))->assertForbidden();
        $this->postJson("/api/v1/announcements/$id/publish")->assertForbidden();
        $this->postJson("/api/v1/announcements/$id/pin", ['pinned' => true])->assertForbidden();
        $this->deleteJson("/api/v1/announcements/$id")->assertForbidden();

        Sanctum::actingAs($this->baaf, ['modul1:*']);
        $this->putJson("/api/v1/announcements/$id", annInput(['title' => 'Diubah']))->assertOk()->assertJsonPath('data.title', 'Diubah');
        $this->postJson("/api/v1/announcements/$id/pin", ['pinned' => true])->assertOk()->assertJsonPath('data.is_pinned', true);
        $this->deleteJson("/api/v1/announcements/$id")->assertNoContent();
        expect(DB::table('announcements')->where('id', $id)->exists())->toBeFalse();
    });

    it('scope=mine: daftar milik sendiri termasuk draf; tidak untuk mahasiswa', function () {
        annDraft($this, $this->baaf, ['title' => 'Draf A']);
        annDraft($this, $this->baaf2, ['title' => 'Milik BAAF lain']);

        Sanctum::actingAs($this->baaf, ['modul1:*']);
        $this->getJson('/api/v1/announcements?scope=mine')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.title', 'Draf A');
        Sanctum::actingAs($this->mhs, ['modul1:*']);
        $this->getJson('/api/v1/announcements?scope=mine')->assertForbidden();
    });
});

describe('tampil (FR-M00-13)', function () {
    beforeEach(function () {
        $this->all = annDraft($this, $this->baaf, ['title' => 'Untuk semua']);
        annPublish($this, $this->baaf, $this->all)->assertOk();
        $this->travel(1)->minutes();
        $this->forIf = annDraft($this, $this->koor, ['category' => 'coordinator', 'title' => 'Khusus IF', 'target_type' => 'program', 'study_program_ids' => [$this->if]]);
        annPublish($this, $this->koor, $this->forIf)->assertOk();
    });

    it('daftar sesuai target prodi, terbaru di atas, disematkan paling atas (AC3)', function () {
        Sanctum::actingAs($this->mhs, ['modul1:*']);
        $this->getJson('/api/v1/announcements')->assertOk()->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.title', 'Khusus IF')->assertJsonPath('data.1.title', 'Untuk semua');

        Sanctum::actingAs($this->baaf, ['modul1:*']);
        $this->postJson("/api/v1/announcements/{$this->all}/pin", ['pinned' => true])->assertOk();
        Sanctum::actingAs($this->mhs, ['modul1:*']);
        $this->getJson('/api/v1/announcements')->assertJsonPath('data.0.title', 'Untuk semua');

        Sanctum::actingAs($this->mhsTe, ['modul1:*']);
        $this->getJson('/api/v1/announcements')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.title', 'Untuk semua');

        Sanctum::actingAs($this->baaf2, ['modul1:*']); // BAAF lintas prodi
        $this->getJson('/api/v1/announcements')->assertJsonCount(2, 'data');
    });

    it('di luar target = 403 (AC4); dalam target 200', function () {
        Sanctum::actingAs($this->mhsTe, ['modul1:*']);
        $this->getJson("/api/v1/announcements/{$this->forIf}")->assertForbidden();
        Sanctum::actingAs($this->dosen, ['modul1:*']);
        $this->getJson("/api/v1/announcements/{$this->forIf}")->assertOk()->assertJsonPath('data.can_edit', false);
        $this->getJson('/api/v1/announcements/999999')->assertNotFound();
    });

    it('lewat Exp. Date tidak tampil lagi kecuali untuk pembuat', function () {
        DB::table('announcements')->where('id', $this->all)->update(['expires_at' => now('Asia/Jakarta')->subDay()->toDateString()]);

        Sanctum::actingAs($this->mhsTe, ['modul1:*']);
        $this->getJson('/api/v1/announcements')->assertJsonCount(0, 'data');
        $this->getJson("/api/v1/announcements/{$this->all}")->assertNotFound();
        Sanctum::actingAs($this->baaf, ['modul1:*']);
        $this->getJson("/api/v1/announcements/{$this->all}")->assertOk()->assertJsonPath('data.status', 'expired');
    });

    it('terbit mengirim notifikasi ke akun aktif di target (bukan pembuat)', function () {
        $types = fn ($u) => DB::table('notifications')->where('notifiable_id', $u->id)->pluck('type')->all();

        expect($types($this->mhs))->toContain('m1.announcement_published')
            ->and($types($this->mhsTe))->toHaveCount(1) // hanya "Untuk semua"
            ->and($types($this->baaf))->toBe([])        // pembuat tidak menerima
            ->and(DB::table('notifications')->where('notifiable_id', $this->mhs->id)->count())->toBe(2);
    });

    it('Beranda dan AnnouncementFeed menampilkan pengumuman yang berlaku', function () {
        $feed = app(AnnouncementFeed::class)->latestFor($this->mhsTe->id);
        expect(array_map(fn ($a) => $a->title, $feed))->toBe(['Untuk semua']);

        Sanctum::actingAs($this->mhs, ['modul1:*']);
        $this->getJson('/api/v1/dashboard')->assertOk()
            ->assertJsonPath('data.announcements_available', true)
            ->assertJsonPath('data.announcements.0.title', 'Khusus IF')
            ->assertJsonPath('data.announcements.0.category_label', 'Koordinator TA');

        // 12 Des 2026: Beranda mahasiswa tidak lagi memuat pengumuman; mahasiswa membacanya di menu Pengumuman.
        $this->actingAs($this->mhs)->get('/pengumuman')->assertOk()->assertSee('Khusus IF')->assertSee('Untuk semua');
    });
});

describe('lampiran (FR-M00-08)', function () {
    it('PDF ≤ 10 MB; menggantikan lampiran lama; hak unduh mengikuti target', function () {
        $id = annDraft($this, $this->koor, ['category' => 'coordinator', 'target_type' => 'program', 'study_program_ids' => [$this->if]]);

        Sanctum::actingAs($this->koor, ['modul1:*']);
        $this->post("/api/v1/announcements/$id/attachments", ['file' => annPdf('palsu.pdf', '')], ['Accept' => 'application/json'])
            ->assertCreated();
        $first = (int) DB::table('announcement_attachments')->where('announcement_id', $id)->value('file_id');

        $this->post("/api/v1/announcements/$id/attachments", ['file' => annPdf('SK Pembimbing.pdf', '%v2')], ['Accept' => 'application/json'])
            ->assertCreated()->assertJsonPath('data.attachment.original_name', 'SK Pembimbing.pdf');
        $active = DB::table('announcement_attachments')->where('announcement_id', $id)->where('is_active', true)->get();
        expect($active)->toHaveCount(1)->and((int) $active[0]->file_id)->not->toBe($first)
            ->and(DB::table('announcement_attachments')->where('file_id', $first)->value('replaced_at'))->not->toBeNull();

        // Format salah / bukan PDF asli = 422.
        $txt = tempnam(sys_get_temp_dir(), 'ann');
        file_put_contents($txt, 'bukan pdf');
        $this->post("/api/v1/announcements/$id/attachments", ['file' => new UploadedFile($txt, 'x.pdf', null, null, true)], ['Accept' => 'application/json'])
            ->assertUnprocessable()->assertJsonValidationErrors('file');

        annPublish($this, $this->koor, $id)->assertOk();
        $files = app(FileAccessService::class);
        $fileId = (int) $active[0]->file_id;
        expect($files->canDownload($fileId, $this->mhs->id))->toBeTrue()
            ->and($files->canDownload($fileId, $this->mhsTe->id))->toBeFalse()
            ->and($files->canDownload($first, $this->mhs->id))->toBeFalse()   // lampiran lama: hanya pembuat
            ->and($files->canDownload($first, $this->koor->id))->toBeTrue();

        // Hapus lampiran = 204; lampiran yang sudah tidak aktif = 404.
        $this->deleteJson("/api/v1/announcements/$id/attachments/$fileId")->assertNoContent();
        $this->deleteJson("/api/v1/announcements/$id/attachments/$fileId")->assertNotFound();
        expect($files->canDownload($fileId, $this->mhs->id))->toBeFalse();
    });
});

describe('AnnouncementService (kontrak publik, Spesifikasi §3.8)', function () {
    it('memakai implementasi asli dan menerbitkan sekaligus dengan lampiran', function () {
        $service = app(AnnouncementService::class);
        expect($service)->toBeInstanceOf(DatabaseAnnouncementService::class);

        $ref = $service->publish(new AnnouncementDraft(
            category: 'coordinator', title: 'SK Penguji', body: 'Terlampir SK Penguji.',
            expiresAt: new DateTimeImmutable('+30 days'), pinned: true,
        ), annPdf('SK Penguji.pdf'), $this->koor->id);

        $row = DB::table('announcements')->find($ref->id);
        expect($ref->title)->toBe('SK Penguji')
            ->and($row->published_at)->not->toBeNull()
            ->and($row->is_pinned)->toBeTrue()
            ->and($row->target_type)->toBe('program') // Koordinator: otomatis prodinya
            ->and(DB::table('announcement_study_program')->where('announcement_id', $ref->id)->pluck('study_program_id')->all())->toBe([$this->if])
            ->and(DB::table('announcement_attachments')->where('announcement_id', $ref->id)->where('is_active', true)->count())->toBe(1);
    });

    it('studyProgramIds kosong untuk BAAF = semua prodi; pelaku bukan Koordinator/BAAF ditolak', function () {
        $service = app(AnnouncementService::class);
        $ref = $service->publish(new AnnouncementDraft('fite', 'Libur', 'Kampus libur.', new DateTimeImmutable('+3 days')), null, $this->baaf->id);
        expect(DB::table('announcements')->where('id', $ref->id)->value('target_type'))->toBe('all');

        expect(fn () => $service->publish(new AnnouncementDraft('info', 'X', 'Y', new DateTimeImmutable('+3 days')), null, $this->mhs->id))
            ->toThrow(NotAuthorizedException::class);
    });

    it('lampiran bukan PDF = ValidationException di kolom attachment; tidak ada yang tersimpan', function () {
        $before = DB::table('announcements')->count();
        $png = tempnam(sys_get_temp_dir(), 'ann');
        file_put_contents($png, "\x89PNG\r\n\x1a\n".str_repeat("\0", 32));

        try {
            app(AnnouncementService::class)->publish(new AnnouncementDraft('baaf', 'SK', 'Isi', new DateTimeImmutable('+3 days')),
                new UploadedFile($png, 'sk.png', null, null, true), $this->baaf->id);
            $this->fail('Seharusnya ValidationException');
        } catch (ValidationException $e) {
            expect($e->errors())->toHaveKey('attachment');
        }
        expect(DB::table('announcements')->count())->toBe($before);
    });
});

describe('halaman web', function () {
    it('/kelola/pengumuman untuk Koordinator/BAAF saja; /pengumuman untuk semua', function () {
        $this->get('/kelola/pengumuman')->assertRedirect('/login');
        $this->actingAs($this->mhs)->get('/kelola/pengumuman')->assertForbidden();
        $this->actingAs($this->koor)->get('/kelola/pengumuman')->assertOk()->assertSee('Kelola Pengumuman');
        $this->actingAs($this->mhs)->get('/pengumuman')->assertOk()->assertSee('Belum ada pengumuman');
    });

    it('Koordinator membuat dan menerbitkan lewat halaman kelola, lalu mahasiswa membacanya', function () {
        Livewire::actingAs($this->koor)->test(Manage::class)
            ->call('create')
            ->set('title', 'Batas unggah proposal')
            ->set('body', 'Unggah proposal paling lambat Jumat.')
            ->set('attachment', UploadedFile::fake()->createWithContent('Panduan.pdf', ANN_PDF))
            ->call('saveAndPublish')
            ->assertHasNoErrors()
            ->assertSee('diterbitkan');

        $id = (int) DB::table('announcements')->where('title', 'Batas unggah proposal')->value('id');
        expect(DB::table('announcements')->where('id', $id)->value('category'))->toBe('coordinator')
            ->and(DB::table('announcement_attachments')->where('announcement_id', $id)->count())->toBe(1);

        $this->actingAs($this->mhs)->get("/pengumuman/$id")->assertOk()
            ->assertSee('Batas unggah proposal')->assertSee('Diterbitkan di Sitoluama')->assertSee('Panduan.pdf');
        $this->actingAs($this->mhsTe)->get("/pengumuman/$id")->assertForbidden();
    });

    it('halaman kelola menampilkan galat validasi tanpa menyimpan setengah jadi', function () {
        Livewire::actingAs($this->baaf)->test(Manage::class)
            ->call('create')
            ->set('title', '')->set('body', '')
            ->call('saveAndPublish')
            ->assertHasErrors(['title', 'body']);

        expect(DB::table('announcements')->where('created_by', $this->baaf->id)->count())->toBe(0);
    });

    it('draf milik orang lain = 404 di halaman detail', function () {
        $id = annDraft($this, $this->baaf);

        Livewire::actingAs($this->mhs)->test(Show::class, ['announcementId' => $id])->assertNotFound();
    });
});

describe('kategori Mahasiswa & Dosen (revisi 9 Des 2026)', function () {
    it('pilihan kategori: Info, Mahasiswa, Dosen, FITE untuk BAAF; prodi ditampilkan dengan kodenya', function () {
        Livewire::actingAs($this->baaf)->test(Manage::class)->call('create')
            ->assertSeeInOrder(['Info', 'Mahasiswa', 'Dosen', 'FITE'])
            ->set('category', 'mahasiswa')->assertSee('Hanya tampil bagi mahasiswa prodi target.')
            ->set('targetType', 'program')->assertSee('IF ·');
    });

    it('kategori Mahasiswa hanya untuk mahasiswa prodi target; kategori Dosen hanya untuk dosen & Koordinator', function () {
        $mhsIf = annDraft($this, $this->baaf, ['category' => 'mahasiswa', 'title' => 'Info mahasiswa IF', 'target_type' => 'program', 'study_program_ids' => [$this->if]]);
        annPublish($this, $this->baaf, $mhsIf)->assertOk();
        $dosen = annDraft($this, $this->baaf, ['category' => 'dosen', 'title' => 'Info dosen FITE']);
        annPublish($this, $this->baaf, $dosen)->assertOk();

        $lihat = function ($user) {
            Sanctum::actingAs($user, ['modul1:*']);

            return collect($this->getJson('/api/v1/announcements')->assertOk()->json('data'))->pluck('title')->all();
        };
        expect($lihat($this->mhs))->toContain('Info mahasiswa IF')->not->toContain('Info dosen FITE')
            ->and($lihat($this->mhsTe))->not->toContain('Info mahasiswa IF')->not->toContain('Info dosen FITE')
            ->and($lihat($this->dosen))->toContain('Info dosen FITE')->not->toContain('Info mahasiswa IF')
            ->and($lihat($this->koor))->toContain('Info dosen FITE');

        Sanctum::actingAs($this->dosen, ['modul1:*']);
        $this->getJson("/api/v1/announcements/$mhsIf")->assertForbidden();
    });
});
