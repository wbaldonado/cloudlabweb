<?php

namespace App\Policies;

use App\Models\CRM\Campaign;
use App\Models\User;
use App\Support\CrmAccess;

class CampaignPolicy
{
    public function viewAny(User $user): bool
    {
        return CrmAccess::isAdmin($user);
    }

    public function view(User $user, Campaign $campaign): bool
    {
        return CrmAccess::isAdmin($user);
    }

    public function create(User $user): bool
    {
        return CrmAccess::isAdmin($user);
    }

    public function update(User $user, Campaign $campaign): bool
    {
        return CrmAccess::isAdmin($user);
    }

    public function delete(User $user, Campaign $campaign): bool
    {
        return CrmAccess::isAdmin($user);
    }

    public function send(User $user, Campaign $campaign): bool
    {
        return CrmAccess::isAdmin($user);
    }
}
