<?php

declare(strict_types=1);

namespace Tests\Features\Modul2\Support;

use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul2\Features\Assessment\Livewire\ExamRoomPage;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Features\Modul1\Support\Seed;

/** Ruang Sidang TA-I dengan rubrik NS dan NB terkonfigurasi, dua mahasiswa aktif, dan daftar hadir terkirim. */
final class RuangRubrik
{
    /**
     * Ruang Sidang TA-I dengan rubrik penguji (A 40, B1 5, B2 5, C 50; porsi Penguji 1 = 35) dan dua mahasiswa.
     *
     * @return array{r: array, items: list<int>, itemsNb: list<int>, students: list<int>}
     */
    public static function buat(): array
    {
        $r = RuangUjian::buat();
        $grup = DB::table('ta_groups')->where('id', $r['groupId'])->first();
        DB::table('stages')->where('id', $r['stageId'])->update(['name' => 'Sidang TA-I', 'phase' => 'ta_1']);

        $induk = (int) DB::table('assessment_components')->insertGetId([
            'study_program_id' => $grup->study_program_id, 'academic_period_id' => $grup->academic_period_id, 'phase' => 'ta_1',
            'parent_id' => null, 'name' => 'Nilai Sidang', 'weight' => 40, 'responsible_role' => 'examiner_1',
        ]);
        DB::table('component_assessor_shares')->insert([
            ['assessment_component_id' => $induk, 'assessor_role' => 'examiner_1', 'share' => 35],
            ['assessment_component_id' => $induk, 'assessor_role' => 'examiner_2', 'share' => 35],
            ['assessment_component_id' => $induk, 'assessor_role' => 'supervisor', 'share' => 15],
        ]);

        $items = [];
        foreach ([['A · Deliverables', 40], ['B1 · Presentasi: Delivery', 5], ['B2 · Presentasi: Organization', 5], ['C · Tanya jawab', 50]] as [$nama, $bobot]) {
            $items[] = (int) DB::table('assessment_components')->insertGetId([
                'study_program_id' => $grup->study_program_id, 'academic_period_id' => $grup->academic_period_id, 'phase' => 'ta_1',
                'parent_id' => $induk, 'name' => $nama, 'weight' => $bobot, 'responsible_role' => 'examiner_1',
            ]);
        }

        $mahasiswa = [$r['student']->id];
        $kedua = Seed::user(AccountType::Student, null);
        foreach ([$r['student']->id, $kedua->id] as $id) {
            DB::table('group_members')->insert([
                'ta_group_id' => $r['groupId'], 'student_id' => $id,
                'ta_registration_id' => Seed::registration($id, (int) $grup->academic_period_id, [], 'eligible'),
                'is_active' => true, 'joined_at' => now(),
            ]);
        }

        // Nilai Bimbingan (NB, 45%): dinilai pembimbing, porsi 50% per pembimbing; butir A 20, B1 20, B2 30, C1 20, C2 10.
        $nb = (int) DB::table('assessment_components')->insertGetId([
            'study_program_id' => $grup->study_program_id, 'academic_period_id' => $grup->academic_period_id, 'phase' => 'ta_1',
            'parent_id' => null, 'name' => 'Nilai Bimbingan', 'weight' => 45, 'responsible_role' => 'supervisor',
        ]);
        DB::table('component_assessor_shares')->insert(['assessment_component_id' => $nb, 'assessor_role' => 'supervisor', 'share' => 50]);
        $itemsNb = [];
        foreach ([['A · Personality', 20], ['B1 · Proses bimbingan', 20], ['B2 · Proses bimbingan 2', 30], ['C1 · Penguasaan materi', 20], ['C2 · Penguasaan skill', 10]] as [$nama, $bobot]) {
            $itemsNb[] = (int) DB::table('assessment_components')->insertGetId([
                'study_program_id' => $grup->study_program_id, 'academic_period_id' => $grup->academic_period_id, 'phase' => 'ta_1',
                'parent_id' => $nb, 'name' => $nama, 'weight' => $bobot, 'responsible_role' => 'supervisor',
            ]);
        }

        // Tab Pelaksanaan & penilaian baru terbuka setelah Ketua Sidang mengunggah daftar hadir.
        $berkas = (int) DB::table('files')->insertGetId([
            'original_name' => 'hadir.pdf', 'stored_name' => 'hadir.pdf', 'path' => 'hadir.pdf', 'mime_type' => 'application/pdf',
            'size' => 10, 'checksum_sha256' => str_repeat('b', 64), 'uploaded_by' => $r['lecturers']['supervisor_1'], 'uploaded_at' => now(),
        ]);
        DB::table('attendance_sheets')->insert([
            'assessment_schedule_id' => $r['scheduleId'], 'version' => 1, 'file_id' => $berkas,
            'uploaded_by' => $r['lecturers']['supervisor_1'], 'uploaded_at' => now(),
        ]);

        return ['r' => $r, 'items' => $items, 'itemsNb' => $itemsNb, 'students' => [$r['student']->id, $kedua->id]];
    }

    /**
     * Satu dosen mengirim nilai seragam untuk semua butir dan mahasiswa lewat halaman Ruang Ujian.
     *
     * @param  array{r: array, items: list<int>, itemsNb: list<int>, students: list<int>}  $ruang
     */
    public static function kirimNilai(array $ruang, string $peran, float $nilai): void
    {
        test()->actingAs(User::query()->findOrFail($ruang['r']['lecturers'][$peran]));
        $halaman = Livewire::test(ExamRoomPage::class, ['scheduleId' => $ruang['r']['scheduleId']])->call('pilihTab', 'pelaksanaan');
        $butir = str_starts_with($peran, 'supervisor') ? [...$ruang['items'], ...$ruang['itemsNb']] : $ruang['items'];

        foreach ($ruang['students'] as $mahasiswa) {
            foreach ($butir as $id) {
                $halaman->set("nilai.{$mahasiswa}.{$id}", $nilai)->set("fakta.{$mahasiswa}.{$id}", 'Bukti pengamatan.');
            }
        }

        $halaman->call('kirimNilai')->assertHasNoErrors();
    }
}
