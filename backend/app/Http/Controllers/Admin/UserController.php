<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateUserRequest;
use App\Http\Resources\RoleResource;
use App\Http\Resources\UserResource;
use App\Models\Role;
use App\Models\User;
use App\Support\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    public function staff(Request $request)
    {
        Gate::authorize('staff');

        $users = User::query()
            ->with('role')
            ->where(function ($query) {
                $query->where('is_admin', true)
                    ->orWhereHas('role', fn ($q) => $q->whereIn('slug', Role::STAFF_SLUGS));
            })
            ->orderBy('name')
            ->get();

        return UserResource::collection($users);
    }

    public function roles(Request $request)
    {
        Gate::authorize('admin');

        $roles = Role::query()->orderBy('id')->get();

        return RoleResource::collection($roles);
    }

    public function index(Request $request)
    {
        Gate::authorize('admin');

        $users = User::query()
            ->with('role')
            ->withCount(['inquiries', 'favorites'])
            ->when($request->query('keyword'), function ($query, string $keyword) {
                $query->where(function ($query) use ($keyword) {
                    $query->where('name', 'like', "%{$keyword}%")
                        ->orWhere('email', 'like', "%{$keyword}%");
                });
            })
            ->latest()
            ->paginate((int) $request->query('per_page', 20));

        return UserResource::collection($users);
    }

    public function show(Request $request, User $user)
    {
        Gate::authorize('admin');

        $user->load('role')->loadCount(['inquiries', 'favorites']);

        return new UserResource($user);
    }

    public function update(UpdateUserRequest $request, User $user)
    {
        Gate::authorize('admin');

        $payload = $request->validated();
        $isSelf = $request->user()->id === $user->id;

        if (array_key_exists('is_admin', $payload) && $isSelf && (bool) $user->is_admin && ! $payload['is_admin']) {
            throw ValidationException::withMessages([
                'is_admin' => ['自分自身の管理者権限を外すことはできません。'],
            ]);
        }

        if (array_key_exists('is_admin', $payload) && (bool) $user->is_admin && ! $payload['is_admin']) {
            $remainingAdmins = User::query()
                ->where('is_admin', true)
                ->where('id', '!=', $user->id)
                ->count();
            if ($remainingAdmins === 0) {
                throw ValidationException::withMessages([
                    'is_admin' => ['最後の管理者権限は解除できません。'],
                ]);
            }
        }

        $previous = [
            'name' => $user->name,
            'email' => $user->email,
            'role_id' => $user->role_id,
            'is_admin' => (bool) $user->is_admin,
        ];

        $user->fill($payload)->save();

        ActivityLogger::log($request, 'user.updated', $user, [
            'previous' => $previous,
            'changes' => array_intersect_key($payload, $previous),
        ]);

        return new UserResource($user->load('role')->loadCount(['inquiries', 'favorites']));
    }
}
