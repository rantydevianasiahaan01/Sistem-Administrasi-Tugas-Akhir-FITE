<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Graduation\Models;

use Illuminate\Database\Eloquent\Model;

/** Judul dan abstrak TA per kelompok untuk repositori (F11.5). Tabel: repository_entries (ERD Modul 2 v2.0, M11). */
final class RepositoryEntry extends Model
{
    protected $table = 'repository_entries';

    protected $fillable = ['ta_group_id', 'title', 'abstract', 'year', 'is_published'];

    protected function casts(): array
    {
        return [
            'ta_group_id' => 'integer',
            'year' => 'integer',
            'is_published' => 'boolean',
        ];
    }
}
