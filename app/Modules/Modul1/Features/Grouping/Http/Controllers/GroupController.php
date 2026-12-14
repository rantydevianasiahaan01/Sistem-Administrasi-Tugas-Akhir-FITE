<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Grouping\Http\Controllers;

use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Modules\Modul1\Features\Grouping\Http\Requests\GroupRequest;
use App\Modules\Modul1\Features\Grouping\Http\Resources\GroupResource;
use App\Modules\Modul1\Features\Grouping\Models\Group;
use App\Modules\Modul1\Features\Grouping\Models\GroupLecturer;
use App\Modules\Modul1\Features\Grouping\Services\GroupNaming;
use App\Modules\Modul1\Features\Grouping\Services\GroupService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/** /groups (FR-M03-02, FR-M03-10; Route API v3 §7.1). */
final class GroupController
{
    public function __construct(
        private readonly GroupService $groups,
        private readonly GroupNaming $naming,
        private readonly GroupAccessGate $gate,
    ) {}

    /**
     * Koordinator dibatasi prodinya; BAAF boleh memfilter filter[study_program_id].
     * Filter: period_id, supervisor_id (pembimbing aktif). Filter stage_id menunggu
     * fitur pengajuan per tahap (Modul 2) sehingga belum diterapkan.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Group::class);
        $user = $request->user();

        $query = Group::query()->orderBy('academic_period_id', 'desc')->orderBy('sequence_number');
        if (! $user->isBaaf()) {
            $query->where('study_program_id', $user->study_program_id);
        } elseif ($request->filled('filter.study_program_id')) {
            $query->where('study_program_id', $request->integer('filter.study_program_id'));
        }
        if ($request->filled('period_id')) {
            $query->where('academic_period_id', $request->integer('period_id'));
        }
        if ($request->filled('supervisor_id')) {
            $query->whereIn('id', GroupLecturer::query()->select('ta_group_id')
                ->where('lecturer_id', $request->integer('supervisor_id'))
                ->whereIn('role', ['supervisor_1', 'supervisor_2'])->where('is_active', true));
        }

        $page = $query->paginate(min(100, max(1, $request->integer('per_page', 15))));
        $page->setCollection($page->getCollection()->map(fn (Group $g) => $this->gate->summary($g->id)));

        return GroupResource::collection($page);
    }

    /** M03-10 AC1: usulan nama berikutnya di periode aktif prodi Koordinator. */
    public function nextName(Request $request): JsonResponse
    {
        Gate::authorize('create', Group::class);
        $programId = (int) $request->user()->study_program_id;
        $period = $this->groups->activePeriod($programId);

        return response()->json(['data' => [
            'name' => $this->naming->nextName($programId, $period->id),
            'sequence_number' => $this->naming->nextSequence($programId, $period->id),
            'period_id' => $period->id,
        ]]);
    }

    /** M03-02 AC2: mahasiswa Layak tanpa kelompok di periode aktif prodi Koordinator. */
    public function availableStudents(Request $request): JsonResponse
    {
        Gate::authorize('create', Group::class);
        $period = $this->groups->activePeriod((int) $request->user()->study_program_id);

        return response()->json(['data' => $this->groups->availableStudents($period->id)]);
    }

    public function store(GroupRequest $request): JsonResponse
    {
        Gate::authorize('create', Group::class);
        $user = $request->user();

        $group = $this->groups->create($user, (int) $user->study_program_id, $request->validated('name'), $request->validated('member_ids'));

        return (new GroupResource($this->gate->summary($group->id)))->response()->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(Group $group): GroupResource
    {
        Gate::authorize('view', $group);

        return new GroupResource($this->gate->summary($group->id));
    }

    public function update(GroupRequest $request, Group $group): GroupResource
    {
        Gate::authorize('update', $group);

        $this->groups->update($group, $request->validated('name'), $request->validated('member_ids'));

        return new GroupResource($this->gate->summary($group->id));
    }

    /** POST /groups/{group}/publish: kelompok Draf dipublikasikan ke anggotanya (HTML v6 langkah 4). */
    public function publish(Group $group): GroupResource
    {
        Gate::authorize('update', $group);

        $this->groups->publish($group);

        return new GroupResource($this->gate->summary($group->id));
    }

    public function destroy(Group $group): Response
    {
        Gate::authorize('delete', $group);
        $this->groups->delete($group);

        return response()->noContent();
    }
}
