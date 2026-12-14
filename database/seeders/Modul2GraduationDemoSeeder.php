<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Data contoh halaman Artefak Akhir (F11.1, hanya local/testing): tahap prodi "Artefak Akhir" (timeline_only, fase TA-II)
 * beserta enam Dokumen Wajib sesuai Figma M11 untuk prodi dan periode kelompok contoh. Konfigurasi ini semestinya diisi
 * Koordinator lewat Konfigurasi Prodi › Tahapan dan Dokumen Wajib (Modul 1); seeder ini hanya mempercepat demo.
 *
 * Keterangan butir ditulis setelah " · " pada nama (mis. "Poster TA · A1"); format "url" menandai butir tautan.
 * Snapshot konfigurasi kelompok yang sudah terbentuk tidak berubah (halaman Artefak Akhir membaca tabel stages langsung).
 *
 * Jalankan: php artisan db:seed --class=Modul2GraduationDemoSeeder
 */
class Modul2GraduationDemoSeeder extends Seeder
{
    /** [nama, allowed_formats, max_size_mb] */
    public const CHECKLIST = [
        ['Laporan TA final', 'pdf', 10],
        ['Artikel ilmiah · format jurnal prodi', 'pdf', 10],
        ['Kode sumber & panduan instalasi', 'zip', 10],
        ['Poster TA · A1', 'pdf', 10],
        ['Video demo sistem · maks 5 menit', 'url', 1],
        ['Abstrak Bahasa Indonesia & Inggris · 1 halaman', 'pdf', 10],
    ];

    public function run(int $groupId = 1): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }

        $group = DB::table('ta_groups')->where('id', $groupId)->first(['study_program_id', 'academic_period_id']);

        if ($group === null) {
            $this->command?->warn("Kelompok {$groupId} tidak ditemukan.");

            return;
        }

        $stageId = self::checklist((int) $group->study_program_id, (int) $group->academic_period_id);
        $this->command?->info("Checklist artefak akhir siap (tahap #$stageId, ".count(self::CHECKLIST).' butir).');
    }

    /** Buat (bila belum ada) tahap "Artefak Akhir" dan butir checklistnya; kembalikan id tahap. */
    public static function checklist(int $studyProgramId, int $periodId): int
    {
        $stageId = DB::table('stages')->where('study_program_id', $studyProgramId)->where('academic_period_id', $periodId)
            ->whereRaw('lower(name) = ?', ['artefak akhir'])->value('id');

        if ($stageId === null) {
            $order = (int) DB::table('stages')->where('study_program_id', $studyProgramId)->where('academic_period_id', $periodId)->max('order') + 1;
            $stageId = DB::table('stages')->insertGetId([
                'study_program_id' => $studyProgramId, 'academic_period_id' => $periodId, 'name' => 'Artefak Akhir',
                'order' => $order, 'phase' => 'ta_2', 'mode' => 'timeline_only', 'is_active' => true,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        foreach (self::CHECKLIST as [$name, $formats, $maxMb]) {
            DB::table('required_documents')->updateOrInsert(
                ['stage_id' => $stageId, 'name' => $name],
                ['allowed_formats' => $formats, 'max_size_mb' => $maxMb, 'scope' => 'per_group', 'is_required' => true, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            );
        }

        return (int) $stageId;
    }
}
