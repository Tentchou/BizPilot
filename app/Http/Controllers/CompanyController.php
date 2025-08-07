<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use App\Models\Company;
use App\Models\CompanyUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Http\Resources\CompanyResource;
use Illuminate\Support\Facades\Storage;
use App\Jobs\SendCompanyAssignmentEmail;
use App\Http\Requests\StoreCompanyRequest;
use Illuminate\Validation\ValidationException;

class CompanyController extends Controller
{
    public function __construct()
    {
        $this->authorizeResource(Company::class, 'company', ['except' => ['index', 'store', 'assignUser', 'statistics']]);
    }

    public function index(Request $request)
    {
        $user = Auth::user();
        $this->authorize('viewAny', Company::class);

        // Si l'utilisateur a la permission 'view_companies', il peut voir toutes les entreprises
        if ($user->hasPermission('view_companies')) {
            $companies = Company::with('users')->get();
        } else {
            // Sinon, il ne voit que les entreprises auxquelles il est associé
            $companies = $user->companies()->with('users')->get();
        }

        return response()->json([
            'message' => 'Liste des entreprises récupérée avec succès',
            'data' => CompanyResource::collection($companies),
        ]);
    }

    public function store(StoreCompanyRequest $request)
    {
        $this->authorize('create', Company::class);

        $companyData = [
            'name' => $request->name,
            'address' => $request->address,
            'created_by' => Auth::id(),
        ];

        if ($request->hasFile('logo')) {
            $path = $request->file('logo')->store('logos', 'public');
            $companyData['logo'] = $path;
        }

        $company = Company::create($companyData);

        return response()->json([
            'message' => 'Entreprise créée avec succès',
            'data' => new CompanyResource($company->load('users')),
        ], 201);
    }

    public function show(Request $request, Company $company)
    {
        return response()->json([
            'message' => 'Entreprise récupérée avec succès',
            'data' => new CompanyResource($company->load('users')),
        ]);
    }

    public function update(StoreCompanyRequest $request, Company $company)
    {
        $companyData = [
            'name' => $request->name,
            'address' => $request->address,
        ];

        if ($request->hasFile('logo')) {
            if ($company->logo) {
                Storage::disk('public')->delete($company->logo);
            }
            $path = $request->file('logo')->store('logos', 'public');
            $companyData['logo'] = $path;
        }

        $company->update($companyData);

        return response()->json([
            'message' => 'Entreprise mise à jour avec succès',
            'data' => new CompanyResource($company->load('users')),
        ]);
    }

    public function destroy(Request $request, Company $company)
    {
        if ($company->logo) {
            Storage::disk('public')->delete($company->logo);
        }

        $company->delete();

        return response()->json([
            'message' => 'Entreprise supprimée avec succès',
        ], 204);
    }

    public function assignUser(Request $request, Company $company)
    {
        $this->authorize('assignUser', $company);

        $request->validate([
            'user_id' => 'required|exists:users,id',
            'role_id' => 'required|exists:roles,id',
        ]);

        if ($company->users()->where('user_id', $request->user_id)->exists()) {
            throw ValidationException::withMessages([
                'user_id' => ['Cet utilisateur est déjà associé à l\'entreprise.'],
            ]);
        }

        $companyUser = CompanyUser::create([
            'user_id' => $request->user_id,
            'company_id' => $company->id,
            'role_id' => $request->role_id,
        ]);

        $assignedUser = User::find($request->user_id);
        $role = Role::find($request->role_id);
        SendCompanyAssignmentEmail::dispatch($assignedUser, $company, $role->name);

        return response()->json([
            'message' => 'Utilisateur associé à l\'entreprise avec succès',
            'data' => $companyUser,
        ], 201);
    }

    public function statistics(Request $request, Company $company)
    {
        $this->authorize('viewAny', [Company::class, $company]);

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
