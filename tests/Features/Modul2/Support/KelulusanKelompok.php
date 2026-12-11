<?php

declare(strict_types=1);

namespace Tests\Features\Modul2\Support;

use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul2\Features\Graduation\Services\ArtifactChecklistReader;
use Database\Seeders\Modul2GraduationDemoSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Livewire\Features\SupportTesting\Testable;
use Tests\Features\Modul1\Support\Seed;

/**
 * Data uji M11 (Artefak Akhir, Kelulusan & Surat): kelompok dengan satu mahasiswa anggota, empat dosen,
 * jadwal sidang terbit, dan (opsional) checklist artefak prodi dari Modul2GraduationDemoSeeder.
 */
final class KelulusanKelompok
{
    /**
     * @return array{student: User, lecturers: array<string, int>, groupId: int, scheduleId: int, programId: int, periodId: int, programCode: string}
     */
    public static function buat(bool $checklist = true): array
    {
        $r = RuangUjian::buat();
        $grup = DB::table('ta_groups')->where('id', $r['groupId'])->first(['study_program_id', 'academic_period_id']);
        self::anggota($r['groupId'], $r['student'], (int) $grup->academic_period_id);

        if ($checklist) {
            Modul2GraduationDemoSeeder::checklist((int) $grup->study_program_id, (int) $grup->academic_period_id);
        }

        return $r + [
            'programId' => (int) $grup->study_program_id,
            'periodId' => (int) $grup->academic_period_id,
            'programCode' => (string) DB::table('study_programs')->where('id', $grup->study_program_id)->value('code'),
        ];
    }

    /** Mahasiswa kedua pada kelompok yang sama. */
    public static function anggotaBaru(array $k): User
    {
        $student = Seed::user(AccountType::Student, $k['programId']);
        self::anggota($k['groupId'], $student, $k['periodId']);

        return $student;
    }

    /**
     * Isi seluruh butir checklist lewat halaman Artefak Akhir seperti mahasiswa sungguhan (pengganti tombol "Isi semua
     * contoh (demo)" yang dihapus, temuan demo 39): berkas sesuai format butir, atau tautan untuk butir bertipe URL.
     */
    public static function isiSemuaArtefak(Testable $page): Testable
    {
        $grup = DB::table('ta_groups')->join('group_members as m', 'm.ta_group_id', '=', 'ta_groups.id')
            ->where('m.student_id', auth()->id())->first(['ta_groups.study_program_id', 'ta_groups.academic_period_id']);

        foreach (app(ArtifactChecklistReader::class)->items((int) $grup->study_program_id, (int) $grup->academic_period_id) as $item) {
            if ($item->isLink()) {
                $page->call('bukaTautan', $item->id)->set('tautan', 'https://youtu.be/demo-'.$item->id)->call('simpanTautan');

                continue;
            }

            $ext = $item->fileFormats()[0] ?? 'pdf';
            $isi = $ext === 'pdf' ? "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF\n" : "PK\x03\x04".str_repeat("\0", 26);
            $page->set("berkas.{$item->id}", UploadedFile::fake()->createWithContent("artefak-{$item->id}.{$ext}", $isi));
        }

        return $page;
    }

    /** id butir checklist menurut nama tampilannya (sebelum " · "). */
    public static function butir(array $k, string $name): int
    {
        return (int) DB::table('required_documents as d')->join('stages as s', 's.id', '=', 'd.stage_id')
            ->where('s.study_program_id', $k['programId'])->where('s.academic_period_id', $k['periodId'])
            ->where('d.name', 'like', $name.'%')->value('d.id');
    }

    public static function berkas(int $uploader, string $name, ?string $checksum = null): int
    {
        return (int) DB::table('files')->insertGetId([
            'original_name' => $name, 'stored_name' => $name, 'path' => 'uji/'.uniqid().'-'.$name, 'mime_type' => 'application/pdf',
            'size' => 10, 'checksum_sha256' => $checksum ?? hash('sha256', $name.uniqid()), 'uploaded_by' => $uploader, 'uploaded_at' => now(),
        ]);
    }

    /** STMS terbit untuk mahasiswa kelompok: keputusan Sidang TA-II "Lulus Dengan Perbaikan" + surat bernomor. */
    public static function stms(array $k, string $nomor = '112/STMS/FITE/VII/2027', ?string $checksum = null): int
    {
        $checksum ??= str_pad('91654e', 64, '0');
        $pembimbing = $k['lecturers']['supervisor_1'];
        $beritaAcara = (int) DB::table('minutes_submissions')->insertGetId([
            'assessment_schedule_id' => $k['scheduleId'], 'version' => 1, 'minutes_number' => 'BA-'.$k['scheduleId'], 'outcome' => 'passed_with_revision',
            'file_id' => self::berkas($pembimbing, 'ba.pdf'), 'submitted_by' => $pembimbing, 'submitted_at' => now(),
        ]);
        $hasil = (int) DB::table('assessment_results')->insertGetId([
            'assessment_schedule_id' => $k['scheduleId'], 'outcome' => 'passed_with_revision', 'minutes_number' => 'BA-'.$k['scheduleId'],
            'decided_by' => $pembimbing, 'decided_at' => now(), 'minutes_submission_id' => $beritaAcara,
        ]);

        return self::surat($k, 'stms', $nomor, $checksum, ['assessment_result_id' => $hasil]);
    }

    /** SKL terbit (nilai TA-II dipublikasikan), opsional ditandai siap yudisium. */
    public static function skl(array $k, bool $siapYudisium = true, string $nomor = '087/SKL/S1IF/VIII/2027'): int
    {
        $nilai = (int) DB::table('final_grades')->insertGetId([
            'ta_group_id' => $k['groupId'], 'student_id' => $k['student']->id, 'academic_period_id' => $k['periodId'], 'phase' => 'ta_2',
            'final_score' => 85, 'letter' => 'A', 'status' => 'published', 'finalized_at' => now(), 'published_at' => now(),
            'created_at' => now(), 'updated_at' => now(),
        ]);

        return self::surat($k, 'skl', $nomor, hash('sha256', $nomor), ['final_grade_id' => $nilai, 'is_yudisium_ready' => $siapYudisium]);
    }

    /** @param  array<string, mixed>  $extra */
    private static function surat(array $k, string $type, string $nomor, string $checksum, array $extra): int
    {
        $baaf = Seed::user(AccountType::Baaf);

        return (int) DB::table('graduation_letters')->insertGetId([
            'ta_group_id' => $k['groupId'], 'student_id' => $k['student']->id, 'type' => $type, 'letter_number' => $nomor,
            'file_id' => self::berkas($baaf->id, strtoupper($type).'.pdf', $checksum), 'issued_by' => $baaf->id, 'issued_on' => now()->toDateString(),
            'created_at' => now(), 'updated_at' => now(),
        ] + $extra);
    }

    private static function anggota(int $groupId, User $student, int $periodId): void
    {
        $registration = Seed::registration($student->id, $periodId, [], 'eligible');
        DB::table('group_members')->insert([
            'ta_group_id' => $groupId, 'student_id' => $student->id, 'ta_registration_id' => $registration,
            'is_active' => true, 'joined_at' => now(),
        ]);
    }
}
