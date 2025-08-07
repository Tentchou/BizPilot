<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCustomerRequest;
use App\Http\Resources\CustomerResource;
use App\Models\Company;
use App\Models\Customer;
use Illuminate\Http\Request;
use App\Exports\CustomersExport;
use App\Imports\CustomersImport;
use App\Jobs\SendCustomerAddedEmail;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Validation\ValidationException;

class CustomerController extends Controller
{
    public function __construct()
    {
        $this->authorizeResource(Customer::class, 'customer', ['except' => ['index', 'store', 'statistics', 'import', 'export', 'addNote', 'getNotes']]);
    }

    public function index(Request $request, Company $company)
    {
        $this->authorize('viewAny', [Customer::class, $company]);

        $query = $company->customers()->query();

        if ($request->has('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($request->has('email')) {
            $query->where('email', $request->input('email'));
        }

        if ($request->has('phone')) {
            $query->where('phone', $request->input('phone'));
        }

        if ($request->has('status')) {
            $query->where('status', $request->input('status'));
        }

        $perPage = $request->input('per_page', 10);
        $customers = $query->paginate($perPage);

        return response()->json([
            'message' => 'Liste des clients récupérée avec succès',
            'data' => CustomerResource::collection($customers),
        ]);
    }

    public function store(StoreCustomerRequest $request, Company $company)
    {
        $this->authorize('create', [Customer::class, $company]);

        $customer = $company->customers()->create([
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
            'address' => $request->address,
            'status' => $request->status ?? 'active',
        ]);

        if ($customer->email) {
            SendCustomerAddedEmail::dispatch($customer, $company);
        }

        return response()->json([
            'message' => 'Client créé avec succès',
            'data' => new CustomerResource($customer),
        ], 201);
    }

    public function show(Request $request, Company $company, Customer $customer)
    {
        return response()->json([
            'message' => 'Client récupéré avec succès',
            'data' => new CustomerResource($customer),
        ]);
    }

    public function update(StoreCustomerRequest $request, Company $company, Customer $customer)
    {
        $customer->update([
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
            'address' => $request->address,
            'status' => $request->status ?? $customer->status,
        ]);

        return response()->json([
            'message' => 'Client mis à jour avec succès',
            'data' => new CustomerResource($customer),
        ]);
    }

    public function destroy(Request $request, Company $company, Customer $customer)
    {
        $customer->delete();

        return response()->json([
            'message' => 'Client supprimé avec succès',
        ], 204);
    }

    public function statistics(Request $request, Company $company)
    {
        $this->authorize('viewAny', [Customer::class, $company]);

        $stats = [
            'total_customers' => $company->customers()->count(),
            'active_customers' => $company->customers()->where('status', 'active')->count(),
            'inactive_customers' => $company->customers()->where('status', 'inactive')->count(),
            'pending_customers' => $company->customers()->where('status', 'pending')->count(),
            'customers_with_email' => $company->customers()->whereNotNull('email')->count(),
            'customers_with_phone' => $company->customers()->whereNotNull('phone')->count(),
        ];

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

    public function import(Request $request, Company $company)
    {
        $this->authorize('create', [Customer::class, $company]);

        $request->validate([
            'file' => 'required|file|mimes:csv,txt|max:10240',
        ]);

        try {
            Excel::import(new CustomersImport($company->id), $request->file('file'));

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

    public function export(Request $request, Company $company)
    {
        $this->authorize('viewAny', [Customer::class, $company]);

        $filters = $request->only(['email', 'phone', 'status']);
        $search = $request->input('search');

        return Excel::download(
            new CustomersExport($company->id, $search, $filters),
            'customers_company_' . $company->id . '_' . now()->format('Ymd_His') . '.csv'
        );
    }

    public function addNote(Request $request, Company $company, Customer $customer)
    {
        $this->authorize('manageNotes', [$customer, $company]);

        $request->validate([
            'content' => 'required|string|max:1000',
        ]);

        $note = $customer->notes()->create([
            'user_id' => Auth::id(),
            'content' => $request->content,
        ]);

        return response()->json([
            'message' => 'Note ajoutée avec succès',
            'data' => $note,
        ], 201);
    }

    public function getNotes(Request $request, Company $company, Customer $customer)
    {
        $this->authorize('viewNotes', [$customer, $company]);

        $notes = $customer->notes()->with('user')->paginate(10);

        return response()->json([
            'message' => 'Notes récupérées avec succès',
            'data' => $notes,
        ]);
    }
}
