<?php

namespace App\Policies;

use App\Models\Company;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class RolePolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user, Company $company): bool
    {
        return $user->hasPermission('view_roles', $company->id);
    }

    public function view(User $user, Role $role, Company $company): bool
    {
        return $user->hasPermission('view_roles', $company->id);
    }

    public function create(User $user, Company $company): bool
    {
        return $user->hasPermission('manage_roles', $company->id);
    }

    public function update(User $user, Role $role, Company $company): bool
    {
        return $user->hasPermission('manage_roles', $company->id);
    }

    public function delete(User $user, Role $role, Company $company): bool
    {
        return $user->hasPermission('manage_roles', $company->id);
    }
}
