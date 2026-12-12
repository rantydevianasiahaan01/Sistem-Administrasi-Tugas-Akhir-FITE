<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\MasterData\Http\Resources;

use App\Modules\Modul1\Features\MasterData\Models\AcademicPeriod;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin AcademicPeriod */
final class AcademicPeriodResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'study_program_id' => $this->study_program_id,
            'study_program' => $this->whenLoaded('studyProgram', fn () => [
                'id' => $this->studyProgram->id,
                'code' => $this->studyProgram->code,
                'name' => $this->studyProgram->name,
            ]),
            'name' => $this->name,
            'semester' => $this->semester,
            'semester_label' => $this->semester === 'odd' ? 'Ganjil' : 'Genap',
            'start_date' => $this->start_date->toDateString(),
            'end_date' => $this->end_date->toDateString(),
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
        ];
    }
}
