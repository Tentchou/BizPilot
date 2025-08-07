<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class StoreCustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        $company = $this->route('company');
        return Auth::user()->hasPermission('manage_customers', $company->id);
    }

    public function rules(): array
    {
        $companyId = $this->route('company')->id;
        $customerId = $this->route('customer') ? $this->route('customer')->id : null;

        return [
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|max:255|unique:customers,email,' . ($customerId ?? 'NULL') . ',id,company_id,' . $companyId,
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:500',
            'status' => 'nullable|in:active,inactive,pending',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Le nom est requis.',
            'name.max' => 'Le nom ne doit pas dépasser 255 caractères.',
            'email.email' => 'L\'email doit être valide.',
            'email.max' => 'L\'email ne doit pas dépasser 255 caractères.',
            'email.unique' => 'Cet email est déjà utilisé pour cette entreprise.',
            'phone.max' => 'Le téléphone ne doit pas dépasser 20 caractères.',
            'address.max' => 'L\'adresse ne doit pas dépasser 500 caractères.',
            'status.in' => 'Le statut doit être active, inactive ou pending.',
        ];
    }
}
