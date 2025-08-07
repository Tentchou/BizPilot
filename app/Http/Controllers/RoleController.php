<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRoleRequest;
use App\Models\Company;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RoleController extends Controller
{
    public function __construct()
    {
        $this->authorizeResource(Role::class, 'role');
    }

    public function index(Request $request, Company $company)
    {
        $roles = $company->roles()->with('permissions')->get();
        return response()->json([
            'message' => 'Liste des rôles récupérée avec succès',
            'data' => $roles,
        ]);
    }

    public function store(StoreRoleRequest $request, Company $company)
    {
        $role = Role::create([
            'name' => $request->name,
            'description' => $request->description,
        ]);

        $role->permissions()->sync($request->permissions);

        return response()->json([
            'message' => 'Rôle créé avec succès',
            'data' => $role->load('permissions'),
        ], 201);
    }

    public function show(Request $request, Company $company, Role $role)
    {
        return response()->json([
            'message' => 'Rôle récupéré avec succès',
            'data' => $role->load('permissions'),
        ]);
    }

    public function update(StoreRoleRequest $request, Company $company, Role $role)
    {
        $role->update([
            'name' => $request->name,
            'description' => $request->description,
        ]);

        $role->permissions()->sync($request->permissions);

        return response()->json([
            'message' => 'Rôle mis à jour avec succès',
            'data' => $role->load('permissions'),
        ]);
    }

    public function destroy(Request $request, Company $company, Role $role)
    {
        if ($role->users()->wherePivot('company_id', $company->id)->exists()) {
            return response()->json([
                'message' => 'Impossible de supprimer un rôle attribué à des utilisateurs',
            ], 403);
        }

        $role->delete();
        return response()->json([
            'message' => 'Rôle supprimé avec succès',
        ], 204);
    }
}
