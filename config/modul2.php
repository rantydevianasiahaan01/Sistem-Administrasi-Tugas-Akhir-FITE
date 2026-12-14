<?php

return [
    // Cerminkan pengajuan seminar/sidang (SubmissionStore) ke tabel assessment_submissions supaya
    // Penjadwalan (M07), dashboard, dan Ruang Ujian yang membaca database melihat statusnya.
    // Dimatikan pada phpunit.xml agar tes berkontrak palsu tidak menulis ke database tes.
    'mirror_submissions' => (bool) env('M2_MIRROR_SUBMISSIONS', true),
];
