<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class StoreProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        $company = $this->route('company');
        return Auth::user()->hasPermission('manage_products', $company->id);
    }

    public function rules(): array
    {
        $companyId = $this->route('company')->id;
        $productId = $this->route('product') ? $this->route('product')->id : null;

        return [
            'name' => 'required|string|max:255',
            'sku' => 'required|string|max:100|unique:products,sku,' . ($productId ?? 'NULL') . ',id,company_id,' . $companyId,
            'category_id' => 'nullable|exists:categories,id,company_id,' . $companyId,
            'description' => 'nullable|string|max:1000',
            'price' => 'required|numeric|min:0',
            'discount_percentage' => 'nullable|numeric|min:0|max:100',
            'quantity_in_stock' => 'required|integer|min:0',
            'low_stock_threshold' => 'required|integer|min:0',
            'status' => 'nullable|in:active,inactive,discontinued',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Le nom du produit est requis.',
            'name.max' => 'Le nom ne doit pas dépasser 255 caractères.',
            'sku.required' => 'Le SKU est requis.',
            'sku.max' => 'Le SKU ne doit pas dépasser 100 caractères.',
            'sku.unique' => 'Ce SKU est déjà utilisé pour cette entreprise.',
            'category_id.exists' => 'La catégorie sélectionnée n\'existe pas ou n\'appartient pas à cette entreprise.',
            'description.max' => 'La description ne doit pas dépasser 1000 caractères.',
            'price.required' => 'Le prix est requis.',
            'price.numeric' => 'Le prix doit être un nombre.',
            'price.min' => 'Le prix ne peut pas être négatif.',
            'discount_percentage.numeric' => 'La remise doit être un nombre.',
            'discount_percentage.min' => 'La remise ne peut pas être négative.',
            'discount_percentage.max' => 'La remise ne peut pas dépasser 100%.',
            'quantity_in_stock.required' => 'La quantité en stock est requise.',
            'quantity_in_stock.integer' => 'La quantité en stock doit être un entier.',
            'quantity_in_stock.min' => 'La quantité en stock ne peut pas être négative.',
            'low_stock_threshold.required' => 'Le seuil de stock bas est requis.',
            'low_stock_threshold.integer' => 'Le seuil de stock bas doit être un entier.',
            'low_stock_threshold.min' => 'Le seuil de stock bas ne peut pas être négatif.',
            'status.in' => 'Le statut doit être active, inactive ou discontinued.',
            'image.image' => 'Le fichier doit être une image.',
            'image.mimes' => 'L\'image doit être au format jpeg, png, jpg ou gif.',
            'image.max' => 'L\'image ne doit pas dépasser 2 Mo.',
        ];
    }
}
