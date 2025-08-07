<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Company;
use App\Models\Product;
use App\Models\StockMovement;
use App\Exports\ProductsExport;
use App\Imports\ProductsImport;
use Illuminate\Http\Request;
use App\Jobs\SendLowStockAlertEmail;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ProductController extends Controller
{
    public function __construct()
    {
        $this->authorizeResource(Product::class, 'product', ['except' => ['index', 'store', 'adjustStock', 'statistics', 'import', 'export', 'priceHistory']]);
    }

    public function index(Request $request, Company $company)
    {
        $this->authorize('viewAny', [Product::class, $company]);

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
            'data' => ProductResource::collection($products),
        ]);
    }

    public function store(StoreProductRequest $request, Company $company)
    {
        $this->authorize('create', [Product::class, $company]);

        $productData = [
            'company_id' => $company->id,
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

        $product->stockMovements()->create([
            'user_id' => Auth::id(),
            'type' => 'entry',
            'quantity' => $request->quantity_in_stock,
            'reason' => 'Création du produit',
        ]);

        $product->priceHistories()->create([
            'price' => $request->price,
            'discount_percentage' => $request->discount_percentage ?? 0,
            'user_id' => Auth::id(),
        ]);

        if ($product->isLowStock()) {
            SendLowStockAlertEmail::dispatch($product, $company);
        }

        return response()->json([
            'message' => 'Produit créé avec succès',
            'data' => new ProductResource($product->load(['stockMovements', 'category', 'priceHistories'])),
        ], 201);
    }

    public function show(Request $request, Company $company, Product $product)
    {
        return response()->json([
            'message' => 'Produit récupéré avec succès',
            'data' => new ProductResource($product->load(['stockMovements', 'category', 'priceHistories'])),
        ]);
    }

    public function update(StoreProductRequest $request, Company $company, Product $product)
    {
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

        if ($oldQuantity !== $request->quantity_in_stock) {
            $quantityChange = $request->quantity_in_stock - $oldQuantity;
            $type = $quantityChange > 0 ? 'entry' : 'adjustment';
            $product->stockMovements()->create([
                'user_id' => Auth::id(),
                'type' => $type,
                'quantity' => abs($quantityChange),
                'reason' => 'Mise à jour du stock',
            ]);
        }

        if ($oldPrice !== $request->price || $oldDiscount !== ($request->discount_percentage ?? $oldDiscount)) {
            $product->priceHistories()->create([
                'price' => $request->price,
                'discount_percentage' => $request->discount_percentage ?? $oldDiscount,
                'user_id' => Auth::id(),
            ]);
        }

        if ($product->isLowStock()) {
            SendLowStockAlertEmail::dispatch($product, $company);
        }

        return response()->json([
            'message' => 'Produit mis à jour avec succès',
            'data' => new ProductResource($product->load(['stockMovements', 'category', 'priceHistories'])),
        ]);
    }

    public function destroy(Request $request, Company $company, Product $product)
    {
        if ($product->image) {
            Storage::disk('public')->delete($product->image);
        }

        $product->delete();

        return response()->json([
            'message' => 'Produit supprimé avec succès',
        ], 204);
    }

    public function adjustStock(Request $request, Company $company, Product $product)
    {
        $this->authorize('adjustStock', [$product, $company]);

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
            'user_id' => Auth::id(),
            'type' => $request->type,
            'quantity' => $quantity,
            'reason' => $request->reason,
        ]);

        if ($product->isLowStock()) {
            SendLowStockAlertEmail::dispatch($product, $company);
        }

        return response()->json([
            'message' => 'Stock ajusté avec succès',
            'data' => new ProductResource($product->load(['stockMovements', 'category', 'priceHistories'])),
        ]);
    }

    public function statistics(Request $request, Company $company)
    {
        $this->authorize('viewAny', [Product::class, $company]);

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

    public function import(Request $request, Company $company)
    {
        $this->authorize('create', [Product::class, $company]);

        $request->validate([
            'file' => 'required|file|mimes:csv,txt|max:10240',
        ]);

        try {
            Excel::import(new ProductsImport($company->id, Auth::id()), $request->file('file'));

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

    public function export(Request $request, Company $company)
    {
        $this->authorize('viewAny', [Product::class, $company]);

        $filters = $request->only(['status', 'low_stock', 'category_id']);
        $search = $request->input('search');

        return Excel::download(
            new ProductsExport($company->id, $search, $filters),
            'products_company_' . $company->id . '_' . now()->format('Ymd_His') . '.csv'
        );
    }

    public function priceHistory(Request $request, Company $company, Product $product)
    {
        $this->authorize('viewPriceHistory', [$product, $company]);

        $perPage = $request->input('per_page', 10);
        $priceHistories = $product->priceHistories()->with('user')->paginate($perPage);

        return response()->json([
            'message' => 'Historique des prix récupéré avec succès',
            'data' => $priceHistories,
        ]);
    }
}
