<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Product;
use Illuminate\Auth\Access\Response;

class ProductPolicy
{
    /**
     * Vérifie si l'utilisateur peut gérer (créer, modifier, supprimer) un produit lié à une company.
     */
    public function manage(User $user, $productOrCompanyId = null): bool
    {
        // Si c’est une instance de Product (update/show/destroy)
        if ($productOrCompanyId instanceof \App\Models\Product) {
            $companyId = $productOrCompanyId->company_id;
        }
        // Sinon c’est une création (store/index)
        else {
            $companyId = $productOrCompanyId;
        }

        // Cas admin global
        if ($user->role === 'admin') {
            return true;
        }

        if (!$companyId) {
            return false;
        }

        $relation = $user->companies()->where('companies.id', $companyId)->first();

        if (!$relation) {
            return false;
        }

        return in_array($relation->pivot->role, ['owner', 'manager']);
    }

}
