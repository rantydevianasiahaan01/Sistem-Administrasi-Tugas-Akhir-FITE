<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Grouping\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Draf Penguji 1 & 2 sebuah kelompok (revisi 9 Des 2026). Belum memberi peran apa pun kepada dosen;
 * diterapkan lewat ExaminerAssignmentService saat dipublikasikan, lalu dihapus.
 *
 * @property int $id
 * @property int $ta_group_id
 * @property int $examiner_1_id
 * @property int $examiner_2_id
 * @property int $saved_by
 */
final class ExaminerDraft extends Model
{
    protected $table = 'examiner_drafts';

    protected $fillable = ['ta_group_id', 'examiner_1_id', 'examiner_2_id', 'saved_by'];

    protected function casts(): array
    {
        return ['ta_group_id' => 'integer', 'examiner_1_id' => 'integer', 'examiner_2_id' => 'integer', 'saved_by' => 'integer'];
    }
}
