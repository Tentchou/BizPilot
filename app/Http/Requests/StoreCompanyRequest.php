<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class StoreCompanyRequest extends FormRequest
{
    public function authorize(): bool
    {
        $company = $this->route('company');
        if ($company) {
            return Auth::user()->hasPermission('manage_companies') ||
                   Auth::user()->companies()->where('company_id', $company->id)
                       ->whereHas('role', fn ($query) => $query->whereIn('name', ['owner', 'manager']))
                       ->exists();
        }
        return Auth::user()->hasPermission('manage_companies');
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'address' => 'nullable|string|max:500',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Le nom de l\'entreprise est requis.',
            'name.max' => 'Le nom ne doit pas dépasser 255 caractères.',
            'address.max' => 'L\'adresse ne doit pas dépasser 500 caractères.',
            'logo.image' => 'Le fichier doit être une image.',
            'logo.mimes' => 'L\'image doit être au format jpeg, png, jpg ou gif.',
            'logo.max' => 'L\'image ne doit pas dépasser 2 Mo.',
        ];
    }
}
