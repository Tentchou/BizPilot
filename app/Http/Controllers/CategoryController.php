<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use App\Models\Company;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function __construct()
    {
        $this->authorizeResource(Category::class, 'category', ['except' => ['index', 'store']]);
    }

    public function index(Request $request, Company $company)
    {
        $this->authorize('viewAny', [Category::class, $company]);

        $query = $company->categories();

        if ($request->has('search')) {
            $search = $request->input('search');
            $query->where('name', 'like', "%{$search}%");
        }

        $perPage = $request->input('per_page', 10);
        $categories = $query->paginate($perPage);

        return response()->json([
            'message' => 'Liste des catégories récupérée avec succès',
            'data' => CategoryResource::collection($categories),
        ]);
    }

    public function store(StoreCategoryRequest $request, Company $company)
    {
        $this->authorize('create', [Category::class, $company]);

        $category = $company->categories()->create([
            'name' => $request->name,
            'description' => $request->description,
        ]);

        return response()->json([
            'message' => 'Catégorie créée avec succès',
            'data' => new CategoryResource($category),
        ], 201);
    }

    public function show(Request $request, Company $company, Category $category)
    {
        return response()->json([
            'message' => 'Catégorie récupérée avec succès',
            'data' => new CategoryResource($category),
        ]);
    }

    public function update(StoreCategoryRequest $request, Company $company, Category $category)
    {
        $category->update([
            'name' => $request->name,
            'description' => $request->description,
        ]);

        return response()->json([
            'message' => 'Catégorie mise à jour avec succès',
            'data' => new CategoryResource($category),
        ]);
    }

    public function destroy(Request $request, Company $company, Category $category)
    {
        $category->delete();

        return response()->json([
            'message' => 'Catégorie supprimée avec succès',
        ], 204);
    }
}
