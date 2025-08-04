<?php

namespace App\Imports;

use App\Models\Product;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;

class ProductsImport implements ToModel, WithHeadingRow, WithValidation
{
    protected $companyId;
    protected $userId;

    public function __construct($companyId, $userId)
    {
        $this->companyId = $companyId;
        $this->userId = $userId;
    }

    public function model(array $row)
    {
        $product = new Product([
            'company_id' => $this->companyId,
            'name' => $row['name'],
            'sku' => $row['sku'],
            'description' => $row['description'] ?? null,
            'price' => $row['price'],
            'quantity_in_stock' => $row['quantity_in_stock'],
            'low_stock_threshold' => $row['low_stock_threshold'] ?? 10,
            'status' => $row['status'] ?? 'active',
        ]);

        $product->save();

        $product->stockMovements()->create([
            'user_id' => $this->userId,
            'type' => 'entry',
            'quantity' => $row['quantity_in_stock'],
            'reason' => 'Importation CSV',
        ]);

        return $product;
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'sku' => [
                'required',
                'string',
                'max:100',
                Rule::unique('products', 'sku')->where('company_id', $this->companyId),
            ],
            'description' => 'nullable|string|max:1000',
            'price' => 'required|numeric|min:0',
            'quantity_in_stock' => 'required|integer|min:0',
            'low_stock_threshold' => 'required|integer|min:0',
            'status' => 'nullable|in:active,inactive,discontinued',
        ];
    }

    public function customValidationMessages()
    {
        return [
            'name.required' => 'Le nom est requis.',
            'name.max' => 'Le nom ne doit pas dépasser 255 caractères.',
            'sku.required' => 'Le SKU est requis.',
            'sku.unique' => 'Ce SKU est déjà utilisé pour cette entreprise.',
            'sku.max' => 'Le SKU ne doit pas dépasser 100 caractères.',
            'description.max' => 'La description ne doit pas dépasser 1000 caractères.',
            'price.required' => 'Le prix est requis.',
            'price.numeric' => 'Le prix doit être un nombre.',
            'price.min' => 'Le prix ne peut pas être négatif.',
            'quantity_in_stock.required' => 'La quantité en stock est requise.',
            'quantity_in_stock.integer' => 'La quantité en stock doit être un entier.',
            'quantity_in_stock.min' => 'La quantité en stock ne peut pas être négative.',
            'low_stock_threshold.required' => 'Le seuil de stock faible est requis.',
            'low_stock_threshold.integer' => 'Le seuil de stock faible doit être un entier.',
            'low_stock_threshold.min' => 'Le seuil de stock faible ne peut pas être négatif.',
            'status.in' => 'Le statut doit être actif, inactif ou discontinué.',
        ];
    }
}
