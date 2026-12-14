<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Grading\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Kategori keputusan hasil sidang prodi-periode (ERD v1.8.1 `result_classifications`; FR-M01-07).
 * Contoh S1IF: Lulus Tanpa Perbaikan, Lulus Dengan Perbaikan, Tidak Lulus dengan Seminar/Sidang Ulang,
 * Tidak Lulus. Dirujuk Modul 2 (`assessment_results.result_classification_id`).
 *
 * @property int $id
 * @property int $study_program_id
 * @property int $academic_period_id
 * @property string $name
 * @property string|null $description
 * @property int $order
 */
final class ResultClassification extends Model
{
    protected $table = 'result_classifications';

    protected $fillable = ['study_program_id', 'academic_period_id', 'name', 'description', 'order'];

    protected function casts(): array
    {
        return ['order' => 'integer'];
    }
}
