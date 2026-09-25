<?php

namespace App\Services;

use App\Models\Role;

class AccessGuard
{
    public static function role(Role $role): void
    {
        $actor = auth()->user();
        if ($actor->role?->slug === 'super-admin') return;
        abort_if($role->slug === 'super-admin', 403);
        self::permissions($role->permissions()->pluck('permissions.id')->all());
    }

    public static function permissions(array $ids): void
    {
        $actor = auth()->user();
        if ($actor->role?->slug === 'super-admin') return;
        $allowed = $actor->role?->permissions()->pluck('permissions.id')->all() ?? [];
        abort_if(count(array_diff($ids, $allowed)) > 0, 403, 'You cannot grant or manage access beyond your own permissions.');
    }
}
