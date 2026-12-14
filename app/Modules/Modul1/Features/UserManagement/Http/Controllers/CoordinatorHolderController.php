<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\UserManagement\Http\Controllers;

use App\Models\User;
use App\Modules\Modul1\Features\UserManagement\Http\Requests\StoreCoordinatorHolderRequest;
use App\Modules\Modul1\Features\UserManagement\Models\CoordinatorAccountHolder;
use App\Modules\Modul1\Features\UserManagement\Services\UserAccountService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;

/** Pemegang akun Koordinator TA (Route API v3 §4.2, ERD v1.8.1 [D1]). */
final class CoordinatorHolderController extends Controller
{
    public function __construct(private readonly UserAccountService $accounts) {}

    public function index(User $user): JsonResponse
    {
        Gate::authorize('view', $user);

        $holders = CoordinatorAccountHolder::query()
            ->where('coordinator_user_id', $user->id)
            ->orderByDesc('started_at')->get();
        $names = User::query()->whereIn('id', $holders->pluck('lecturer_id'))->pluck('name', 'id');

        return response()->json(['data' => $holders->map(fn (CoordinatorAccountHolder $h) => [
            'id' => $h->id,
            'lecturer_id' => $h->lecturer_id,
            'lecturer_name' => $names[$h->lecturer_id] ?? null,
            'started_at' => $h->started_at->toDateString(),
            'ended_at' => $h->ended_at?->toDateString(),
            'is_current' => $h->ended_at === null,
        ])->values()]);
    }

    public function store(StoreCoordinatorHolderRequest $request, User $user): JsonResponse
    {
        $holder = $this->accounts->assignCoordinatorHolder(
            $user,
            $request->integer('lecturer_id'),
            CarbonImmutable::createFromFormat('Y-m-d', $request->string('started_at')->toString())->startOfDay(),
            $request->user(),
        );

        return response()->json(['data' => [
            'id' => $holder->id,
            'lecturer_id' => $holder->lecturer_id,
            'started_at' => $holder->started_at->toDateString(),
        ]], 201);
    }
}
