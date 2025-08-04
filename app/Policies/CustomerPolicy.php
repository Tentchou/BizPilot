<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Customer;
use Illuminate\Auth\Access\Response;

class CustomerPolicy
{
    public function viewAny(User $user)
    {
        // Un utilisateur peut voir les clients liés à ses companies
        return $user->companies()->exists();
    }

    public function view(User $user, Customer $customer)
    {
        // Voir uniquement si le client appartient à une company de l'utilisateur
        return $user->companies()->where('companies.id', $customer->company_id)->exists();
    }

    public function create(User $user, int $companyId)
    {
        // Créer un client seulement si l'utilisateur appartient à cette company avec rôle manager ou owner
        return $user->companies()
                    ->where('companies.id', $companyId)
                    ->wherePivotIn('role', ['owner', 'manager'])
                    ->exists();
    }

    public function update(User $user, Customer $customer)
    {
        // Modifier si client appartient à une company de l'utilisateur et rôle suffisant
        return $user->companies()
                    ->where('companies.id', $customer->company_id)
                    ->wherePivotIn('role', ['owner', 'manager'])
                    ->exists();
    }

    public function delete(User $user, Customer $customer)
    {
        // Supprimer si client appartient à une company de l'utilisateur et rôle suffisant
        return $user->companies()
                    ->where('companies.id', $customer->company_id)
                    ->wherePivotIn('role', ['owner', 'manager'])
                    ->exists();
    }
}
