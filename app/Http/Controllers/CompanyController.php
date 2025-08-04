<?php

namespace App\Http\Controllers;

use App\Jobs\SendCompanyAssignmentEmail;
use App\Models\Company;
use App\Models\CompanyUser;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class CompanyController extends Controller
{
    /**
     * Liste toutes les entreprises de l'utilisateur connecté
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $companies = $user->companies()->with('users')->get();

        return response()->json([
            'message' => 'Liste des entreprises récupérée avec succès',
            'data' => $companies,
        ]);
    }

    /**
     * Créer une nouvelle entreprise
     */
    public function store(Request $request)
    {
        $user = Auth::user();

        // Seuls les utilisateurs avec le rôle 'admin' ou 'manager' peuvent créer une entreprise
        if (!in_array($user->role, ['admin', 'manager'])) {
            return response()->json([
                'message' => 'Vous n\'êtes pas autorisé à créer une entreprise',
            ], 403);
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'address' => 'nullable|string|max:500',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048', // Max 2MB
        ]);

        $companyData = [
            'name' => $request->name,
            'address' => $request->address,
            'created_by' => $user->id,
        ];

        // Gérer l'upload du logo
        if ($request->hasFile('logo')) {
            $path = $request->file('logo')->store('logos', 'public');
            $companyData['logo'] = $path;
        }

        $company = Company::create($companyData);

        // Associer l'utilisateur comme 'owner' de l'entreprise
        CompanyUser::create([
            'user_id' => $user->id,
            'company_id' => $company->id,
            'role' => 'owner',
        ]);

        // Envoyer une notification à l'utilisateur
        SendCompanyAssignmentEmail::dispatch($user, $company, 'owner');

        return response()->json([
            'message' => 'Entreprise créée avec succès',
            'data' => $company->load('users'),
        ], 201);
    }

    /**
     * Afficher une entreprise spécifique
     */
    public function show(Request $request, Company $company)
    {
        $user = Auth::user();

        // Vérifier si l'utilisateur a accès à cette entreprise
        if (!$user->companies()->where('company_id', $company->id)->exists()) {
            return response()->json([
                'message' => 'Vous n\'êtes pas autorisé à voir cette entreprise',
            ], 403);
        }

        return response()->json([
            'message' => 'Entreprise récupérée avec succès',
            'data' => $company->load('users'),
        ]);
    }

    /**
     * Mettre à jour une entreprise
     */
    public function update(Request $request, Company $company)
    {
        $user = Auth::user();

        // Vérifier si l'utilisateur est 'owner' ou 'manager' de l'entreprise
        $companyUser = $user->companies()->where('company_id', $company->id)->first();
        if (!$companyUser || !in_array($companyUser->pivot->role, ['owner', 'manager'])) {
            return response()->json([
                'message' => 'Vous n\'êtes pas autorisé à modifier cette entreprise',
            ], 403);
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'address' => 'nullable|string|max:500',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        $companyData = [
            'name' => $request->name,
            'address' => $request->address,
        ];

        // Gérer l'upload du nouveau logo
        if ($request->hasFile('logo')) {
            // Supprimer l'ancien logo s'il existe
            if ($company->logo) {
                Storage::disk('public')->delete($company->logo);
            }
            $path = $request->file('logo')->store('logos', 'public');
            $companyData['logo'] = $path;
        }

        $company->update($companyData);

        return response()->json([
            'message' => 'Entreprise mise à jour avec succès',
            'data' => $company->load('users'),
        ]);
    }

    /**
     * Supprimer une entreprise
     */
    public function destroy(Request $request, Company $company)
    {
        $user = Auth::user();

        // Vérifier si l'utilisateur est 'owner'
        $companyUser = $user->companies()->where('company_id', $company->id)->first();
        if (!$companyUser || $companyUser->pivot->role !== 'owner') {
            return response()->json([
                'message' => 'Vous n\'êtes pas autorisé à supprimer cette entreprise',
            ], 403);
        }

        // Supprimer le logo s'il existe
        if ($company->logo) {
            Storage::disk('public')->delete($company->logo);
        }

        $company->delete();

        return response()->json([
            'message' => 'Entreprise supprimée avec succès',
        ], 204);
    }

    /**
     * Associer un utilisateur à une entreprise
     */
    public function assignUser(Request $request, Company $company)
    {
        $user = Auth::user();

        // Vérifier si l'utilisateur est 'owner' ou 'manager'
        $companyUser = $user->companies()->where('company_id', $company->id)->first();
        if (!$companyUser || !in_array($companyUser->pivot->role, ['owner', 'manager'])) {
            return response()->json([
                'message' => 'Vous n\'êtes pas autorisé à ajouter des utilisateurs à cette entreprise',
            ], 403);
        }

        $request->validate([
            'user_id' => 'required|exists:users,id',
            'role' => 'required|in:owner,manager,viewer',
        ]);

        // Vérifier si l'association existe déjà
        if ($company->users()->where('user_id', $request->user_id)->exists()) {
            throw ValidationException::withMessages([
                'user_id' => ['Cet utilisateur est déjà associé à l\'entreprise.'],
            ]);
        }

        $companyUser = CompanyUser::create([
            'user_id' => $request->user_id,
            'company_id' => $company->id,
            'role' => $request->role,
        ]);

        // Envoyer une notification à l'utilisateur assigné
        $assignedUser = User::find($request->user_id);
        SendCompanyAssignmentEmail::dispatch($assignedUser, $company, $request->role);

        return response()->json([
            'message' => 'Utilisateur associé à l\'entreprise avec succès',
            'data' => $companyUser,
        ], 201);
    }

    /**
     * Récupérer les statistiques d'une entreprise
     */
    public function statistics(Request $request, Company $company)
    {
        $user = Auth::user();

        // Vérifier si l'utilisateur a accès à cette entreprise
        if (!$user->companies()->where('company_id', $company->id)->exists()) {
            return response()->json([
                'message' => 'Vous n\'êtes pas autorisé à voir les statistiques de cette entreprise',
            ], 403);
        }

        $stats = [
            'total_customers' => $company->customers()->count(),
            'total_products' => $company->products()->count(),
            'total_invoices' => $company->invoices()->count(),
            'total_revenue' => $company->transactions()->where('type', 'income')->sum('amount'),
            'total_expenses' => $company->transactions()->where('type', 'expense')->sum('amount'),
        ];

        return response()->json([
            'message' => 'Statistiques de l\'entreprise récupérées avec succès',
            'data' => $stats,
        ]);
    }
}
