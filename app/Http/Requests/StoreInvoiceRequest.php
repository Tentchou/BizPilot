<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class StoreInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        $company = $this->route('company');
        $user = Auth::user();
        $companyUser = $user->companies()->where('company_id', $company->id)->first();
        return $companyUser && in_array($companyUser->pivot->role, ['owner', 'manager']);
    }

    public function rules(): array
    {
        $companyId = $this->route('company')->id;
        return [
            'customer_id' => 'required|exists:customers,id,company_id,' . $companyId,
            'reference' => 'required|string|max:100|unique:invoices,reference,' . ($this->invoice ? $this->invoice->id : 'NULL') . ',id,company_id,' . $companyId,
            'issue_date' => 'required|date',
            'due_date' => 'nullable|date|after_or_equal:issue_date',
            'tax_rate' => 'required|numeric|min:0|max:100',
            'notes' => 'nullable|string|max:2000',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id,company_id,' . $companyId,
            'items.*.description' => 'nullable|string|max:1000',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.discount_percentage' => 'nullable|numeric|min:0|max:100',
        ];
    }

    public function messages(): array
    {
        return [
            'customer_id.required' => 'Le client est requis.',
            'customer_id.exists' => 'Le client sélectionné n\'existe pas pour cette entreprise.',
            'reference.required' => 'La référence est requise.',
            'reference.unique' => 'Cette référence est déjà utilisée.',
            'issue_date.required' => 'La date d\'émission est requise.',
            'due_date.after_or_equal' => 'La date d\'échéance doit être postérieure ou égale à la date d\'émission.',
            'tax_rate.required' => 'Le taux de taxe est requis.',
            'tax_rate.min' => 'Le taux de taxe ne peut pas être négatif.',
            'tax_rate.max' => 'Le taux de taxe ne peut pas dépasser 100%.',
            'notes.max' => 'Les notes ne doivent pas dépasser 2000 caractères.',
            'items.required' => 'Au moins un article est requis.',
            'items.*.product_id.required' => 'Le produit est requis pour chaque article.',
            'items.*.product_id.exists' => 'Le produit sélectionné n\'existe pas pour cette entreprise.',
            'items.*.description.max' => 'La description de l\'article ne doit pas dépasser 1000 caractères.',
            'items.*.quantity.required' => 'La quantité est requise pour chaque article.',
            'items.*.quantity.min' => 'La quantité doit être d\'au moins 1.',
            'items.*.unit_price.required' => 'Le prix unitaire est requis pour chaque article.',
            'items.*.unit_price.min' => 'Le prix unitaire ne peut pas être négatif.',
            'items.*.discount_percentage.min' => 'La remise ne peut pas être négative.',
            'items.*.discount_percentage.max' => 'La remise ne peut pas dépasser 100%.',
        ];
    }
}
