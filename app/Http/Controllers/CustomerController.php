<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Customer;
use Illuminate\Http\Request;
use App\Exports\CustomersExport;
use App\Imports\CustomersImport;
use Illuminate\Support\Facades\DB;
use App\Jobs\SendCustomerAddedEmail;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Validation\ValidationException;

class CustomerController extends Controller
{
    /**
     * Liste des clients avec recherche, filtrage et pagination
     */
    public function index(Request $request, Company $company)
    {
        $user = Auth::user();

        // Vérifier si l'utilisateur a accès à cette entreprise
        if (!$user->companies()->where('company_id', $company->id)->exists()) {
            return response()->json([
                'message' => 'Vous n\'êtes pas autorisé à voir les clients de cette entreprise',
            ], 403);
        }

        $query = $company->customers()->query();

        // Recherche par nom, email ou téléphone
        if ($request->has('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        // Filtrage par email, téléphone ou statut
        if ($request->has('email')) {
            $query->where('email', $request->input('email'));
        }

        if ($request->has('phone')) {
            $query->where('phone', $request->input('phone'));
        }

        if ($request->has('status')) {
            $query->where('status', $request->input('status'));
        }

        // Pagination (10 clients par page par défaut)
        $perPage = $request->input('per_page', 10);
        $customers = $query->paginate($perPage);

        return response()->json([
            'message' => 'Liste des clients récupérée avec succès',
            'data' => $customers,
        ]);
    }

    /**
     * Créer un nouveau client
     */
    public function store(Request $request, Company $company)
    {
        $user = Auth::user();

        // Vérifier si l'utilisateur est 'owner' ou 'manager'
        $companyUser = $user->companies()->where('company_id', $company->id)->first();
        if (!$companyUser || !in_array($companyUser->pivot->role, ['owner', 'manager'])) {
            return response()->json([
                'message' => 'Vous n\'êtes pas autorisé à créer un client pour cette entreprise',
            ], 403);
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|max:255|unique:customers,email,NULL,id,company_id,' . $company->id,
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:500',
            'status' => 'nullable|in:active,inactive,pending',
        ]);

        $customer = $company->customers()->create([
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
            'address' => $request->address,
            'status' => $request->status ?? 'active',
        ]);

        // Envoyer une notification par email
        if ($customer->email) {
            SendCustomerAddedEmail::dispatch($customer, $company);
        }

        return response()->json([
            'message' => 'Client créé avec succès',
            'data' => $customer,
        ], 201);
    }

    /**
     * Afficher un client spécifique
     */
    public function show(Request $request, Company $company, Customer $customer)
    {
        $user = Auth::user();

        // Vérifier si l'utilisateur a accès à cette entreprise et ce client
        if (!$user->companies()->where('company_id', $company->id)->exists() || $customer->company_id !== $company->id) {
            return response()->json([
                'message' => 'Vous n\'êtes pas autorisé à voir ce client',
            ], 403);
        }

        return response()->json([
            'message' => 'Client récupéré avec succès',
            'data' => $customer,
        ]);
    }

    /**
     * Mettre à jour un client
     */
    public function update(Request $request, Company $company, Customer $customer)
    {
        $user = Auth::user();

        // Vérifier si l'utilisateur est 'owner' ou 'manager'
        $companyUser = $user->companies()->where('company_id', $company->id)->first();
        if (!$companyUser || !in_array($companyUser->pivot->role, ['owner', 'manager'])) {
            return response()->json([
                'message' => 'Vous n\'êtes pas autorisé à modifier ce client',
            ], 403);
        }

        // Vérifier que le client appartient à l'entreprise
        if ($customer->company_id !== $company->id) {
            return response()->json([
                'message' => 'Ce client n\'appartient pas à cette entreprise',
            ], 403);
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|max:255|unique:customers,email,' . $customer->id . ',id,company_id,' . $company->id,
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:500',
            'status' => 'nullable|in:active,inactive,pending',
        ]);

        $customer->update([
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
            'address' => $request->address,
            'status' => $request->status ?? $customer->status,
        ]);

        return response()->json([
            'message' => 'Client mis à jour avec succès',
            'data' => $customer,
        ]);
    }

    /**
     * Supprimer un client
     */
    public function destroy(Request $request, Company $company, Customer $customer)
    {
        $user = Auth::user();

        // Vérifier si l'utilisateur est 'owner' ou 'manager'
        $companyUser = $user->companies()->where('company_id', $company->id)->first();
        if (!$companyUser || !in_array($companyUser->pivot->role, ['owner', 'manager'])) {
            return response()->json([
                'message' => 'Vous n\'êtes pas autorisé à supprimer ce client',
            ], 403);
        }

        // Vérifier que le client appartient à l'entreprise
        if ($customer->company_id !== $company->id) {
            return response()->json([
                'message' => 'Ce client n\'appartient pas à cette entreprise',
            ], 403);
        }

        $customer->delete();

        return response()->json([
            'message' => 'Client supprimé avec succès',
        ], 204);
    }

    /**
     * Récupérer les statistiques des clients
     */
    public function statistics(Request $request, Company $company)
    {
        $user = Auth::user();

        if (!$user->companies()->where('company_id', $company->id)->exists()) {
            return response()->json([
                'message' => 'Vous n\'êtes pas autorisé à voir les statistiques de cette entreprise',
            ], 403);
        }

        // Statistiques générales
        $stats = [
            'total_customers' => $company->customers()->count(),
            'active_customers' => $company->customers()->where('status', 'active')->count(),
            'inactive_customers' => $company->customers()->where('status', 'inactive')->count(),
            'pending_customers' => $company->customers()->where('status', 'pending')->count(),
            'customers_with_email' => $company->customers()->whereNotNull('email')->count(),
            'customers_with_phone' => $company->customers()->whereNotNull('phone')->count(),
        ];

        // Statistiques par période (nouveaux clients par mois, dernier 12 mois)
        $newCustomersByMonth = $company->customers()
            ->select(
                DB::raw('DATE_FORMAT(created_at, "%Y-%m") as month'),
                DB::raw('COUNT(*) as count')
            )
            ->where('created_at', '>=', now()->subMonths(12))
            ->groupBy('month')
            ->orderBy('month')
            ->get()
            ->map(function ($item) {
                return [
                    'month' => $item->month,
                    'count' => $item->count,
                ];
            });

        return response()->json([
            'message' => 'Statistiques des clients récupérées avec succès',
            'data' => [
                'general' => $stats,
                'new_customers_by_month' => $newCustomersByMonth,
            ],
        ]);
    }

    /**
     * Importer des clients depuis un fichier CSV
     */
    public function import(Request $request, Company $company)
    {
        $user = Auth::user();

        if (!$companyUser = $user->companies()->where('company_id', $company->id)->first()) {
            return response()->json([
                'message' => 'Vous n\'êtes pas autorisé à importer des clients pour cette entreprise',
            ], 403);
        }
        if (!in_array($companyUser->pivot->role, ['owner', 'manager'])) {
            return response()->json([
                'message' => 'Vous n\'êtes pas autorisé à importer des clients pour cette entreprise',
            ], 403);
        }

        $request->validate([
            'file' => 'required|file|mimes:csv,txt|max:10240', // Max 10MB
        ]);

        try {
            Excel::import(new CustomersImport($company->id), $request->file('file'));

            // Envoyer une notification pour chaque client importé avec un email
            $newCustomers = $company->customers()->where('created_at', '>=', now()->subSeconds(30))->get();
            foreach ($newCustomers as $customer) {
                if ($customer->email) {
                    SendCustomerAddedEmail::dispatch($customer, $company);
                }
            }

            return response()->json([
                'message' => 'Clients importés avec succès',
            ], 201);
        } catch (\Maatwebsite\Excel\Validators\ValidationException $e) {
            $failures = $e->failures();
            $errors = [];
            foreach ($failures as $failure) {
                $errors[] = [
                    'row' => $failure->row(),
                    'attribute' => $failure->attribute(),
                    'errors' => $failure->errors(),
                ];
            }
            return response()->json([
                'message' => 'Erreur lors de l\'importation des clients',
                'errors' => $errors,
            ], 422);
        }
    }

    /**
     * Exporter les clients en CSV
     */
    public function export(Request $request, Company $company)
    {
        $user = Auth::user();

        if (!$user->companies()->where('company_id', $company->id)->exists()) {
            return response()->json([
                'message' => 'Vous n\'êtes pas autorisé à exporter les clients de cette entreprise',
            ], 403);
        }

        $filters = $request->only(['email', 'phone', 'status']);
        $search = $request->input('search');

        return Excel::download(
            new CustomersExport($company->id, $search, $filters),
            'customers_company_' . $company->id . '_' . now()->format('Ymd_His') . '.csv'
        );
    }

    /**
     * Ajouter une note à un client
     */
    public function addNote(Request $request, Company $company, Customer $customer)
    {
        $user = Auth::user();

        if (!$companyUser = $user->companies()->where('company_id', $company->id)->first()) {
            return response()->json([
                'message' => 'Vous n\'êtes pas autorisé à ajouter une note à ce client',
            ], 403);
        }
        if (!in_array($companyUser->pivot->role, ['owner', 'manager'])) {
            return response()->json([
                'message' => 'Vous n\'êtes pas autorisé à ajouter une note à ce client',
            ], 403);
        }
        if ($customer->company_id !== $company->id) {
            return response()->json([
                'message' => 'Ce client n\'appartient pas à cette entreprise',
            ], 403);
        }

        $request->validate([
            'content' => 'required|string|max:1000',
        ]);

        $note = $customer->notes()->create([
            'user_id' => $user->id,
            'content' => $request->content,
        ]);

        return response()->json([
            'message' => 'Note ajoutée avec succès',
            'data' => $note,
        ], 201);
    }

    /**
     * Récupérer les notes d'un client
     */
    public function getNotes(Request $request, Company $company, Customer $customer)
    {
        $user = Auth::user();

        if (!$user->companies()->where('company_id', $company->id)->exists() || $customer->company_id !== $company->id) {
            return response()->json([
                'message' => 'Vous n\'êtes pas autorisé à voir les notes de ce client',
            ], 403);
        }

        $notes = $customer->notes()->with('user')->paginate(10);

        return response()->json([
            'message' => 'Notes récupérées avec succès',
            'data' => $notes,
        ]);
    }
}
