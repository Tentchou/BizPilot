<?php

namespace App\Policies;

use App\Models\Category;
use App\Models\Company;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class CategoryPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user, Company $company): bool
    {
        return $user->hasPermission('view_categories', $company->id);
    }

    public function view(User $user, Category $category, Company $company): bool
    {
        return $user->hasPermission('view_categories', $company->id) && $category->company_id === $company->id;
    }

    public function create(User $user, Company $company): bool
    {
        return $user->hasPermission('manage_categories', $company->id) ||
               $user->companies()->where('company_id', $company->id)
                   ->whereHas('role', fn ($query) => $query->whereIn('name', ['owner', 'manager']))
                   ->exists();
    }

    public function update(User $user, Category $category, Company $company): bool
    {
        return $user->hasPermission('manage_categories', $company->id) ||
               $user->companies()->where('company_id', $company->id)
                   ->whereHas('role', fn ($query) => $query->whereIn('name', ['owner', 'manager']))
                   ->exists();
    }

    public function delete(User $user, Category $category, Company $company): bool
    {
        return $user->hasPermission('manage_categories', $company->id) ||
               $user->companies()->where('company_id', $company->id)
                   ->whereHas('role', fn ($query) => $query->whereIn('name', ['owner', 'manager']))
                   ->exists();
    }
}
