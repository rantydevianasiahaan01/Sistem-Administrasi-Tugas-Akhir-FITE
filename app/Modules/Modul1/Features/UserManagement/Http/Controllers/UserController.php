<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\UserManagement\Http\Controllers;

use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul1\Features\UserManagement\Http\Requests\ChangeUserRoleRequest;
use App\Modules\Modul1\Features\UserManagement\Http\Requests\ResetPasswordRequest;
use App\Modules\Modul1\Features\UserManagement\Http\Requests\StoreUserRequest;
use App\Modules\Modul1\Features\UserManagement\Http\Requests\UpdateUserRequest;
use App\Modules\Modul1\Features\UserManagement\Http\Requests\UpdateUserStatusRequest;
use App\Modules\Modul1\Features\UserManagement\Http\Resources\UserResource;
use App\Modules\Modul1\Features\UserManagement\Services\UserAccountService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;

/** Kelola Akun BAAF — Route API v3 §4.2 (T4-31). */
final class UserController extends Controller
{
    public function __construct(private readonly UserAccountService $accounts) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', User::class);

        $query = User::query()
            ->where('account_type', '<>', AccountType::Service->value)
            ->orderBy('name');

        if ($role = $request->string('filter.role')->toString()) {
            $query->where('account_type', AccountType::fromRoleName($role)->value);
        }
        if ($request->filled('filter.study_program_id')) {
            $query->where('study_program_id', $request->integer('filter.study_program_id'));
        }
        if ($request->filled('filter.status')) {
            $query->where('is_active', $request->input('filter.status') === 'active');
        }
        if ($search = trim($request->string('search')->toString())) {
            $query->where(fn ($q) => $q->where('username', 'ilike', "%$search%")->orWhere('name', 'ilike', "%$search%"));
        }

        $perPage = min(100, max(1, $request->integer('per_page', 15)));

        return UserResource::collection($query->paginate($perPage));
    }

    public function store(StoreUserRequest $request): JsonResponse
    {
        $created = $this->accounts->create($request->validated(), $request->user());

        return response()->json([
            'data' => (new UserResource($created->user))->resolve(),
            'initial_password' => $created->plainPassword, // tampil sekali; hanya hash yang disimpan
        ], 201);
    }

    public function show(User $user): UserResource
    {
        Gate::authorize('view', $user);

        return new UserResource($user);
    }

    public function update(UpdateUserRequest $request, User $user): UserResource
    {
        return new UserResource($this->accounts->update($user, $request->validated()));
    }

    public function updateStatus(UpdateUserStatusRequest $request, User $user): UserResource
    {
        return new UserResource($this->accounts->setActive($user, $request->boolean('is_active'), $request->user()));
    }

    public function updateRole(ChangeUserRoleRequest $request, User $user): UserResource
    {
        return new UserResource($this->accounts->changeRole($user, $request->string('role')->toString(), $request->user(),
            $request->integer('study_program_id') ?: null));
    }

    public function resetPassword(ResetPasswordRequest $request, User $user): JsonResponse
    {
        $plain = $this->accounts->resetPassword($user, $request->user(), $request->string('identity_type')->toString());

        return response()->json([
            'data' => ['user_id' => $user->id, 'username' => $user->username],
            'temporary_password' => $plain, // tampil sekali (AC3, AC5)
        ])->header('Cache-Control', 'no-store');
    }
}
