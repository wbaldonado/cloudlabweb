<?php

namespace App\Policies;

use App\Models\CRM\Contact;
use App\Models\User;
use App\Support\CrmAccess;

class ContactPolicy
{
    public function viewAny(User $user): bool
    {
        return CrmAccess::canAccess($user);
    }

    public function view(User $user, Contact $contact): bool
    {
        return $this->ownsOrAdmin($user, $contact);
    }

    public function create(User $user): bool
    {
        return CrmAccess::canWrite($user);
    }

    public function update(User $user, Contact $contact): bool
    {
        return CrmAccess::canWrite($user) && $this->ownsOrAdmin($user, $contact);
    }

    public function delete(User $user, Contact $contact): bool
    {
        return $this->update($user, $contact);
    }

    public function export(User $user): bool
    {
        return CrmAccess::canAccess($user);
    }

    protected function ownsOrAdmin(User $user, Contact $contact): bool
    {
        if (! CrmAccess::canAccess($user)) {
            return false;
        }
        if (CrmAccess::role($user) !== 'sales') {
            return true;
        }

        return (int) $contact->owner_id === (int) $user->id;
    }
}
