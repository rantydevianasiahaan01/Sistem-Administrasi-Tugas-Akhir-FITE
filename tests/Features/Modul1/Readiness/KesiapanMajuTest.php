<?php

declare(strict_types=1);

// Implementasi asli kontrak Modul 1 yang dibaca gerbang pengajuan Modul 2:
// DocumentReader (FR-M05), ReadinessService (FR-M06), ProgressReader (FR-M07).
// Sebelumnya hanya Fake (kelompok contoh id 1–4), sehingga kelompok asli memicu
// "Kelompok dengan id … tidak ditemukan" di halaman Pengajuan Seminar/Sidang.

use App\Contracts\Modul1\Common\ResourceNotFoundException;
use App\Contracts\Modul1\Documents\DocumentReader;
use App\Contracts\Modul1\Documents\SubmissionStatus;
use App\Contracts\Modul1\Progress\ProgressReader;
use App\Contracts\Modul1\Readiness\ReadinessService;
use App\Models\AccountType;
use App\Modules\Modul1\Contracts\Configuration\ConfigurationSnapshotBuilder;
use App\Modules\Modul1\Features\Documents\Services\DatabaseDocumentReader;
use App\Modules\Modul1\Features\Monitoring\Services\DatabaseProgressReader;
use App\Modules\Modul1\Features\Readiness\Services\DatabaseReadinessService;
use Illuminate\Support\Facades\DB;
use Tests\Features\Modul1\Support\Seed;

function berkasUji(int $uploader, int $group): int
{
    return (int) DB::table('files')->insertGetId([
        'original_name' => 'x.pdf', 'stored_name' => bin2hex(random_bytes(6)).'.pdf', 'path' => 'uji/x.pdf',
        'mime_type' => 'application/pdf', 'size' => 10, 'checksum_sha256' => str_repeat('a', 64),
        'uploaded_by' => $uploader, 'ta_group_id' => $group, 'uploaded_at' => now(), 'created_at' => now(), 'updated_at' => now(),
    ]);
}

/** n MoM berstatus approved (masing-masing dengan jadwal terkonfirmasi). */
function momDisetujui($test, int $n): void
{
    $wib = now('Asia/Jakarta');
    for ($i = 1; $i <= $n; $i++) {
        $jadwal = DB::table('guidance_schedules')->insertGetId([
            'ta_group_id' => $test->group, 'requested_by' => $test->mhs1->id, 'lecturer_id' => $test->dosen->id,
            'scheduled_at' => $wib->copy()->subDays(30 - $i), 'mode' => 'offline', 'location_or_link' => 'GD 5', 'agenda' => "Bimbingan $i",
            'status' => 'confirmed', 'confirmed_at' => $wib, 'created_at' => $wib, 'updated_at' => $wib,
        ]);
        $mom = DB::table('minutes_of_meetings')->insertGetId([
            'ta_group_id' => $test->group, 'guidance_schedule_id' => $jadwal, 'week_number' => $i, 'sequence_number' => 1,
            'meeting_date' => $wib->copy()->subDays(30 - $i)->toDateString(), 'start_time' => '09:00', 'end_time' => '10:00',
            'place_mode' => 'offline', 'file_id' => berkasUji($test->mhs1->id, $test->group), 'status' => 'approved',
            'submitted_by' => $test->mhs1->id, 'approved_by' => $test->dosen->id, 'approved_at' => now(),
            'created_at' => now(), 'updated_at' => now(),
        ]);
        foreach ([$test->mhs1, $test->mhs2] as $s) {
            DB::table('mom_attendances')->insert(['mom_id' => $mom, 'user_id' => $s->id, 'participant_type' => 'member', 'attendance_status' => 'present']);
        }
    }
}

/** Satu LA mingguan kelompok yang sudah divalidasi Koordinator TA (syarat minimal 1). */
function laTervalidasi($test, int $hariLalu = 7): void
{
    $wib = now('Asia/Jakarta');
    DB::table('weekly_activity_reports')->insert([
        'ta_group_id' => $test->group, 'week_number' => 1, 'period_start' => $wib->copy()->subDays($hariLalu)->toDateString(),
        'period_end' => $wib->copy()->subDays($hariLalu - 6)->toDateString(), 'file_id' => berkasUji($test->mhs1->id, $test->group),
        'status' => 'approved', 'submitted_by' => $test->mhs1->id, 'submitted_at' => now(), 'created_at' => now(), 'updated_at' => now(),
    ]);
}

beforeEach(function () {
    Seed::bindRealReaders();
    app()->bind(DocumentReader::class, DatabaseDocumentReader::class);
    app()->bind(ReadinessService::class, DatabaseReadinessService::class);
    app()->bind(ProgressReader::class, DatabaseProgressReader::class);

    $this->if = Seed::program('IF');
    $this->period = Seed::period($this->if);
    $this->koor = Seed::user(AccountType::Coordinator, $this->if);
    $this->dosen = Seed::user(AccountType::Lecturer, $this->if);
    $this->mhs1 = Seed::user(AccountType::Student, $this->if);
    $this->mhs2 = Seed::user(AccountType::Student, $this->if);

    Seed::profile($this->if, $this->period);
    $this->stage = Seed::stage($this->if, $this->period, 'Seminar Proposal');
    $this->proposal = (int) DB::table('required_documents')->insertGetId([
        'stage_id' => $this->stage, 'name' => 'Proposal TA', 'allowed_formats' => 'pdf', 'scope' => 'per_group',
        'turnitin_limit' => 20, 'genai_limit' => 20, 'created_at' => now(), 'updated_at' => now(),
    ]);
    $this->lembar = (int) DB::table('required_documents')->insertGetId([
        'stage_id' => $this->stage, 'name' => 'Lembar Bimbingan', 'allowed_formats' => 'pdf', 'scope' => 'per_student',
        'created_at' => now(), 'updated_at' => now(),
    ]);

    $snapshot = app(ConfigurationSnapshotBuilder::class)->current($this->if, $this->period)->snapshot;
    $this->group = Seed::group($this->if, $this->period, $this->koor->id, $snapshot, 'TAIF-7');
    foreach ([$this->mhs1, $this->mhs2] as $s) {
        DB::table('group_members')->insert([
            'ta_group_id' => $this->group, 'student_id' => $s->id, 'is_active' => true, 'joined_at' => now(),
            'ta_registration_id' => Seed::registration($s->id, $this->period, [], 'eligible'),
        ]);
    }
    DB::table('group_lecturers')->insert([
        'ta_group_id' => $this->group, 'lecturer_id' => $this->dosen->id, 'role' => 'supervisor_1', 'assigned_by' => $this->koor->id,
        'assigned_at' => now(), 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
    ]);
    DB::table('ta_groups')->where('id', $this->group)->update(['is_published' => true, 'published_at' => now(), 'room_stage' => 'c']);
});

it('DocumentReader mengembalikan checklist dokumen kelompok asli, per_student dipecah per anggota', function () {
    $docs = app(DocumentReader::class)->forStage($this->group, $this->stage);

    expect($docs)->toHaveCount(3)
        ->and(collect($docs)->pluck('status')->unique()->all())->toBe([SubmissionStatus::NotUploaded])
        ->and(collect($docs)->where('requiredDocumentId', $this->lembar)->pluck('studentId')->sort()->values()->all())
        ->toBe(collect([$this->mhs1->id, $this->mhs2->id])->sort()->values()->all());
});

it('kelompok asli (bukan data contoh) tidak lagi memicu "tidak ditemukan"; alasan belum siap dijelaskan', function () {
    $r = app(ReadinessService::class)->evaluate($this->group, $this->stage);

    expect($r->ready)->toBeFalse()
        ->and($r->members)->toHaveCount(2)
        ->and(collect($r->reasons)->pluck('code')->all())->toContain('guidance_minimum', 'documents_missing')->not->toContain('guidance_form_missing')
        ->and(collect($r->reasons)->pluck('code')->all())->not->toContain('supervisors_not_published');
});

it('siap maju setelah bimbingan cukup, dokumen disetujui, dan similarity lulus (formulir bimbingan tidak lagi disyaratkan)', function () {
    momDisetujui($this, 8);
    $sub = DB::table('document_submissions')->insertGetId([
        'ta_group_id' => $this->group, 'required_document_id' => $this->proposal,
        'file_id' => berkasUji($this->mhs1->id, $this->group), 'status' => 'approved', 'created_at' => now(), 'updated_at' => now(),
    ]);
    foreach ([$this->mhs1, $this->mhs2] as $s) {
        DB::table('document_submissions')->insert([
            'ta_group_id' => $this->group, 'required_document_id' => $this->lembar, 'student_id' => $s->id,
            'file_id' => berkasUji($s->id, $this->group), 'status' => 'approved', 'created_at' => now(), 'updated_at' => now(),
        ]);
    }
    DB::table('similarity_checks')->insert([
        'ta_group_id' => $this->group, 'study_program_id' => $this->if, 'stage_id' => $this->stage, 'document_submission_id' => $sub,
        'turnitin_percent' => 12, 'turnitin_proof_file_id' => berkasUji($this->mhs1->id, $this->group),
        'genai_percent' => 5, 'genai_proof_file_id' => berkasUji($this->mhs1->id, $this->group),
        'status' => 'passed', 'validated_by' => $this->koor->id, 'validated_at' => now(), 'created_at' => now(), 'updated_at' => now(),
    ]);

    expect(app(ReadinessService::class)->evaluate($this->group, $this->stage)->ready)->toBeFalse(); // belum ada LA tervalidasi
    laTervalidasi($this);

    $r = app(ReadinessService::class)->evaluate($this->group, $this->stage);
    $proposal = collect(app(DocumentReader::class)->forStage($this->group, $this->stage))->firstWhere('requiredDocumentId', $this->proposal);

    expect($r->ready)->toBeTrue()
        ->and($r->reasons)->toBe([])
        ->and($proposal->similarity->validation)->toBe('pass')
        ->and($proposal->similarity->exceedsLimit)->toBeFalse();
});

it('pembimbing belum dipublikasikan menjadi alasan belum siap', function () {
    DB::table('ta_groups')->where('id', $this->group)->update(['is_published' => false, 'published_at' => null]);

    expect(collect(app(ReadinessService::class)->evaluate($this->group, $this->stage)->reasons)->pluck('code')->all())
        ->toContain('supervisors_not_published');
});

it('kelompok atau tahap yang tidak ada tetap 404 (ResourceNotFoundException)', function () {
    expect(fn () => app(ReadinessService::class)->evaluate(999999, $this->stage))->toThrow(ResourceNotFoundException::class);
    expect(fn () => app(ReadinessService::class)->evaluate($this->group, 999999))->toThrow(ResourceNotFoundException::class);
});

it('ProgressReader menghitung bimbingan valid kelompok asli untuk mahasiswa, dosen, dan koordinator', function () {
    momDisetujui($this, 3);

    $mhs = app(ProgressReader::class)->forStudent($this->mhs2->id);
    expect($mhs->groupId)->toBe($this->group)
        ->and($mhs->guidance->validCount)->toBe(3)
        ->and($mhs->guidance->minimum)->toBe(8)
        ->and($mhs->lastGuidanceAt)->not->toBeNull()
        ->and(app(ProgressReader::class)->forLecturer($this->dosen->id))->toHaveCount(1)
        ->and(collect(app(ProgressReader::class)->forCoordinator($this->if, $this->period))->pluck('groupId')->all())->toContain($this->group)
        ->and(app(ProgressReader::class)->calendarFor($this->dosen->id, new DateTimeImmutable('-40 days'), new DateTimeImmutable('+1 day')))->toHaveCount(3);
});

it('bimbingan valid dihitung per mahasiswa: anggota yang izin tidak bertambah', function () {
    momDisetujui($this, 8);
    DB::table('mom_attendances')->where('user_id', $this->mhs2->id)->limit(1)->get()->each(
        fn ($a) => DB::table('mom_attendances')->where('id', $a->id)->update(['attendance_status' => 'excused']));

    $r = app(ReadinessService::class)->evaluate($this->group, $this->stage);
    $kurang = collect($r->reasons)->firstWhere('code', 'guidance_minimum');

    expect($kurang->studentId)->toBe($this->mhs2->id)
        ->and($kurang->message)->toContain('7 dari minimal 8')
        ->and(collect($r->members)->firstWhere('studentId', $this->mhs1->id)->checks[0]->passed)->toBeTrue();
});

it('syarat kesiapan maju per tahap: minimum MoM & LA ditentukan Koordinator, dihitung sejak tahap utama sebelumnya (12 Des 2026)', function () {
    momDisetujui($this, 8); // tanggal pertemuan: 29 s.d. 22 hari lalu
    $sub = DB::table('document_submissions')->insertGetId([
        'ta_group_id' => $this->group, 'required_document_id' => $this->proposal,
        'file_id' => berkasUji($this->mhs1->id, $this->group), 'status' => 'approved', 'created_at' => now(), 'updated_at' => now(),
    ]);
    foreach ([$this->mhs1, $this->mhs2] as $s) {
        DB::table('document_submissions')->insert([
            'ta_group_id' => $this->group, 'required_document_id' => $this->lembar, 'student_id' => $s->id,
            'file_id' => berkasUji($s->id, $this->group), 'status' => 'approved', 'created_at' => now(), 'updated_at' => now(),
        ]);
    }
    DB::table('similarity_checks')->insert([
        'ta_group_id' => $this->group, 'study_program_id' => $this->if, 'stage_id' => $this->stage, 'document_submission_id' => $sub,
        'turnitin_percent' => 12, 'turnitin_proof_file_id' => berkasUji($this->mhs1->id, $this->group),
        'genai_percent' => 5, 'genai_proof_file_id' => berkasUji($this->mhs1->id, $this->group),
        'status' => 'passed', 'validated_by' => $this->koor->id, 'validated_at' => now(), 'created_at' => now(), 'updated_at' => now(),
    ]);
    $cek = fn (int $stage) => app(ReadinessService::class)->evaluate($this->group, $stage);
    $check = fn ($r, string $code) => collect($r->members[0]->checks)->firstWhere('code', $code);
    // Minimum LA belum diisi Koordinator: tetap minimal 1 LA tervalidasi.
    expect($cek($this->stage)->ready)->toBeFalse()->and($check($cek($this->stage), 'la_minimum'))->passed->toBeFalse()->label->toBe('LA mingguan tervalidasi minimal 1')
        ->and($check($cek($this->stage), 'la_minimum')->detail)->toBe('0 dari 1')
        ->and(collect($cek($this->stage)->members[0]->checks)->pluck('code')->all())->toBe(['guidance_minimum', 'la_minimum', 'documents_approved', 'similarity_validated']);

    $wib = now('Asia/Jakarta');
    $la = function (int $minggu, int $hariLalu, string $status = 'approved') use ($wib) {
        DB::table('weekly_activity_reports')->insert([
            'ta_group_id' => $this->group, 'week_number' => $minggu, 'period_start' => $wib->copy()->subDays($hariLalu)->toDateString(),
            'period_end' => $wib->copy()->subDays($hariLalu - 6)->toDateString(), 'file_id' => berkasUji($this->mhs1->id, $this->group),
            'status' => $status, 'submitted_by' => $this->mhs1->id, 'submitted_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
    };

    // Seminar Proposal: minimal 8 MoM dan 2 LA tervalidasi; LA yang belum divalidasi Koordinator tidak dihitung.
    DB::table('stages')->where('id', $this->stage)->update(['min_mom' => 8, 'min_la' => 2]);
    $la(1, 35);
    $la(2, 21, 'pending_coordinator');
    $r = $cek($this->stage);
    expect($r->ready)->toBeFalse()
        ->and(collect($r->reasons)->firstWhere('code', 'la_minimum')?->message)->toBe('LA mingguan tervalidasi baru 1 dari minimal 2.')
        ->and($check($r, 'la_minimum')->detail)->toBe('1 dari 2')
        ->and($check($r, 'guidance_minimum')->label)->toBe('MoM disetujui minimal 8');
    $la(3, 14);
    expect($cek($this->stage)->ready)->toBeTrue();

    // Sidang TA-I punya minimum sendiri (3 MoM, 2 LA) dan hanya menghitung MoM/LA setelah jadwal Seminar Proposal ditutup (25 hari lalu).
    $sidang = Seed::stage($this->if, $this->period, 'Sidang TA-I', 2);
    DB::table('stages')->where('id', $sidang)->update(['min_mom' => 3, 'min_la' => 2]);
    $snap = json_decode(DB::table('ta_groups')->where('id', $this->group)->value('config_snapshot'), true);
    $snap['stages'][] = ['id' => $sidang, 'name' => 'Sidang TA-I', 'order' => 2, 'phase' => 'ta_1', 'mode' => 'timeline_only', 'approval_steps' => []];
    DB::table('ta_groups')->where('id', $this->group)->update(['config_snapshot' => json_encode($snap)]);
    DB::table('timeline_activities')->insert([
        'academic_period_id' => $this->period, 'stage_id' => $this->stage, 'activity_type' => 'ta_activity', 'name' => 'Seminar Proposal',
        'week_number' => 1, 'normal_open_at' => $wib->copy()->subDays(40), 'normal_close_at' => $wib->copy()->subDays(25)->endOfDay(), 'created_at' => now(), 'updated_at' => now(),
    ]);
    $r = $cek($sidang);
    expect($check($r, 'guidance_minimum'))->label->toBe('MoM disetujui minimal 3')->passed->toBeTrue()->detail->toBe('3 dari 3 sejak Seminar Proposal')
        ->and($check($r, 'la_minimum'))->passed->toBeFalse()->detail->toBe('1 dari 2 sejak Seminar Proposal'); // LA minggu ke-1 (sebelum batas) tidak dihitung
    $la(4, 7);
    expect($check($cek($sidang), 'la_minimum')->passed)->toBeTrue();
});
