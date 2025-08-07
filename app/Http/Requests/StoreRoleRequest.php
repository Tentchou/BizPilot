<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class StoreRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        $company = $this->route('company');
        $user = Auth::user();
        return $user->hasPermission('manage_roles', $company->id);
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:100|unique:roles,name,' . ($this->role ? $this->role->id : 'NULL'),
            'description' => 'nullable|string|max:1000',
            'permissions' => 'required|array|min:1',
            'permissions.*' => 'exists:permissions,id',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Le nom du rôle est requis.',
            'name.unique' => 'Ce nom de rôle existe déjà.',
            'name.max' => 'Le nom ne doit pas dépasser 100 caractères.',
            'description.max' => 'La description ne doit pas dépasser 1000 caractères.',
            'permissions.required' => 'Au moins une permission est requise.',
            'permissions.*.exists' => 'Une ou plusieurs permissions sélectionnées sont invalides.',
        ];
    }
}
