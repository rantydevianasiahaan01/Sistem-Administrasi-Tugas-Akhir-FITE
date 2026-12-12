<?php

declare(strict_types=1);

namespace Tests\Features\Modul2\Support;

use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul2\Features\Revisions\Models\Revision;
use Database\Seeders\Modul2RevisionDemoSeeder;
use Illuminate\Support\Facades\DB;
use Tests\Features\Modul1\Support\Seed;

/** Data uji halaman Revisi: kelompok dengan satu mahasiswa, empat dosen, berita acara terkonfirmasi, dan revisi terbuka. */
final class RevisiKelompok
{
    /**
     * @return array{student: User, lecturers: array<string, int>, groupId: int, revision: Revision}
     */
    public static function buat(): array
    {
        self::sinkronkanUrutanId();

        $program = Seed::program('RV'.random_int(100, 999));
        $period = Seed::period($program);
        $student = Seed::user(AccountType::Student, $program);
        $lecturers = [];
        foreach (['supervisor_1', 'supervisor_2', 'examiner_1', 'examiner_2'] as $role) {
            $lecturers[$role] = Seed::user(AccountType::Lecturer, $program)->id;
        }

        $groupId = Seed::group($program, $period, $lecturers['supervisor_1'], ['version' => 1]);
        $registration = Seed::registration($student->id, $period, [], 'eligible');
        DB::table('group_members')->insert([
            'ta_group_id' => $groupId, 'student_id' => $student->id, 'ta_registration_id' => $registration,
            'is_active' => true, 'joined_at' => now(),
        ]);
        $stage = Seed::stage($program, $period, 'Seminar Proposal');

        $revisionId = Modul2RevisionDemoSeeder::seed($groupId, $stage, $lecturers, $student->id);

        return ['student' => $student, 'lecturers' => $lecturers, 'groupId' => $groupId, 'revision' => Revision::query()->findOrFail($revisionId)];
    }

    /**
     * Respon mahasiswa untuk keempat lembar feedback (pengganti tombol "Isi respon contoh (demo)" yang dihapus, temuan demo 24).
     *
     * @param  array{lecturers: array<string, int>}  $k
     * @return array<int, string>
     */
    public static function tanggapan(array $k): array
    {
        $isi = [];
        foreach ($k['lecturers'] as $role => $lecturerId) {
            $isi[$lecturerId] = "Sudah diperbaiki sesuai masukan {$role}.";
        }

        return $isi;
    }

    /**
     * Data contoh (id eksplisit) membuat urutan id PostgreSQL tertinggal, jadi sinkronkan sebelum menyisipkan baris uji.
     * setval tidak ikut dibatalkan transaksi, tetapi hanya memajukan urutan sehingga tidak berbahaya.
     */
    public static function sinkronkanUrutanId(): void
    {
        foreach (DB::select("select table_name from information_schema.columns where table_schema = current_schema() and column_name = 'id'") as $row) {
            $tabel = $row->table_name;
            $urutan = DB::selectOne('select pg_get_serial_sequence(?, ?) as s', [$tabel, 'id'])->s;
            if ($urutan !== null) {
                DB::statement("select setval('{$urutan}', greatest((select coalesce(max(id), 0) from \"{$tabel}\"), (select last_value from {$urutan})), true)");
            }
        }
    }
}
