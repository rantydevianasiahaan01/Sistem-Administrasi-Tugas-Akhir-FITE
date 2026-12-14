<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\MasterData\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Program studi. Hanya dibaca lewat aplikasi; ditambah lewat StudyProgramSeeder.
 *
 * @property int $id
 * @property string $code
 * @property string $name
 * @property bool $is_active
 */
final class StudyProgram extends Model
{
    protected $table = 'study_programs';

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
