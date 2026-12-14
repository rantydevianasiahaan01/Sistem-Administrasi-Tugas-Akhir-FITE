<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Grouping\Http\Controllers;

use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Modules\Modul1\Features\Grouping\Http\Resources\GroupResource;
use App\Modules\Modul1\Features\Grouping\Models\Group;
use App\Modules\Modul1\Features\Grouping\Services\SupervisorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

/** Penetapan dan publikasi pembimbing (FR-M03-04; Route API v3 §7.3, bagian Grouping). */
final class SupervisorController
{
    public function __construct(
        private readonly SupervisorService $supervisors,
        private readonly GroupAccessGate $gate,
    ) {}

    /** PUT /groups/{group}/supervisors — penetapan langsung oleh Koordinator (belum publik). */
    public function assign(Request $request, Group $group): GroupResource
    {
        Gate::authorize('assignSupervisors', $group);
        $data = $request->validate([
            'primary_id' => ['required', 'integer'],
            'secondary_id' => ['nullable', 'integer'],
            'quota_override_reason' => ['nullable', 'string', 'max:1000'],
        ], [], ['primary_id' => 'Pembimbing 1', 'secondary_id' => 'Pembimbing 2']);

        $this->supervisors->assign(
            $group->id, (int) $data['primary_id'], isset($data['secondary_id']) ? (int) $data['secondary_id'] : null,
            $request->user()->id, null, $data['quota_override_reason'] ?? null,
        );

        return new GroupResource($this->gate->summary($group->id));
    }

    /** POST /groups/{group}/supervisors/publish (M03-04 AC4). */
    public function publish(Group $group): GroupResource
    {
        Gate::authorize('publish', $group);

        return new GroupResource($this->gate->summary($this->supervisors->publish($group)->id));
    }

    /** POST /supervisor-mappings/publish — publikasi massal; yang belum siap dilaporkan. */
    public function publishMany(Request $request): JsonResponse
    {
        Gate::authorize('create', Group::class);
        $data = $request->validate(['group_ids' => ['required', 'array', 'min:1'], 'group_ids.*' => ['integer']]);

        return response()->json(['data' => $this->supervisors->publishMany((int) $request->user()->study_program_id, $data['group_ids'])]);
    }

    /**
     * GET /supervisor-mappings — pemetaan pembimbing yang sudah dipublikasikan, untuk semua
     * pengguna prodi itu (BAAF: semua prodi, filter[study_program_id]). Filter period_id.
     */
    public function mappings(Request $request): AnonymousResourceCollection
    {
        $user = $request->user();
        abort_if(! $user->isBaaf() && $user->study_program_id === null, 403);

        $query = Group::query()->where('is_published', true)->orderByDesc('academic_period_id')->orderBy('sequence_number');
        if (! $user->isBaaf()) {
            $query->where('study_program_id', $user->study_program_id);
        } elseif ($request->filled('filter.study_program_id')) {
            $query->where('study_program_id', $request->integer('filter.study_program_id'));
        }
        if ($request->filled('period_id')) {
            $query->where('academic_period_id', $request->integer('period_id'));
        }

        $page = $query->paginate(min(100, max(1, $request->integer('per_page', 50))));
        $page->setCollection($page->getCollection()->map(fn (Group $g) => $this->gate->summary($g->id)));

        return GroupResource::collection($page);
    }
}
