<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class InviteUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        $company = $this->route('company');
        $user = Auth::user();
        return $user->hasPermission('invite_users', $company->id);
    }

    public function rules(): array
    {
        return [
            'email' => 'required|email|max:255',
            'role_id' => 'required|exists:roles,id',
        ];
    }

    public function messages(): array
    {
        return [
            'email.required' => 'L\'email est requis.',
            'email.email' => 'L\'email doit être valide.',
            'email.max' => 'L\'email ne doit pas dépasser 255 caractères.',
            'role_id.required' => 'Le rôle est requis.',
            'role_id.exists' => 'Le rôle sélectionné n\'existe pas.',
        ];
    }
}
