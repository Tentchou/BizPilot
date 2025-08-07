<?php

namespace App\Policies;

use App\Models\Company;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class CustomerPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user, Company $company): bool
    {
        return $user->hasPermission('view_customers', $company->id);
    }

    public function view(User $user, Customer $customer, Company $company): bool
    {
        return $user->hasPermission('view_customers', $company->id) && $customer->company_id === $company->id;
    }

    public function create(User $user, Company $company): bool
    {
        return $user->hasPermission('manage_customers', $company->id);
    }

    public function update(User $user, Customer $customer, Company $company): bool
    {
        return $user->hasPermission('manage_customers', $company->id) && $customer->company_id === $company->id;
    }

    public function delete(User $user, Customer $customer, Company $company): bool
    {
        return $user->hasPermission('manage_customers', $company->id) && $customer->company_id === $company->id;
    }

    public function manageNotes(User $user, Customer $customer, Company $company): bool
    {
        return $user->hasPermission('manage_customers', $company->id) && $customer->company_id === $company->id;
    }

    public function viewNotes(User $user, Customer $customer, Company $company): bool
    {
        return $user->hasPermission('view_customers', $company->id) && $customer->company_id === $company->id;
    }
}
