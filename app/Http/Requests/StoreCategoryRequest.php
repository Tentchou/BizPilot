<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class StoreCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        $company = $this->route('company');
        return Auth::user()->hasPermission('manage_categories', $company->id);
    }

    public function rules(): array
    {
        $companyId = $this->route('company')->id;
        $categoryId = $this->route('category') ? $this->route('category')->id : null;

        return [
            'name' => 'required|string|max:255|unique:categories,name,' . ($categoryId ?? 'NULL') . ',id,company_id,' . $companyId,
            'description' => 'nullable|string|max:1000',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Le nom de la catégorie est requis.',
            'name.max' => 'Le nom ne doit pas dépasser 255 caractères.',
            'name.unique' => 'Ce nom de catégorie est déjà utilisé pour cette entreprise.',
            'description.max' => 'La description ne doit pas dépasser 1000 caractères.',
        ];
    }
}
