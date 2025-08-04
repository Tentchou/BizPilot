<?php

namespace App\Exports;

use App\Models\Product;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class ProductsExport implements FromQuery, WithHeadings, WithMapping
{
    protected $companyId;
    protected $search;
    protected $filters;

    public function __construct($companyId, $search = null, $filters = [])
    {
        $this->companyId = $companyId;
        $this->search = $search;
        $this->filters = $filters;
    }

    public function query()
    {
        $query = Product::query()->where('company_id', $this->companyId)->with('category');

        if ($this->search) {
            $query->where(function ($q) {
                $q->where('name', 'like', "%{$this->search}%")
                  ->orWhere('sku', 'like', "%{$this->search}%")
                  ->orWhere('description', 'like', "%{$this->search}%");
            });
        }

        if (isset($this->filters['status'])) {
            $query->where('status', $this->filters['status']);
        }

        if (isset($this->filters['category_id'])) {
            $query->where('category_id', $this->filters['category_id']);
        }

        if (isset($this->filters['low_stock'])) {
            $query->whereRaw('quantity_in_stock <= low_stock_threshold');
        }

        return $query;
    }

    public function headings(): array
    {
        return [
            'ID',
            'Nom',
            'SKU',
            'Catégorie',
            'Description',
            'Prix',
            'Pourcentage de remise',
            'Prix après remise',
            'Quantité en stock',
            'Seuil de stock faible',
            'Statut',
            'Créé le',
        ];
    }

    public function map($product): array
    {
        return [
            $product->id,
            $product->name,
            $product->sku,
            $product->category ? $product->category->name : null,
            $product->description,
            $product->price,
            $product->discount_percentage,
            $product->discounted_price,
            $product->quantity_in_stock,
            $product->low_stock_threshold,
            $product->status,
            $product->created_at->toDateTimeString(),
        ];
    }
}
