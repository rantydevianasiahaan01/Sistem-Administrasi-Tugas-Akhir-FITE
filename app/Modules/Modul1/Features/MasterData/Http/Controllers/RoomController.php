<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\MasterData\Http\Controllers;

use App\Modules\Modul1\Features\MasterData\Http\Requests\RoomRequest;
use App\Modules\Modul1\Features\MasterData\Http\Resources\RoomResource;
use App\Modules\Modul1\Features\MasterData\Models\Room;
use App\Modules\Modul1\Features\MasterData\Services\RoomService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/** /rooms (FR-M00-04; Route API §4.3): BAAF mengelola, Koordinator melihat. */
final class RoomController
{
    public function __construct(private readonly RoomService $rooms) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Room::class);

        $query = Room::query()->orderBy('name');
        if ($request->filled('filter.is_active')) {
            $query->where('is_active', $request->boolean('filter.is_active'));
        }
        if ($search = trim($request->string('search')->toString())) {
            $query->where(fn ($q) => $q->where('name', 'ilike', "%$search%")->orWhere('location', 'ilike', "%$search%"));
        }

        $perPage = min(100, max(1, $request->integer('per_page', 15)));

        return RoomResource::collection($query->paginate($perPage));
    }

    public function store(RoomRequest $request): JsonResponse
    {
        Gate::authorize('create', Room::class);

        return (new RoomResource($this->rooms->create($request->validated())))->response()->setStatusCode(Response::HTTP_CREATED);
    }

    public function update(RoomRequest $request, Room $room): RoomResource
    {
        Gate::authorize('update', $room);

        return new RoomResource($this->rooms->update($room, $request->validated()));
    }

    public function updateStatus(Request $request, Room $room): RoomResource
    {
        Gate::authorize('update', $room);
        $data = $request->validate(['is_active' => ['required', 'boolean']], [], ['is_active' => 'status aktif']);

        return new RoomResource($this->rooms->setActive($room, (bool) $data['is_active']));
    }

    public function destroy(Room $room): Response
    {
        Gate::authorize('delete', $room);
        $this->rooms->delete($room);

        return response()->noContent();
    }
}
