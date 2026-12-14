<?php

declare(strict_types=1);

use App\Models\AccountType;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use OpenSpout\Reader\XLSX\Reader;
use Tests\Features\Modul1\Support\Seed;
use Tests\TestCase;

// F12.4: ekspor Excel rekap TA dan jadwal asesmen oleh BAAF, tanpa nilai (PostgreSQL asli, berkas dibaca ulang).
uses(TestCase::class, DatabaseTransactions::class);

const PERIODE_UJI_REKAP = '2098/2099';

beforeEach(function (): void {
    $this->withoutVite();
});

/** Prodi dengan satu kelompok resmi berpembimbing pada periode uji; bila $jadwal, Seminar Proposal-nya terbit di ruang GD999. */
function kelompokRekap(bool $jadwal = false): array
{
    $programId = Seed::program('R'.random_int(10000, 99999));
    $periodId = Seed::period($programId);
    DB::table('academic_periods')->where('id', $periodId)->update(['name' => PERIODE_UJI_REKAP]);
    $koordinator = Seed::user(AccountType::Coordinator, $programId);
    $dosen = Seed::user(AccountType::Lecturer, $programId);
    $mahasiswa = Seed::user(AccountType::Student, $programId);

    $groupId = Seed::group($programId, $periodId, $koordinator->id, ['version' => 1], 'TAIF-7');
    DB::table('ta_groups')->where('id', $groupId)->update(['current_title' => 'Klasifikasi Berita Hoaks']);
    DB::table('group_members')->insert([
        'ta_group_id' => $groupId, 'student_id' => $mahasiswa->id,
        'ta_registration_id' => Seed::registration($mahasiswa->id, $periodId, [], 'eligible'), 'is_active' => true, 'joined_at' => now(),
    ]);
    DB::table('group_lecturers')->insert([
        'ta_group_id' => $groupId, 'lecturer_id' => $dosen->id, 'role' => 'supervisor_1', 'assigned_by' => $koordinator->id,
        'assigned_at' => now(), 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
    ]);

    $stageId = Seed::stage($programId, $periodId, 'Seminar Proposal');
    $submissionId = (int) DB::table('assessment_submissions')->insertGetId([
        'ta_group_id' => $groupId, 'stage_id' => $stageId, 'attempt_no' => 1, 'cycle' => 1,
        'status' => $jadwal ? 'scheduled' : 'supervisor_approved', 'submitted_by' => $mahasiswa->id, 'submitted_at' => now()->subDays(5),
    ]);

    if ($jadwal) {
        $roomId = (int) DB::table('rooms')->insertGetId(['name' => 'GD999-'.random_int(100, 999), 'location' => 'Gedung FITE', 'capacity' => 30, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        $baaf = Seed::user(AccountType::Baaf);
        DB::table('assessment_schedules')->insert([
            'assessment_submission_id' => $submissionId, 'exam_date' => '2099-01-12', 'start_time' => '08:00', 'end_time' => '10:00',
            'time_set_by' => $koordinator->id, 'time_set_at' => now(), 'room_id' => $roomId, 'meeting_url' => 'https://zoom.us/j/123',
            'venue_set_by' => $baaf->id, 'venue_set_at' => now(), 'status' => 'published', 'published_by' => $koordinator->id, 'published_at' => now(),
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    return ['programId' => $programId, 'koordinator' => $koordinator, 'dosen' => $dosen, 'mahasiswa' => $mahasiswa, 'baaf' => Seed::user(AccountType::Baaf)];
}

/** @return list<list<mixed>> seluruh baris berkas Excel */
function bacaRekapXlsx(string $path): array
{
    $reader = new Reader;
    $reader->open($path);
    $rows = [];
    foreach ($reader->getSheetIterator() as $sheet) {
        foreach ($sheet->getRowIterator() as $row) {
            $rows[] = $row->toArray();
        }
    }
    $reader->close();

    return $rows;
}

it('BAAF melihat halaman Ekspor Rekap & Jadwal asli, Koordinator melihat Ekspor Rekap & Nilai', function () {
    $k = kelompokRekap();

    $this->actingAs($k['baaf'])->get(route('m2.exports.index'))->assertOk()
        ->assertSee('Ekspor Rekap &amp; Jadwal', false)->assertSee('Semua prodi FITE')->assertSee(PERIODE_UJI_REKAP)
        ->assertDontSee('Prototipe tampilan');
    $this->actingAs($k['koordinator'])->get(route('m2.exports.index'))->assertOk()->assertSee('Ekspor Rekap &amp; Nilai', false);
    $this->actingAs($k['mahasiswa'])->get(route('m2.exports.index'))->assertForbidden();
});

it('mengunduh rekap TA berisi kelompok, anggota, dan pembimbing tanpa kolom nilai (AC-F12.4-01)', function () {
    $k = kelompokRekap();

    $res = $this->actingAs($k['baaf'])->get(route('m2.exports.download', ['jenis' => 'rekap', 'prodi' => $k['programId'], 'periode' => PERIODE_UJI_REKAP]));
    $res->assertOk();
    expect($res->headers->get('content-disposition'))->toContain('Rekap_TA_');

    $rows = bacaRekapXlsx($res->baseResponse->getFile()->getPathname());
    $header = collect($rows)->first(fn (array $r): bool => ($r[0] ?? null) === 'No');
    expect($header)->toContain('Pembimbing 1')->toContain('Status');
    expect(collect($header)->filter(fn ($h) => str_contains(mb_strtolower((string) $h), 'nilai') || str_contains(mb_strtolower((string) $h), 'grade')))->toBeEmpty();

    $data = collect($rows)->first(fn (array $r): bool => ($r[3] ?? null) === 'TAIF-7');
    expect($data[4])->toBe('Klasifikasi Berita Hoaks')
        ->and($data[5])->toContain($k['mahasiswa']->username)
        ->and($data[6])->toBe($k['dosen']->name)
        ->and($data[11])->toBe('Menunggu Approval Koordinator');
    expect(DB::table('report_exports')->where('requested_by', $k['baaf']->id)->where('type', 'ta_recap_sk')->exists())->toBeTrue();
});

it('mengunduh jadwal asesmen terbit dengan ruang dan tautan Zoom', function () {
    $k = kelompokRekap(jadwal: true);

    $res = $this->actingAs($k['baaf'])->get(route('m2.exports.download', ['jenis' => 'jadwal', 'prodi' => $k['programId'], 'periode' => PERIODE_UJI_REKAP]));
    $res->assertOk();

    $data = collect(bacaRekapXlsx($res->baseResponse->getFile()->getPathname()))->first(fn (array $r): bool => ($r[2] ?? null) === 'TAIF-7');
    expect($data[4])->toBe('Seminar Proposal')
        ->and($data[6])->toBe('08:00–10:00 WIB')
        ->and($data[7])->toStartWith('GD999-')
        ->and($data[8])->toBe('https://zoom.us/j/123');
});

it('menolak ekspor nilai oleh BAAF dan ekspor rekap oleh selain BAAF (AC-F12.4-02)', function () {
    $k = kelompokRekap();

    $this->actingAs($k['baaf'])->get(route('m2.exports.download', ['jenis' => 'nilai', 'periode' => PERIODE_UJI_REKAP]))->assertForbidden();
    $this->actingAs($k['baaf'])->get(route('m2.final-grades.export'))->assertForbidden();
    $this->actingAs($k['koordinator'])->get(route('m2.exports.download', ['jenis' => 'rekap', 'periode' => PERIODE_UJI_REKAP]))->assertForbidden();
});

it('menampilkan keterangan data kosong bila periode tidak memiliki jadwal terbit (AC-F12.4-03)', function () {
    $k = kelompokRekap();

    $this->actingAs($k['baaf'])
        ->get(route('m2.exports.download', ['jenis' => 'jadwal', 'prodi' => $k['programId'], 'periode' => PERIODE_UJI_REKAP]))
        ->assertRedirect(route('m2.exports.index', ['prodi' => $k['programId'], 'periode' => PERIODE_UJI_REKAP]))
        ->assertSessionHas('error', 'Tidak ada data jadwal asesmen yang terbit pada periode '.PERIODE_UJI_REKAP.' untuk prodi yang dipilih.');
});
