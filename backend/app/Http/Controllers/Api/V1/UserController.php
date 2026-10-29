<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Users\ListUsersRequest;
use App\Http\Requests\Users\SaveUserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\Users\UserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class UserController extends Controller
{
    public function __construct(private readonly UserService $users) {}

    public function index(ListUsersRequest $request): AnonymousResourceCollection
    {
        $search = $request->searchTerm();

        $users = User::query()
            ->when($search !== null, fn ($query) => $query->where(
                fn ($inner) => $inner->where('name', 'ilike', $search)->orWhere('email', 'ilike', $search)
            ))
            ->when($request->filled('role'), fn ($query) => $query->where('role', $request->input('role')))
            ->when($request->filled('is_active'), fn ($query) => $query->where('is_active', $request->boolean('is_active')))
            ->orderBy('name')
            ->orderBy('id')
            ->paginate($request->perPage())
            ->withQueryString();

        return UserResource::collection($users);
    }

    public function show(User $user): UserResource
    {
        Gate::authorize('view', $user);

        return new UserResource($user);
    }

    public function store(SaveUserRequest $request): JsonResponse
    {
        $user = $this->users->create($request->validated(), $request->user());

        return (new UserResource($user))->response()->setStatusCode(201);
    }

    public function update(SaveUserRequest $request, User $user): UserResource
    {
        return new UserResource($this->users->update($user, $request->validated(), $request->user()));
    }

    public function deactivate(Request $request, User $user): UserResource
    {
        Gate::authorize('changeStatus', $user);

        return new UserResource($this->users->deactivate($user, $request->user()));
    }

    public function activate(Request $request, User $user): UserResource
    {
        Gate::authorize('changeStatus', $user);

        return new UserResource($this->users->activate($user, $request->user()));
    }
}
