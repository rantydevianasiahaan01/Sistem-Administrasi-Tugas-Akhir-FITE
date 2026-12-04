<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Announcements\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Target prodi pengumuman (tabel announcement_study_program, PK komposit).
 * Hanya diisi bila announcements.target_type = 'program'.
 *
 * @property int $announcement_id
 * @property int $study_program_id
 */
final class AnnouncementTarget extends Model
{
    protected $table = 'announcement_study_program';

    public $timestamps = false;

    public $incrementing = false;

    protected $primaryKey = 'announcement_id';

    protected $fillable = ['announcement_id', 'study_program_id'];

    protected function casts(): array
    {
        return ['announcement_id' => 'integer', 'study_program_id' => 'integer'];
    }
}
