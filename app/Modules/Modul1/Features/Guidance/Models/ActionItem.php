<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Guidance\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

/**
 * Rencana tindak lanjut MoM (action_items, FR-M04-04 Should). Maks. 3 per MoM.
 *
 * @property int $id
 * @property int $mom_id
 * @property string $description
 * @property string $status open|done
 * @property CarbonImmutable|null $completed_at
 */
final class ActionItem extends Model
{
    protected $table = 'action_items';

    protected $fillable = ['mom_id', 'description', 'status', 'completed_at', 'completed_in_mom_id'];

    protected $attributes = ['status' => 'open'];

    protected function casts(): array
    {
        return ['completed_at' => 'immutable_datetime'];
    }
}
