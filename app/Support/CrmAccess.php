<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class CrmAccess
{
    public static function role(?User $user = null): string
    {
        $user = $user ?: auth()->user();
        if (! $user) {
            return '';
        }
        if ($user->is_admin || $user->crm_role === 'admin') {
            return 'admin';
        }

        return (string) ($user->crm_role ?: '');
    }

    public static function canAccess(?User $user = null): bool
    {
        return in_array(self::role($user), ['admin', 'sales', 'viewer'], true);
    }

    public static function canWrite(?User $user = null): bool
    {
        return in_array(self::role($user), ['admin', 'sales'], true);
    }

    public static function isAdmin(?User $user = null): bool
    {
        return self::role($user) === 'admin';
    }

    public static function scopeOwned(Builder $query, string $ownerColumn = 'owner_id'): Builder
    {
        if (self::role() === 'sales') {
            $query->where($ownerColumn, auth()->id());
        }

        return $query;
    }
}
