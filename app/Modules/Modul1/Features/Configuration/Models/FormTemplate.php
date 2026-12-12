<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Configuration\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

/**
 * Template form resmi (tabel form_templates, ERD v1.8.1; migrasi 05). Satu template aktif per
 * jenis per prodi-periode (partial unique index form_templates_one_active_per_type). Versi lama
 * tetap tersimpan dengan is_active = false. Berkasnya di tabel `files` (fitur Files).
 *
 * @property int $id
 * @property int $study_program_id
 * @property int $academic_period_id
 * @property string $type mom|la|spm_sempro
 * @property int $file_id
 * @property bool $is_active
 * @property int $uploaded_by
 * @property CarbonImmutable $uploaded_at
 */
final class FormTemplate extends Model
{
    /** Jenis template (FR-M04-10). */
    public const TYPES = [
        'mom' => 'Minutes of Meeting (MoM) bimbingan',
        'la' => 'Laporan Kegiatan (LA) mingguan',
        'lembar_bimbingan' => 'Lembar / formulir bimbingan',
        'spm_sempro' => 'SPM Seminar Proposal',
    ];

    protected $table = 'form_templates';

    protected $fillable = ['study_program_id', 'academic_period_id', 'type', 'file_id', 'is_active', 'uploaded_by', 'uploaded_at'];

    protected function casts(): array
    {
        return [
            'study_program_id' => 'integer',
            'academic_period_id' => 'integer',
            'file_id' => 'integer',
            'is_active' => 'boolean',
            'uploaded_by' => 'integer',
            'uploaded_at' => 'immutable_datetime',
        ];
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }
}
