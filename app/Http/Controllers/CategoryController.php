<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Company;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CategoryController extends Controller
{
    public function index(Request $request, Company $company)
    {
        $user = Auth::user();

        if (!$user->companies()->where('company_id', $company->id)->exists()) {
            return response()->json([
                'message' => 'Vous n\'êtes pas autorisé à voir les catégories de cette entreprise',
            ], 403);
        }

        $query = $company->categories(); // Use the relationship directly

        if ($request->has('search')) {
            $search = $request->input('search');
            $query->where('name', 'like', "%{$search}%");
        }

        $perPage = $request->input('per_page', 10);
        $categories = $query->paginate($perPage);

        return response()->json([
            'message' => 'Liste des catégories récupérée avec succès',
            'data' => $categories,
        ]);
    }

    public function store(Request $request, Company $company)
    {
        $user = Auth::user();

        if (!$companyUser = $user->companies()->where('company_id', $company->id)->first()) {
            return response()->json([
                'message' => 'Vous n\'êtes pas autorisé à créer une catégorie pour cette entreprise',
            ], 403);
        }
        if (!in_array($companyUser->pivot->role, ['owner', 'manager'])) {
            return response()->json([
                'message' => 'Vous n\'êtes pas autorisé à créer une catégorie pour cette entreprise',
            ], 403);
        }

        $request->validate([
            'name' => 'required|string|max:255|unique:categories,name,NULL,id,company_id,' . $company->id,
            'description' => 'nullable|string|max:1000',
        ]);

        $category = $company->categories()->create([
            'name' => $request->name,
            'description' => $request->description,
        ]);

        return response()->json([
            'message' => 'Catégorie créée avec succès',
            'data' => $category,
        ], 201);
    }

    public function show(Request $request, Company $company, Category $category)
    {
        $user = Auth::user();

        if (!$user->companies()->where('company_id', $company->id)->exists() || $category->company_id !== $company->id) {
            return response()->json([
                'message' => 'Vous n\'êtes pas autorisé à voir cette catégorie',
            ], 403);
        }

        return response()->json([
            'message' => 'Catégorie récupérée avec succès',
            'data' => $category,
        ]);
    }

    public function update(Request $request, Company $company, Category $category)
    {
        $user = Auth::user();

        if (!$companyUser = $user->companies()->where('company_id', $company->id)->first()) {
            return response()->json([
                'message' => 'Vous n\'êtes pas autorisé à modifier cette catégorie',
            ], 403);
        }
        if (!in_array($companyUser->pivot->role, ['owner', 'manager'])) {
            return response()->json([
                'message' => 'Vous n\'êtes pas autorisé à modifier cette catégorie',
            ], 403);
        }
        if ($category->company_id !== $company->id) {
            return response()->json([
                'message' => 'Cette catégorie n\'appartient pas à cette entreprise',
            ], 403);
        }

        $request->validate([
            'name' => 'required|string|max:255|unique:categories,name,' . $category->id . ',id,company_id,' . $company->id,
            'description' => 'nullable|string|max:1000',
        ]);

        $category->update([
            'name' => $request->name,
            'description' => $request->description,
        ]);

        return response()->json([
            'message' => 'Catégorie mise à jour avec succès',
            'data' => $category,
        ]);
    }

    public function destroy(Request $request, Company $company, Category $category)
    {
        $user = Auth::user();

        if (!$companyUser = $user->companies()->where('company_id', $company->id)->first()) {
            return response()->json([
                'message' => 'Vous n\'êtes pas autorisé à supprimer cette catégorie',
            ], 403);
        }
        if (!in_array($companyUser->pivot->role, ['owner', 'manager'])) {
            return response()->json([
                'message' => 'Vous n\'êtes pas autorisé à supprimer cette catégorie',
            ], 403);
        }
        if ($category->company_id !== $company->id) {
            return response()->json([
                'message' => 'Cette catégorie n\'appartient pas à cette entreprise',
            ], 403);
        }

        $category->delete();

        return response()->json([
            'message' => 'Catégorie supprimée avec succès',
        ], 204);
    }
}
