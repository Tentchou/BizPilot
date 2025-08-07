<?php

namespace App\Models;

use App\Models\Company;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Notifications\Notifiable;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'google_id',
        'role',
        'two_factor_code',
        'two_factor_expires_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_code',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    public function companies(): BelongsToMany
    {
        return $this->belongsToMany(Company::class, 'company_user')->withPivot('role_id');
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'company_user')->withPivot('company_id');
    }

    public function hasPermission(string $permission, ?int $companyId = null): bool
    {
        // Vérification des permissions globales pour Admin et Manager
        if ($companyId === null) {
            if ($this->role === 'admin') {
                return true; // Les admins globaux ont toutes les permissions
            }
            if ($this->role === 'manager' && in_array($permission, [
                'view_companies', 'manage_companies',
                'view_products', 'manage_products',
                'view_customers', 'manage_customers',
                'view_invoices', 'manage_invoices',
                'view_categories', 'manage_categories',
                'view_roles', 'manage_roles',
                'view_invitations', 'manage_invitations',
            ])) {
                return true; // Les managers globaux ont des permissions spécifiques
            }
            return false;
        }

        // Vérification des permissions spécifiques à l'entreprise
        return $this->roles()
            ->wherePivot('company_id', $companyId)
            ->whereHas('permissions', function ($query) use ($permission) {
                $query->where('name', $permission);
            })
            ->exists();
    }

    public function createdCompanies()
    {
        return $this->hasMany(Company::class, 'created_by');
    }

    public function sendPasswordResetNotification($token)
    {
        $this->notify(new ResetPasswordNotification($token));
    }
}
