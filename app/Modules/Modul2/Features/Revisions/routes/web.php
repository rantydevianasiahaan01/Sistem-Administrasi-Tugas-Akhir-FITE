<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function (): void {
    // Mahasiswa: unggah revisi dan tanggapan (F09.2).
    Route::view('revisi', 'modul2-revisions::pages.student-revision')->name('revisions.index');

    // Temuan demo 22: persetujuan revisi (F09.3) dan tenggat kini di tab Revisi Ruang Ujian. URL lama tetap hidup
    // untuk tautan notifikasi: dengan ?revisi=ID ke tab Revisi ruang kelompoknya, tanpa ID ke Persetujuan › Revisi.
    Route::get('persetujuan-revisi', function (Request $request) {
        $revisionId = (int) $request->query('revisi', 0);
        $scheduleId = $revisionId > 0
            ? DB::table('revisions as r')->join('assessment_results as a', 'a.id', '=', 'r.assessment_result_id')
                ->where('r.id', $revisionId)->value('a.assessment_schedule_id')
            : null;

        return $scheduleId !== null
            ? redirect()->route('m2.exam-room.show', ['schedule' => (int) $scheduleId, 'tab' => 'revisi'])
            : redirect()->route('m2.submissions.approvals', ['tab' => 'revisi']);
    })->name('revisions.approvals');
});
