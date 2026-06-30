<?php

namespace App\Policies;

use App\Models\MaProject;
use App\Models\User;

class MaProjectPolicy
{
    public function viewAny(User $user): bool
    {
        return (bool) $user->is_admin;
    }

    public function view(User $user, MaProject $project): bool
    {
        return (bool) $user->is_admin;
    }

    public function create(User $user): bool
    {
        return (bool) $user->is_admin;
    }

    public function update(User $user, MaProject $project): bool
    {
        return (bool) $user->is_admin;
    }

    public function delete(User $user, MaProject $project): bool
    {
        return (bool) $user->is_admin;
    }
}
