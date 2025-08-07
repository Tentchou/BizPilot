<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            ['name' => 'view_companies', 'description' => 'Voir les entreprises'],
            ['name' => 'manage_companies', 'description' => 'Gérer les entreprises'],
            ['name' => 'view_products', 'description' => 'Voir les produits'],
            ['name' => 'manage_products', 'description' => 'Gérer les produits'],
            ['name' => 'view_customers', 'description' => 'Voir les clients'],
            ['name' => 'manage_customers', 'description' => 'Gérer les clients'],
            ['name' => 'view_invoices', 'description' => 'Voir les factures'],
            ['name' => 'manage_invoices', 'description' => 'Gérer les factures'],
            ['name' => 'view_roles', 'description' => 'Voir les rôles'],
            ['name' => 'manage_roles', 'description' => 'Gérer les rôles'],
            ['name' => 'view_invitations', 'description' => 'Voir les invitations'],
            ['name' => 'manage_invitations', 'description' => 'Gérer les invitations'],
            ['name' => 'view_categories', 'description' => 'Voir les catégories'],
            ['name' => 'manage_categories', 'description' => 'Gérer les catégories'],
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate($permission);
        }

        $roles = [
            [
                'name' => 'Admin',
                'description' => 'Administrateur global avec tous les droits',
                'permissions' => Permission::all()->pluck('name')->toArray(),
            ],
            [
                'name' => 'Manager',
                'description' => 'Gérant global avec droits limités',
                'permissions' => [
                    'view_companies', 'manage_companies',
                    'view_products', 'manage_products',
                    'view_customers', 'manage_customers',
                    'view_invoices', 'manage_invoices',
                    'view_categories', 'manage_categories',
                ],
            ],
            [
                'name' => 'Employee',
                'description' => 'Employé avec droits de visualisation',
                'permissions' => ['view_products', 'view_customers', 'view_invoices', 'view_categories', 'view_companies'],
            ],
        ];

        foreach ($roles as $roleData) {
            $role = Role::firstOrCreate([
                'name' => $roleData['name'],
                'description' => $roleData['description'],
            ]);

            $permissionIds = Permission::whereIn('name', $roleData['permissions'])->pluck('id')->toArray();
            $role->permissions()->sync($permissionIds);
        }
    }
}
