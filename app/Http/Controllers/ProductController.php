<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Product;
use Illuminate\Http\Request;
use App\Models\StockMovement;
use App\Exports\ProductsExport;
use App\Imports\ProductsImport;
use Illuminate\Support\Facades\DB;
use App\Jobs\SendLowStockAlertEmail;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ProductController extends Controller
{
    /**
     * Liste des produits avec recherche, filtrage et pagination
     */
    public function index(Request $request, Company $company)
    {
        $user = Auth::user();

        if (!$user->companies()->where('company_id', $company->id)->exists()) {
            return response()->json([
                'message' => 'Vous n\'êtes pas autorisé à voir les produits de cette entreprise',
            ], 403);
        }

        $query = $company->products()->query();

        if ($request->has('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('sku', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($request->has('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->has('category_id')) {
            $query->where('category_id', $request->input('category_id'));
        }

        if ($request->has('low_stock')) {
            $query->whereRaw('quantity_in_stock <= low_stock_threshold');
        }

        $perPage = $request->input('per_page', 10);
        $products = $query->with(['stockMovements', 'category', 'priceHistories'])->paginate($perPage);

        return response()->json([
            'message' => 'Liste des produits récupérée avec succès',
            'data' => $products,
        ]);
    }

    /**
     * Créer un nouveau produit
     */
    public function store(Request $request, Company $company)
    {
        $user = Auth::user();

        if (!$companyUser = $user->companies()->where('company_id', $company->id)->first()) {
            return response()->json([
                'message' => 'Vous n\'êtes pas autorisé à créer un produit pour cette entreprise',
            ], 403);
        }
        if (!in_array($companyUser->pivot->role, ['owner', 'manager'])) {
            return response()->json([
                'message' => 'Vous n\'êtes pas autorisé à créer un produit pour cette entreprise',
            ], 403);
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'sku' => 'required|string|max:100|unique:products,sku,NULL,id,company_id,' . $company->id,
            'category_id' => 'nullable|exists:categories,id,company_id,' . $company->id,
            'description' => 'nullable|string|max:1000',
            'price' => 'required|numeric|min:0',
            'discount_percentage' => 'nullable|numeric|min:0|max:100',
            'quantity_in_stock' => 'required|integer|min:0',
            'low_stock_threshold' => 'required|integer|min:0',
            'status' => 'nullable|in:active,inactive,discontinued',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        $productData = [
            'company_id' => $company->id, // Déduit de la route
            'category_id' => $request->category_id,
            'name' => $request->name,
            'sku' => $request->sku,
            'description' => $request->description,
            'price' => $request->price,
            'discount_percentage' => $request->discount_percentage ?? 0,
            'quantity_in_stock' => $request->quantity_in_stock,
            'low_stock_threshold' => $request->low_stock_threshold,
            'status' => $request->status ?? 'active',
        ];

        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('products', 'public');
            $productData['image'] = $path;
        }

        $product = Product::create($productData);

        // Enregistrer le mouvement de stock initial
        $product->stockMovements()->create([
            'user_id' => $user->id,
            'type' => 'entry',
            'quantity' => $request->quantity_in_stock,
            'reason' => 'Création du produit',
        ]);

        // Enregistrer l'historique des prix
        $product->priceHistories()->create([
            'price' => $request->price,
            'discount_percentage' => $request->discount_percentage ?? 0,
            'user_id' => $user->id,
        ]);

        // Vérifier le seuil de stock
        if ($product->isLowStock()) {
            SendLowStockAlertEmail::dispatch($product, $company);
        }

        return response()->json([
            'message' => 'Produit créé avec succès',
            'data' => $product->load(['stockMovements', 'category', 'priceHistories']),
        ], 201);
    }

    /**
     * Afficher un produit spécifique
     */
    public function show(Request $request, Company $company, Product $product)
    {
        $user = Auth::user();

        if (!$user->companies()->where('company_id', $company->id)->exists() || $product->company_id !== $company->id) {
            return response()->json([
                'message' => 'Vous n\'êtes pas autorisé à voir ce produit',
            ], 403);
        }

        return response()->json([
            'message' => 'Produit récupéré avec succès',
            'data' => $product->load(['stockMovements', 'category', 'priceHistories']),
        ]);
    }

    /**
     * Mettre à jour un produit
     */
    public function update(Request $request, Company $company, Product $product)
    {
        $user = Auth::user();

        if (!$companyUser = $user->companies()->where('company_id', $company->id)->first()) {
            return response()->json([
                'message' => 'Vous n\'êtes pas autorisé à modifier ce produit',
            ], 403);
        }
        if (!in_array($companyUser->pivot->role, ['owner', 'manager'])) {
            return response()->json([
                'message' => 'Vous n\'êtes pas autorisé à modifier ce produit',
            ], 403);
        }
        if ($product->company_id !== $company->id) {
            return response()->json([
                'message' => 'Ce produit n\'appartient pas à cette entreprise',
            ], 403);
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'sku' => 'required|string|max:100|unique:products,sku,' . $product->id . ',id,company_id,' . $company->id,
            'category_id' => 'nullable|exists:categories,id,company_id,' . $company->id,
            'description' => 'nullable|string|max:1000',
            'price' => 'required|numeric|min:0',
            'discount_percentage' => 'nullable|numeric|min:0|max:100',
            'quantity_in_stock' => 'required|integer|min:0',
            'low_stock_threshold' => 'required|integer|min:0',
            'status' => 'nullable|in:active,inactive,discontinued',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        $oldQuantity = $product->quantity_in_stock;
        $oldPrice = $product->price;
        $oldDiscount = $product->discount_percentage;

        $productData = [
            'category_id' => $request->category_id,
            'name' => $request->name,
            'sku' => $request->sku,
            'description' => $request->description,
            'price' => $request->price,
            'discount_percentage' => $request->discount_percentage ?? $product->discount_percentage,
            'quantity_in_stock' => $request->quantity_in_stock,
            'low_stock_threshold' => $request->low_stock_threshold,
            'status' => $request->status ?? $product->status,
        ];

        if ($request->hasFile('image')) {
            if ($product->image) {
                Storage::disk('public')->delete($product->image);
            }
            $path = $request->file('image')->store('products', 'public');
            $productData['image'] = $path;
        }

        $product->update($productData);

        // Enregistrer le mouvement de stock si la quantité change
        if ($oldQuantity !== $request->quantity_in_stock) {
            $quantityChange = $request->quantity_in_stock - $oldQuantity;
            $type = $quantityChange > 0 ? 'entry' : 'adjustment';
            $product->stockMovements()->create([
                'user_id' => $user->id,
                'type' => $type,
                'quantity' => abs($quantityChange),
                'reason' => 'Mise à jour du stock',
            ]);
        }

        // Enregistrer l'historique des prix si le prix ou la remise change
        if ($oldPrice !== $request->price || $oldDiscount !== ($request->discount_percentage ?? $oldDiscount)) {
            $product->priceHistories()->create([
                'price' => $request->price,
                'discount_percentage' => $request->discount_percentage ?? $oldDiscount,
                'user_id' => $user->id,
            ]);
        }

        // Vérifier le seuil de stock
        if ($product->isLowStock()) {
            SendLowStockAlertEmail::dispatch($product, $company);
        }

        return response()->json([
            'message' => 'Produit mis à jour avec succès',
            'data' => $product->load(['stockMovements', 'category', 'priceHistories']),
        ]);
    }

    /**
     * Supprimer un produit
     */
    public function destroy(Request $request, Company $company, Product $product)
    {
        $user = Auth::user();

        if (!$companyUser = $user->companies()->where('company_id', $company->id)->first()) {
            return response()->json([
                'message' => 'Vous n\'êtes pas autorisé à supprimer ce produit',
            ], 403);
        }
        if (!in_array($companyUser->pivot->role, ['owner', 'manager'])) {
            return response()->json([
                'message' => 'Vous n\'êtes pas autorisé à supprimer ce produit',
            ], 403);
        }
        if ($product->company_id !== $company->id) {
            return response()->json([
                'message' => 'Ce produit n\'appartient pas à cette entreprise',
            ], 403);
        }

        if ($product->image) {
            Storage::disk('public')->delete($product->image);
        }

        $product->delete();

        return response()->json([
            'message' => 'Produit supprimé avec succès',
        ], 204);
    }

    /**
     * Ajuster le stock d'un produit
     */
    public function adjustStock(Request $request, Company $company, Product $product)
    {
        $user = Auth::user();

        if (!$companyUser = $user->companies()->where('company_id', $company->id)->first()) {
            return response()->json([
                'message' => 'Vous n\'êtes pas autorisé à ajuster le stock de ce produit',
            ], 403);
        }
        if (!in_array($companyUser->pivot->role, ['owner', 'manager'])) {
            return response()->json([
                'message' => 'Vous n\'êtes pas autorisé à ajuster le stock de ce produit',
            ], 403);
        }
        if ($product->company_id !== $company->id) {
            return response()->json([
                'message' => 'Ce produit n\'appartient pas à cette entreprise',
            ], 403);
        }

        $request->validate([
            'quantity' => 'required|integer|min:1',
            'type' => 'required|in:entry,exit,adjustment',
            'reason' => 'nullable|string|max:1000',
        ]);

        $quantity = $request->quantity;
        if ($request->type === 'exit' && $quantity > $product->quantity_in_stock) {
            throw ValidationException::withMessages([
                'quantity' => 'La quantité à retirer dépasse le stock disponible.',
            ]);
        }

        $newQuantity = $request->type === 'exit'
            ? $product->quantity_in_stock - $quantity
            : $product->quantity_in_stock + $quantity;

        $product->update([
            'quantity_in_stock' => $newQuantity,
        ]);

        $product->stockMovements()->create([
            'user_id' => $user->id,
            'type' => $request->type,
            'quantity' => $quantity,
            'reason' => $request->reason,
        ]);

        if ($product->isLowStock()) {
            SendLowStockAlertEmail::dispatch($product, $company);
        }

        return response()->json([
            'message' => 'Stock ajusté avec succès',
            'data' => $product->load(['stockMovements', 'category', 'priceHistories']),
        ]);
    }

    /**
     * Récupérer les statistiques des produits
     */
    public function statistics(Request $request, Company $company)
    {
        $user = Auth::user();

        if (!$user->companies()->where('company_id', $company->id)->exists()) {
            return response()->json([
                'message' => 'Vous n\'êtes pas autorisé à voir les statistiques de cette entreprise',
            ], 403);
        }

        $stats = [
            'total_products' => $company->products()->count(),
            'active_products' => $company->products()->where('status', 'active')->count(),
            'inactive_products' => $company->products()->where('status', 'inactive')->count(),
            'discontinued_products' => $company->products()->where('status', 'discontinued')->count(),
            'low_stock_products' => $company->products()->whereRaw('quantity_in_stock <= low_stock_threshold')->count(),
            'total_stock_value' => $company->products()->sum(DB::raw('quantity_in_stock * price * (1 - discount_percentage / 100)')),
            'products_with_discount' => $company->products()->where('discount_percentage', '>', 0)->count(),
        ];

        $stockMovementsByMonth = $company->products()
            ->join('stock_movements', 'products.id', '=', 'stock_movements.product_id')
            ->select(
                DB::raw('DATE_FORMAT(stock_movements.created_at, "%Y-%m") as month'),
                DB::raw('COUNT(*) as movements_count'),
                DB::raw('SUM(CASE WHEN stock_movements.type = "entry" THEN stock_movements.quantity ELSE 0 END) as entries'),
                DB::raw('SUM(CASE WHEN stock_movements.type = "exit" THEN stock_movements.quantity ELSE 0 END) as exits')
            )
            ->where('stock_movements.created_at', '>=', now()->subMonths(12))
            ->groupBy('month')
            ->orderBy('month')
            ->get()
            ->map(function ($item) {
                return [
                    'month' => $item->month,
                    'movements_count' => $item->movements_count,
                    'entries' => $item->entries,
                    'exits' => $item->exits,
                ];
            });

        $productsByCategory = $company->categories()
            ->select('categories.id', 'categories.name', DB::raw('COUNT(products.id) as product_count'))
            ->leftJoin('products', 'categories.id', '=', 'products.category_id')
            ->groupBy('categories.id', 'categories.name')
            ->get()
            ->map(function ($item) {
                return [
                    'category_id' => $item->id,
                    'category_name' => $item->name,
                    'product_count' => $item->product_count,
                ];
            });

        return response()->json([
            'message' => 'Statistiques des produits récupérées avec succès',
            'data' => [
                'general' => $stats,
                'stock_movements_by_month' => $stockMovementsByMonth,
                'products_by_category' => $productsByCategory,
            ],
        ]);
    }

    /**
     * Importer des produits depuis un fichier CSV
     */
    public function import(Request $request, Company $company)
    {
        $user = Auth::user();

        if (!$companyUser = $user->companies()->where('company_id', $company->id)->first()) {
            return response()->json([
                'message' => 'Vous n\'êtes pas autorisé à importer des produits pour cette entreprise',
            ], 403);
        }
        if (!in_array($companyUser->pivot->role, ['owner', 'manager'])) {
            return response()->json([
                'message' => 'Vous n\'êtes pas autorisé à importer des produits pour cette entreprise',
            ], 403);
        }

        $request->validate([
            'file' => 'required|file|mimes:csv,txt|max:10240',
        ]);

        try {
            Excel::import(new ProductsImport($company->id, $user->id), $request->file('file'));

            $newProducts = $company->products()->where('created_at', '>=', now()->subSeconds(30))->get();
            foreach ($newProducts as $product) {
                if ($product->isLowStock()) {
                    SendLowStockAlertEmail::dispatch($product, $company);
                }
            }

            return response()->json([
                'message' => 'Produits importés avec succès',
            ], 201);
        } catch (\Maatwebsite\Excel\Validators\ValidationException $e) {
            $failures = $e->failures();
            $errors = [];
            foreach ($failures as $failure) {
                $errors[] = [
                    'row' => $failure->row(),
                    'attribute' => $failure->attribute(),
                    'errors' => $failure->errors(),
                ];
            }
            return response()->json([
                'message' => 'Erreur lors de l\'importation des produits',
                'errors' => $errors,
            ], 422);
        }
    }

    /**
     * Exporter les produits en CSV
     */
    public function export(Request $request, Company $company)
    {
        $user = Auth::user();

        if (!$user->companies()->where('company_id', $company->id)->exists()) {
            return response()->json([
                'message' => 'Vous n\'êtes pas autorisé à exporter les produits de cette entreprise',
            ], 403);
        }

        $filters = $request->only(['status', 'low_stock', 'category_id']);
        $search = $request->input('search');

        return Excel::download(
            new ProductsExport($company->id, $search, $filters),
            'products_company_' . $company->id . '_' . now()->format('Ymd_His') . '.csv'
        );
    }

    /**
     * Récupérer l'historique des prix d'un produit
     */
    public function priceHistory(Request $request, Company $company, Product $product)
    {
        $user = Auth::user();

        if (!$user->companies()->where('company_id', $company->id)->exists() || $product->company_id !== $company->id) {
            return response()->json([
                'message' => 'Vous n\'êtes pas autorisé à voir l\'historique des prix de ce produit',
            ], 403);
        }

        $perPage = $request->input('per_page', 10);
        $priceHistories = $product->priceHistories()->with('user')->paginate($perPage);

        return response()->json([
            'message' => 'Historique des prix récupéré avec succès',
            'data' => $priceHistories,
        ]);
    }
}
