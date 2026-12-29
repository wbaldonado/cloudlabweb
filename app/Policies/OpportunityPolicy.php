<?php

namespace App\Policies;

use App\Models\CRM\Deal;
use App\Models\User;
use App\Support\CrmAccess;

class OpportunityPolicy
{
    public function viewAny(User $user): bool
    {
        return CrmAccess::canAccess($user);
    }

    public function view(User $user, Deal $deal): bool
    {
        return $this->ownsOrAdmin($user, $deal);
    }

    public function create(User $user): bool
    {
        return CrmAccess::canWrite($user);
    }

    public function update(User $user, Deal $deal): bool
    {
        return CrmAccess::canWrite($user) && $this->ownsOrAdmin($user, $deal);
    }

    public function delete(User $user, Deal $deal): bool
    {
        return $this->update($user, $deal);
    }

    protected function ownsOrAdmin(User $user, Deal $deal): bool
    {
        if (! CrmAccess::canAccess($user)) {
            return false;
        }
        if (CrmAccess::role($user) !== 'sales') {
            return true;
        }

        return (int) $deal->owner_id === (int) $user->id;
    }
}
