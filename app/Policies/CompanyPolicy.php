<?php

namespace App\Policies;

use App\Models\Company;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class CompanyPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->hasPermission('view_companies');
    }

    public function view(User $user, Company $company): bool
    {
        return $user->hasPermission('view_companies') ||
               $user->companies()->where('company_id', $company->id)->exists();
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('manage_companies');
    }

    public function update(User $user, Company $company): bool
    {
        return $user->hasPermission('manage_companies') ||
               $user->companies()->where('company_id', $company->id)
                   ->whereHas('role', fn ($query) => $query->whereIn('name', ['owner', 'manager']))
                   ->exists();
    }

    public function delete(User $user, Company $company): bool
    {
        return $user->hasPermission('manage_companies') ||
               $user->companies()->where('company_id', $company->id)
                   ->whereHas('role', fn ($query) => $query->where('name', 'owner'))
                   ->exists();
    }

    public function assignUser(User $user, Company $company): bool
    {
        return $user->hasPermission('manage_companies') ||
               $user->companies()->where('company_id', $company->id)
                   ->whereHas('role', fn ($query) => $query->whereIn('name', ['owner', 'manager']))
                   ->exists();
    }
}
