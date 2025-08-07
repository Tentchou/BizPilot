<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            ['name' => 'owner', 'description' => 'Propriétaire de l\'entreprise'],
            ['name' => 'manager', 'description' => 'Gérant de l\'entreprise'],
            ['name' => 'viewer', 'description' => 'Visualiseur de l\'entreprise'],
        ];

        foreach ($roles as $role) {
            Role::firstOrCreate($role);
        }
    }
}
