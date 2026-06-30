<?php

namespace App\Policies;

use App\Models\Negotiation;
use App\Models\User;

class NegotiationPolicy
{
    public function viewAny(User $user): bool
    {
        return (bool) $user->is_admin;
    }

    public function view(User $user, Negotiation $negotiation): bool
    {
        return (bool) $user->is_admin
            || $negotiation->buyer_user_id === $user->id
            || $negotiation->staff_user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return (bool) $user->is_admin;
    }

    public function update(User $user, Negotiation $negotiation): bool
    {
        return (bool) $user->is_admin;
    }

    public function delete(User $user, Negotiation $negotiation): bool
    {
        return (bool) $user->is_admin;
    }
}
