<?php

namespace App\Policies;

use App\Models\Company;
use App\Models\Product;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class ProductPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user, Company $company): bool
    {
        return $user->hasPermission('view_products', $company->id);
    }

    public function view(User $user, Product $product, Company $company): bool
    {
        return $user->hasPermission('view_products', $company->id) && $product->company_id === $company->id;
    }

    public function create(User $user, Company $company): bool
    {
        return $user->hasPermission('manage_products', $company->id) ||
               $user->companies()->where('company_id', $company->id)
                   ->whereHas('role', fn ($query) => $query->whereIn('name', ['owner', 'manager']))
                   ->exists();
    }

    public function update(User $user, Product $product, Company $company): bool
    {
        return $user->hasPermission('manage_products', $company->id) ||
               $user->companies()->where('company_id', $company->id)
                   ->whereHas('role', fn ($query) => $query->whereIn('name', ['owner', 'manager']))
                   ->exists();
    }

    public function delete(User $user, Product $product, Company $company): bool
    {
        return $user->hasPermission('manage_products', $company->id) ||
               $user->companies()->where('company_id', $company->id)
                   ->whereHas('role', fn ($query) => $query->whereIn('name', ['owner', 'manager']))
                   ->exists();
    }

    public function adjustStock(User $user, Product $product, Company $company): bool
    {
        return $user->hasPermission('manage_products', $company->id) ||
               $user->companies()->where('company_id', $company->id)
                   ->whereHas('role', fn ($query) => $query->whereIn('name', ['owner', 'manager']))
                   ->exists();
    }

    public function viewPriceHistory(User $user, Product $product, Company $company): bool
    {
        return $user->hasPermission('view_products', $company->id) && $product->company_id === $company->id;
    }
}
