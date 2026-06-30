<?php

namespace App\Policies;

use App\Models\Company;
use App\Models\User;

class CompanyPolicy
{
    public function viewAny(User $user): bool
    {
        return (bool) $user->is_admin;
    }

    public function create(User $user): bool
    {
        return (bool) $user->is_admin;
    }

    public function update(User $user, Company $company): bool
    {
        return (bool) $user->is_admin;
    }

    public function delete(User $user, Company $company): bool
    {
        return (bool) $user->is_admin;
    }
}
