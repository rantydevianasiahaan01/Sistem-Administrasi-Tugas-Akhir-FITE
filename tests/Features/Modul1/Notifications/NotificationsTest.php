<?php

declare(strict_types=1);

// Notifications — FR-M00-07: notifikasi in-app (id uuid), lonceng + polling 30 detik, tandai dibaca,
// milik orang lain 403, NotificationService asli (afterCommit, dedupe, notifyGroup per peran).
// Acuan: Route API v3 §4.4, §4.6; architect.md R6/K3.

use App\Contracts\Modul1\Groups\GroupRole;
use App\Contracts\Modul1\Notifications\NotificationData;
use App\Contracts\Modul1\Notifications\NotificationService;
use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul1\Features\Notifications\Livewire\Bell;
use App\Modules\Modul1\Features\Notifications\Livewire\Index;
use App\Modules\Modul1\Features\Notifications\Services\DatabaseNotificationService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use Tests\Features\Modul1\Support\Seed;
use Tests\TestCase;

// PostgreSQL asli (skema dari schema/); RefreshDatabase diblokir, jadi pakai DatabaseTransactions.
uses(TestCase::class, DatabaseTransactions::class);

function notif(string $title = 'Judul', ?string $dedupe = null, string $route = 'm1.notifications.index', array $params = []): NotificationData
{
    return new NotificationData(
        type: 'm1.uji', title: $title, body: "Isi $title", routeName: $route, routeParams: $params,
        dedupeKey: $dedupe, context: ['contoh' => 1],
    );
}

function inboxOf(int $userId): array
{
    return DB::table('notifications')->where('notifiable_id', $userId)->orderBy('created_at')->get()->all();
}

beforeEach(function () {
    Seed::bindRealReaders();
    $this->if = Seed::program('IF');
    $this->te = Seed::program('TE');
    $this->period = Seed::period($this->if);

    $this->koor = Seed::user(AccountType::Coordinator, $this->if);
    $this->koorTe = Seed::user(AccountType::Coordinator, $this->te);
    $this->baaf = Seed::user(AccountType::Baaf);
    $this->d1 = Seed::user(AccountType::Lecturer, $this->if);
    $this->d2 = Seed::user(AccountType::Lecturer, $this->if);
    $this->mhs = Seed::user(AccountType::Student, $this->if);
    $this->mhs2 = Seed::user(AccountType::Student, $this->if);

    $this->service = app(NotificationService::class);
});

it('memakai implementasi asli, bukan Fake', function () {
    expect($this->service)->toBeInstanceOf(DatabaseNotificationService::class);
});

describe('NotificationService', function () {
    it('menyimpan notifikasi dengan id uuid dan isi lengkap', function () {
        $this->service->notify($this->mhs->id, notif('Hasil verifikasi'));

        $rows = inboxOf($this->mhs->id);
        expect($rows)->toHaveCount(1)
            ->and($rows[0]->id)->toMatch('/^[0-9a-f-]{36}$/')
            ->and($rows[0]->type)->toBe('m1.uji')
            ->and($rows[0]->notifiable_type)->toBe(User::class)
            ->and($rows[0]->read_at)->toBeNull();
        expect(json_decode($rows[0]->data, true))->toMatchArray([
            'title' => 'Hasil verifikasi', 'body' => 'Isi Hasil verifikasi',
            'route_name' => 'm1.notifications.index', 'context' => ['contoh' => 1],
        ]);
    });

    it('dikirim setelah commit; transaksi yang dibatalkan tidak menghasilkan notifikasi (R6)', function () {
        DB::transaction(function () {
            $this->service->notify($this->mhs->id, notif('Dalam transaksi'));
            expect(inboxOf($this->mhs->id))->toHaveCount(0);
        });
        expect(inboxOf($this->mhs->id))->toHaveCount(1);

        try {
            DB::transaction(function () {
                $this->service->notify($this->mhs2->id, notif('Dibatalkan'));
                throw new RuntimeException('gagal');
            });
        } catch (RuntimeException) {
        }
        expect(inboxOf($this->mhs2->id))->toHaveCount(0);
    });

    it('dedupeKey yang sama untuk penerima yang sama hanya dicatat sekali', function () {
        $this->service->notify($this->mhs->id, notif('A', 'kunci-1'));
        $this->service->notify($this->mhs->id, notif('A lagi', 'kunci-1'));
        $this->service->notifyMany([$this->mhs->id, $this->mhs2->id, $this->mhs2->id], notif('B', 'kunci-1'));

        expect(inboxOf($this->mhs->id))->toHaveCount(1)
            ->and(inboxOf($this->mhs2->id))->toHaveCount(1);
    });

    it('akun nonaktif dan id yang tidak ada dilewati', function () {
        DB::table('users')->where('id', $this->mhs2->id)->update(['is_active' => false]);

        $this->service->notifyMany([$this->mhs->id, $this->mhs2->id, 999999], notif());

        expect(inboxOf($this->mhs->id))->toHaveCount(1)->and(inboxOf($this->mhs2->id))->toHaveCount(0);
    });

    it('notifyGroup mengirim ke peran yang diminta; pembimbing baru berperan setelah publikasi', function () {
        $group = Seed::group($this->if, $this->period, $this->koor->id, ['version' => 1]);
        foreach ([$this->mhs, $this->mhs2] as $m) {
            DB::table('group_members')->insert([
                'ta_group_id' => $group, 'student_id' => $m->id, 'is_active' => true, 'joined_at' => now(),
                'ta_registration_id' => Seed::registration($m->id, $this->period, [], 'eligible'),
            ]);
        }
        foreach ([[$this->d1, 'supervisor_1'], [$this->d2, 'supervisor_2']] as [$d, $role]) {
            DB::table('group_lecturers')->insert([
                'ta_group_id' => $group, 'lecturer_id' => $d->id, 'role' => $role, 'assigned_by' => $this->koor->id,
                'assigned_at' => now(), 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        $this->service->notifyGroup($group, [GroupRole::Member, GroupRole::PrimarySupervisor], notif('Sebelum publikasi'));
        expect(inboxOf($this->mhs->id))->toHaveCount(1)->and(inboxOf($this->mhs2->id))->toHaveCount(1)
            ->and(inboxOf($this->d1->id))->toHaveCount(0);

        DB::table('ta_groups')->where('id', $group)->update(['is_published' => true, 'published_at' => now()]);
        $this->service->notifyGroup($group, [GroupRole::PrimarySupervisor, GroupRole::Coordinator, GroupRole::Baaf], notif('Sesudah publikasi'));

        expect(inboxOf($this->d1->id))->toHaveCount(1)
            ->and(inboxOf($this->d2->id))->toHaveCount(0)
            ->and(inboxOf($this->koor->id))->toHaveCount(1)
            ->and(inboxOf($this->koorTe->id))->toHaveCount(0)
            ->and(inboxOf($this->baaf->id))->toHaveCount(1)
            ->and(inboxOf($this->mhs->id))->toHaveCount(1);

        // Kelompok tidak ada: tidak melempar galat, tidak mengirim apa pun.
        $this->service->notifyGroup(999999, [GroupRole::Member], notif());
        expect(DB::table('notifications')->count())->toBe(5); // 2 anggota + P1 + Koordinator + BAAF
    });
});

describe('API /notifications', function () {
    beforeEach(function () {
        $this->service->notify($this->mhs->id, notif('Pertama'));
        $this->travel(1)->minutes();
        $this->service->notify($this->mhs->id, notif('Kedua', null, 'rute.belum.ada'));
        $this->service->notify($this->mhs2->id, notif('Milik orang lain'));
        $this->ids = collect(inboxOf($this->mhs->id))->pluck('id')->all();
        $this->other = inboxOf($this->mhs2->id)[0]->id;
    });

    it('401 tanpa login', function () {
        $this->getJson('/api/v1/notifications')->assertUnauthorized();
        $this->getJson('/api/v1/notifications/unread-count')->assertUnauthorized();
    });

    it('daftar hanya milik sendiri, terbaru di atas, dengan target_url', function () {
        Sanctum::actingAs($this->mhs, ['modul1:*']);

        $this->getJson('/api/v1/notifications')->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.title', 'Kedua')
            ->assertJsonPath('data.0.target_url', null) // rute tujuan belum terdaftar
            ->assertJsonPath('data.1.title', 'Pertama')
            ->assertJsonPath('data.1.target_url', route('m1.notifications.index'))
            ->assertJsonPath('data.1.is_read', false)
            ->assertJsonPath('meta.unread_count', 2);
    });

    it('angka lonceng, tandai dibaca (AC2), filter unread=1', function () {
        Sanctum::actingAs($this->mhs, ['modul1:*']);
        $this->getJson('/api/v1/notifications/unread-count')->assertOk()->assertJsonPath('data.unread_count', 2);

        $this->postJson("/api/v1/notifications/{$this->ids[0]}/read")->assertOk()
            ->assertJsonPath('data.is_read', true)->assertJsonPath('data.id', $this->ids[0]);
        $firstReadAt = DB::table('notifications')->where('id', $this->ids[0])->value('read_at');
        $this->travel(5)->minutes();
        $this->postJson("/api/v1/notifications/{$this->ids[0]}/read")->assertOk(); // idempoten
        expect(DB::table('notifications')->where('id', $this->ids[0])->value('read_at'))->toBe($firstReadAt);

        $this->getJson('/api/v1/notifications/unread-count')->assertJsonPath('data.unread_count', 1);
        $this->getJson('/api/v1/notifications?unread=1')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $this->ids[1]);
    });

    it('tandai semua dibaca hanya menyentuh milik sendiri', function () {
        Sanctum::actingAs($this->mhs, ['modul1:*']);
        $this->postJson('/api/v1/notifications/read-all')->assertOk()->assertJsonPath('data.updated', 2);

        $this->getJson('/api/v1/notifications/unread-count')->assertJsonPath('data.unread_count', 0);
        expect(DB::table('notifications')->where('id', $this->other)->value('read_at'))->toBeNull();
    });

    it('notifikasi milik orang lain = 403 (AC3); tidak ada = 404', function () {
        Sanctum::actingAs($this->mhs, ['modul1:*']);

        $this->postJson("/api/v1/notifications/{$this->other}/read")->assertForbidden();
        $this->postJson('/api/v1/notifications/00000000-0000-4000-8000-000000000000/read')->assertNotFound();
        $this->postJson('/api/v1/notifications/bukan-uuid/read')->assertNotFound();
        expect(DB::table('notifications')->where('id', $this->other)->value('read_at'))->toBeNull();
    });
});

describe('Halaman web', function () {
    it('/notifikasi tampil untuk akun login; tamu ke /login', function () {
        $this->service->notify($this->mhs->id, notif('Pengumuman uji'));

        $this->get('/notifikasi')->assertRedirect('/login');
        $this->actingAs($this->mhs)->get('/notifikasi')->assertOk()
            ->assertSee('Notifikasi')->assertSee('Pengumuman uji')->assertSee('Belum dibaca');
    });

    it('lonceng di header menampilkan angka belum dibaca', function () {
        $this->service->notifyMany([$this->koor->id], notif('Satu'));
        $this->service->notifyMany([$this->koor->id], notif('Dua'));

        $this->actingAs($this->koor)->get('/dashboard')->assertOk()
            ->assertSee('Notifikasi, 2 belum dibaca')->assertSee('Lihat semua notifikasi');

        Livewire::actingAs($this->koor)->test(Bell::class)
            ->assertSee('Satu')->assertSee('Dua')
            ->call('markAllRead')
            ->assertDontSee('Tandai semua dibaca');
        expect(DB::table('notifications')->where('notifiable_id', $this->koor->id)->whereNull('read_at')->count())->toBe(0);
    });

    it('membuka notifikasi menandai dibaca lalu menuju target_url; milik orang lain 403', function () {
        $this->service->notify($this->mhs->id, notif('Buka saya'));
        $this->service->notify($this->mhs2->id, notif('Bukan milikmu'));
        $mine = inboxOf($this->mhs->id)[0]->id;
        $theirs = inboxOf($this->mhs2->id)[0]->id;

        Livewire::actingAs($this->mhs)->test(Index::class)
            ->assertSee('Buka saya')->assertDontSee('Bukan milikmu')
            ->call('open', $mine)
            ->assertRedirect(route('m1.notifications.index'));
        expect(DB::table('notifications')->where('id', $mine)->value('read_at'))->not->toBeNull();

        Livewire::actingAs($this->mhs)->test(Index::class)->call('open', $theirs)->assertForbidden();
    });

    it('filter belum dibaca di halaman', function () {
        $this->service->notify($this->mhs->id, notif('Sudah dibaca'));
        $this->service->notify($this->mhs->id, notif('Masih baru'));
        DB::table('notifications')->where('data->title', 'Sudah dibaca')->update(['read_at' => now()]);

        Livewire::actingAs($this->mhs)->test(Index::class)
            ->set('unreadOnly', true)
            ->assertSee('Masih baru')->assertDontSee('Sudah dibaca');
    });
});

it('alur nyata: publikasi pembimbing mengirim notifikasi ke anggota (Grouping → Notifications)', function () {
    Seed::profile($this->if, $this->period);
    foreach ([$this->mhs, $this->mhs2] as $m) {
        Seed::registration($m->id, $this->period, [], 'eligible');
    }
    Sanctum::actingAs($this->koor, ['modul1:*']);
    $group = (int) $this->postJson('/api/v1/groups', ['name' => 'TAIF-1', 'member_ids' => [$this->mhs->id, $this->mhs2->id]])
        ->assertCreated()->json('data.id');
    $this->putJson("/api/v1/groups/$group/supervisors", ['primary_id' => $this->d1->id])->assertOk();
    $this->postJson("/api/v1/groups/$group/supervisors/publish")->assertOk();

    expect(collect(inboxOf($this->mhs->id))->pluck('type')->all())->toContain('supervisors_published')
        ->and(collect(inboxOf($this->d1->id))->pluck('type')->all())->toContain('supervisors_published');
});
