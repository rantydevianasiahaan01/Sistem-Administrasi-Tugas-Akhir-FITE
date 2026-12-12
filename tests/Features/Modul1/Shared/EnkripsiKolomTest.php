<?php

declare(strict_types=1);

// FR-M00-11 AC1: catatan bebas (feedback LA, catatan pengembalian/pembatalan, komentar review, catatan validasi)
// tersimpan terenkripsi AES-256; baris lama teks biasa tetap terbaca dan dapat dienkripsi dengan perintah.

use App\Modules\Modul1\Features\Documents\Models\DocumentReview;
use App\Modules\Modul1\Features\Documents\Models\SimilarityCheck;
use App\Modules\Modul1\Features\Guidance\Models\GuidanceForm;
use App\Modules\Modul1\Features\Guidance\Models\MeetingMinute;
use App\Modules\Modul1\Features\Guidance\Models\MomFeedback;
use App\Modules\Modul1\Features\WeeklyReports\Models\LaFeedback;
use App\Modules\Modul1\Features\WeeklyReports\Models\WeeklyReport;
use App\Shared\Casts\EncryptedText;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

it('cast menyimpan ciphertext dan membaca kembali teks asli', function () {
    $cast = new EncryptedText;
    $m = new DocumentReview;
    $stored = $cast->set($m, 'comment', 'Perbaiki Bab 2', []);

    expect($stored)->not->toContain('Perbaiki')
        ->and(EncryptedText::looksEncrypted($stored))->toBeTrue()
        ->and(Crypt::decryptString($stored))->toBe('Perbaiki Bab 2')
        ->and($cast->get($m, 'comment', $stored, []))->toBe('Perbaiki Bab 2')
        ->and($cast->set($m, 'comment', null, []))->toBeNull();
});

it('baris lama teks biasa tetap terbaca apa adanya', function () {
    expect((new EncryptedText)->get(new DocumentReview, 'comment', 'catatan lama', []))->toBe('catatan lama')
        ->and(EncryptedText::looksEncrypted('catatan lama'))->toBeFalse();
});

it('semua kolom terdaftar benar-benar memakai cast pada modelnya', function () {
    $models = [
        'la_feedbacks' => LaFeedback::class,
        'mom_feedbacks' => MomFeedback::class,
        'weekly_activity_reports' => WeeklyReport::class,
        'minutes_of_meetings' => MeetingMinute::class,
        'guidance_forms' => GuidanceForm::class,
        'document_reviews' => DocumentReview::class,
        'similarity_checks' => SimilarityCheck::class,
    ];
    foreach (EncryptedText::COLUMNS as $table => $cols) {
        /** @var Model $m */
        $m = new $models[$table];
        expect($m->getTable())->toBe($table);
        foreach ($cols as $c) {
            expect($m->getCasts()[$c] ?? null)->toBe(EncryptedText::class);
        }
    }
});
