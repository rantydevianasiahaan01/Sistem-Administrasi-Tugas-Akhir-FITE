<?php

declare(strict_types=1);

namespace Tests\Features\Modul2\Support;

use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Contracts\Modul1\Groups\GroupSummary;
use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul2\Features\Graduation\Services\GraduationDemo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\Features\Modul1\Support\Seed;

/**
 * Data uji halaman Kelulusan BAAF (Verifikasi Artefak, Penerbitan Surat): kelompok dua mahasiswa dengan judul TA,
 * artefak akhir yang sudah disetujui Pembimbing 1, dan (opsional) seluruh syarat penerbitan surat terpenuhi.
 */
final class KelulusanBaaf
{
    public const JUDUL = 'Sistem Rekomendasi Topik Tugas Akhir Berbasis Kemiripan Semantik pada Repositori FITE';

    /** @return array<string, mixed> data KelulusanKelompok + baaf, student2, summary */
    public static function artefakMenunggu(): array
    {
        $k = KelulusanKelompok::buat();
        $student2 = KelulusanKelompok::anggotaBaru($k);
        DB::table('ta_groups')->where('id', $k['groupId'])->update(['current_title' => self::JUDUL]);

        app(GraduationDemo::class)->artifactsAwaitingBaaf(self::summary($k['groupId']));

        return $k + ['baaf' => Seed::user(AccountType::Baaf), 'student2' => $student2, 'summary' => self::summary($k['groupId'])];
    }

    /** Kelompok yang seluruh syarat penerbitan STMS & SKL-nya terpenuhi, belum ada surat. */
    public static function siapSurat(): array
    {
        $k = self::artefakMenunggu();
        app(GraduationDemo::class)->lettersReady($k['summary'], $k['baaf']);

        return $k;
    }

    public static function summary(int $groupId): GroupSummary
    {
        return app(GroupAccessGate::class)->summary($groupId);
    }

    /** PDF kecil yang lolos validasi isi. */
    public static function pdf(string $name = 'Surat.pdf', int $padKb = 0): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF\n".str_repeat('0', $padKb * 1024));
    }

    /** Ubah syarat: revisi Sidang TA-II belum disetujui. */
    public static function revisiBelumSelesai(int $groupId): void
    {
        DB::table('revisions')->where('ta_group_id', $groupId)->update(['status' => 'in_progress', 'completed_at' => null]);
    }

    /** Ubah syarat: nilai akhir TA-II mahasiswa di bawah BC. */
    public static function nilaiKurang(User $student): void
    {
        DB::table('final_grades')->where('student_id', $student->id)->where('phase', 'ta_2')->update(['letter' => 'C', 'final_score' => 55]);
    }
}
