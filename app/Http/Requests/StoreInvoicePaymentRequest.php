<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class StoreInvoicePaymentRequest extends FormRequest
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
        return [
            'amount' => 'required|numeric|min:0.01',
            'payment_date' => 'required|date',
            'payment_method' => 'required|in:bank_transfer,credit_card,cash,check',
            'notes' => 'nullable|string|max:1000',
        ];
    }

    public function messages(): array
    {
        return [
            'amount.required' => 'Le montant est requis.',
            'amount.min' => 'Le montant doit être supérieur à 0.',
            'payment_date.required' => 'La date de paiement est requise.',
            'payment_method.required' => 'La méthode de paiement est requise.',
            'payment_method.in' => 'La méthode de paiement doit être transfert bancaire, carte de crédit, espèces ou chèque.',
            'notes.max' => 'Les notes ne doivent pas dépasser 1000 caractères.',
        ];
    }
}
