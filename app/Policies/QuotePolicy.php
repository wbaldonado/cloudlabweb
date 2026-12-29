<?php

namespace App\Policies;

use App\Models\CRM\Quote;
use App\Models\User;
use App\Support\CrmAccess;

class QuotePolicy
{
    public function view(User $user, Quote $quote): bool
    {
        $quote->loadMissing('opportunity');

        return CrmAccess::canAccess($user)
            && (CrmAccess::role($user) !== 'sales' || (int) $quote->opportunity?->owner_id === (int) $user->id);
    }

    public function create(User $user): bool
    {
        return CrmAccess::canWrite($user);
    }

    public function send(User $user, Quote $quote): bool
    {
        return CrmAccess::canWrite($user) && $this->view($user, $quote);
    }
}
