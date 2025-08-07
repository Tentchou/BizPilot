<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreInvoicePaymentRequest;
use App\Http\Requests\StoreInvoiceRequest;
use App\Jobs\SendInvoiceNotification;
use App\Models\Company;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\InvoicePayment;
use App\Models\InvoiceStatusHistory;
use App\Models\Product;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;
use App\Imports\InvoicesImport;
use App\Exports\InvoicesExport;

class InvoiceController extends Controller
{
    public function __construct()
    {
        $this->authorizeResource(Invoice::class, 'invoice', ['except' => ['index', 'store', 'statistics', 'import', 'export', 'generatePdf', 'addPayment']]);
    }

    public function index(Request $request, Company $company)
    {
        $this->authorize('viewAny', [Invoice::class, $company]);

        $query = $company->invoices()->query();

        if ($request->has('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('reference', 'like', "%{$search}%")
                  ->orWhereHas('customer', function ($q) use ($search) {
                      $q->where('name', 'like', "%{$search}%");
                  });
            });
        }

        if ($request->has('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->has('customer_id')) {
            $query->where('customer_id', $request->input('customer_id'));
        }

        if ($request->has('date_from')) {
            $query->where('issue_date', '>=', $request->input('date_from'));
        }

        if ($request->has('date_to')) {
            $query->where('issue_date', '<=', $request->input('date_to'));
        }

        $perPage = $request->input('per_page', 10);
        $invoices = $query->with(['customer', 'items.product', 'payments', 'statusHistories'])->paginate($perPage);

        return response()->json([
            'message' => 'Liste des factures récupérée avec succès',
            'data' => $invoices,
        ]);
    }

    public function store(StoreInvoiceRequest $request, Company $company)
    {
        $this->authorize('create', [Invoice::class, $company]);

        $user = Auth::user();

        return DB::transaction(function () use ($request, $company, $user) {
            $subtotal = 0;
            foreach ($request->items as $item) {
                $subtotal += $item['quantity'] * $item['unit_price'] * (1 - ($item['discount_percentage'] ?? 0) / 100);
            }
            $total = $subtotal * (1 + $request->tax_rate / 100);

            $invoice = $company->invoices()->create([
                'customer_id' => $request->customer_id,
                'reference' => $request->reference,
                'issue_date' => $request->issue_date,
                'due_date' => $request->due_date,
                'status' => 'draft',
                'subtotal' => $subtotal,
                'tax_rate' => $request->tax_rate,
                'total' => $total,
                'notes' => $request->notes,
            ]);

            foreach ($request->items as $item) {
                $product = Product::find($item['product_id']);
                if ($item['quantity'] > $product->quantity_in_stock) {
                    throw ValidationException::withMessages([
                        'items' => "Stock insuffisant pour le produit {$product->name} (quantité demandée : {$item['quantity']}, stock disponible : {$product->quantity_in_stock}).",
                    ]);
                }

                $invoice->items()->create([
                    'product_id' => $item['product_id'],
                    'description' => $item['description'] ?? $product->description,
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'discount_percentage' => $item['discount_percentage'] ?? 0,
                    'total_price' => $item['quantity'] * $item['unit_price'] * (1 - ($item['discount_percentage'] ?? 0) / 100),
                ]);

                $product->update([
                    'quantity_in_stock' => $product->quantity_in_stock - $item['quantity'],
                ]);

                $product->stockMovements()->create([
                    'user_id' => $user->id,
                    'type' => 'exit',
                    'quantity' => $item['quantity'],
                    'reason' => "Vente via facture {$invoice->reference}",
                ]);

                if ($product->isLowStock()) {
                    SendLowStockAlertEmail::dispatch($product, $company);
                }
            }

            $invoice->statusHistories()->create([
                'user_id' => $user->id,
                'status' => 'draft',
                'notes' => 'Facture créée',
            ]);

            return response()->json([
                'message' => 'Facture créée avec succès',
                'data' => $invoice->load(['customer', 'items.product', 'payments', 'statusHistories']),
            ], 201);
        });
    }

    public function show(Request $request, Company $company, Invoice $invoice)
    {
        return response()->json([
            'message' => 'Facture récupérée avec succès',
            'data' => $invoice->load(['customer', 'items.product', 'payments', 'statusHistories']),
        ]);
    }

    public function update(StoreInvoiceRequest $request, Company $company, Invoice $invoice)
    {
        if ($invoice->status === 'paid') {
            return response()->json([
                'message' => 'Impossible de modifier une facture payée',
            ], 403);
        }

        return DB::transaction(function () use ($request, $company, $invoice) {
            $user = Auth::user();

            // Restaurer le stock des anciens articles
            foreach ($invoice->items as $item) {
                $product = $item->product;
                $product->update([
                    'quantity_in_stock' => $product->quantity_in_stock + $item->quantity,
                ]);
                $product->stockMovements()->create([
                    'user_id' => $user->id,
                    'type' => 'entry',
                    'quantity' => $item->quantity,
                    'reason' => "Annulation des articles de la facture {$invoice->reference}",
                ]);
            }

            $invoice->items()->delete();

            $subtotal = 0;
            foreach ($request->items as $item) {
                $subtotal += $item['quantity'] * $item['unit_price'] * (1 - ($item['discount_percentage'] ?? 0) / 100);
            }
            $total = $subtotal * (1 + $request->tax_rate / 100);

            $invoice->update([
                'customer_id' => $request->customer_id,
                'reference' => $request->reference,
                'issue_date' => $request->issue_date,
                'due_date' => $request->due_date,
                'status' => $invoice->status,
                'subtotal' => $subtotal,
                'tax_rate' => $request->tax_rate,
                'total' => $total,
                'notes' => $request->notes,
            ]);

            foreach ($request->items as $item) {
                $product = Product::find($item['product_id']);
                if ($item['quantity'] > $product->quantity_in_stock) {
                    throw ValidationException::withMessages([
                        'items' => "Stock insuffisant pour le produit {$product->name} (quantité demandée : {$item['quantity']}, stock disponible : {$product->quantity_in_stock}).",
                    ]);
                }

                $invoice->items()->create([
                    'product_id' => $item['product_id'],
                    'description' => $item['description'] ?? $product->description,
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'discount_percentage' => $item['discount_percentage'] ?? 0,
                    'total_price' => $item['quantity'] * $item['unit_price'] * (1 - ($item['discount_percentage'] ?? 0) / 100),
                ]);

                $product->update([
                    'quantity_in_stock' => $product->quantity_in_stock - $item['quantity'],
                ]);

                $product->stockMovements()->create([
                    'user_id' => $user->id,
                    'type' => 'exit',
                    'quantity' => $item['quantity'],
                    'reason' => "Mise à jour de la facture {$invoice->reference}",
                ]);

                if ($product->isLowStock()) {
                    SendLowStockAlertEmail::dispatch($product, $company);
                }
            }

            return response()->json([
                'message' => 'Facture mise à jour avec succès',
                'data' => $invoice->load(['customer', 'items.product', 'payments', 'statusHistories']),
            ]);
        });
    }

    public function destroy(Request $request, Company $company, Invoice $invoice)
    {
        if ($invoice->status === 'paid') {
            return response()->json([
                'message' => 'Impossible de supprimer une facture payée',
            ], 403);
        }

        return DB::transaction(function () use ($invoice, $company) {
            $user = Auth::user();

            foreach ($invoice->items as $item) {
                $product = $item->product;
                $product->update([
                    'quantity_in_stock' => $product->quantity_in_stock + $item->quantity,
                ]);
                $product->stockMovements()->create([
                    'user_id' => $user->id,
                    'type' => 'entry',
                    'quantity' => $item->quantity,
                    'reason' => "Suppression de la facture {$invoice->reference}",
                ]);
            }

            $invoice->delete();

            return response()->json([
                'message' => 'Facture supprimée avec succès',
            ], 204);
        });
    }

    public function updateStatus(Request $request, Company $company, Invoice $invoice)
    {
        $this->authorize('update', [$invoice, $company]);

        $request->validate([
            'status' => 'required|in:draft,sent,paid,overdue',
            'notes' => 'nullable|string|max:1000',
        ]);

        if ($invoice->status === 'paid' && $request->status !== 'paid') {
            return response()->json([
                'message' => 'Impossible de changer le statut d\'une facture payée',
            ], 403);
        }

        $oldStatus = $invoice->status;
        $invoice->update(['status' => $request->status]);

        $invoice->statusHistories()->create([
            'user_id' => Auth::id(),
            'status' => $request->status,
            'notes' => $request->notes,
        ]);

        if ($request->status === 'sent' && $invoice->customer->email) {
            SendInvoiceNotification::dispatch($invoice, $company, 'sent');
        } elseif ($request->status === 'paid' && $invoice->customer->email) {
            SendInvoiceNotification::dispatch($invoice, $company, 'paid');
        } elseif ($request->status === 'overdue' && $invoice->customer->email) {
            SendInvoiceNotification::dispatch($invoice, $company, 'overdue');
        }

        return response()->json([
            'message' => 'Statut de la facture mis à jour avec succès',
            'data' => $invoice->load(['customer', 'items.product', 'payments', 'statusHistories']),
        ]);
    }

    public function addPayment(StoreInvoicePaymentRequest $request, Company $company, Invoice $invoice)
    {
        $this->authorize('managePayments', [$invoice, $company]);

        return DB::transaction(function () use ($request, $invoice, $company) {
            $user = Auth::user();

            $totalPaid = $invoice->payments()->sum('amount') + $request->amount;
            if ($totalPaid > $invoice->total) {
                throw ValidationException::withMessages([
                    'amount' => 'Le montant total des paiements dépasse le montant de la facture.',
                ]);
            }

            $payment = $invoice->payments()->create([
                'user_id' => $user->id,
                'amount' => $request->amount,
                'payment_date' => $request->payment_date,
                'payment_method' => $request->payment_method,
                'notes' => $request->notes,
            ]);

            if ($totalPaid >= $invoice->total && $invoice->status !== 'paid') {
                $invoice->update(['status' => 'paid']);
                $invoice->statusHistories()->create([
                    'user_id' => $user->id,
                    'status' => 'paid',
                    'notes' => 'Facture marquée comme payée suite au paiement',
                ]);

                if ($invoice->customer->email) {
                    SendInvoiceNotification::dispatch($invoice, $company, 'paid');
                }
            }

            return response()->json([
                'message' => 'Paiement ajouté avec succès',
                'data' => $payment,
            ], 201);
        });
    }

    public function generatePdf(Request $request, Company $company, Invoice $invoice)
    {
        $this->authorize('generatePdf', [$invoice, $company]);

        $pdf = Pdf::loadView('invoices.pdf', [
            'invoice' => $invoice->load(['customer', 'items.product', 'company']),
        ]);

        $filename = "invoice_{$invoice->reference}.pdf";
        $path = "invoices/{$company->id}/{$filename}";
        Storage::disk('public')->put($path, $pdf->output());

        return response()->json([
            'message' => 'PDF généré avec succès',
            'url' => Storage::disk('public')->url($path),
        ]);
    }

    public function statistics(Request $request, Company $company)
    {
        $this->authorize('viewAny', [Invoice::class, $company]);

        $stats = [
            'total_invoices' => $company->invoices()->count(),
            'draft_invoices' => $company->invoices()->where('status', 'draft')->count(),
            'sent_invoices' => $company->invoices()->where('status', 'sent')->count(),
            'paid_invoices' => $company->invoices()->where('status', 'paid')->count(),
            'overdue_invoices' => $company->invoices()->where('status', 'overdue')->count(),
            'total_revenue' => $company->invoices()->where('status', 'paid')->sum('total'),
            'outstanding_amount' => $company->invoices()->whereNotIn('status', ['paid'])->sum('total'),
        ];

        $revenueByMonth = $company->invoices()
            ->select(
                DB::raw('DATE_FORMAT(issue_date, "%Y-%m") as month'),
                DB::raw('SUM(total) as revenue'),
                DB::raw('COUNT(*) as invoice_count')
            )
            ->where('status', 'paid')
            ->where('issue_date', '>=', now()->subMonths(12))
            ->groupBy('month')
            ->orderBy('month')
            ->get()
            ->map(function ($item) {
                return [
                    'month' => $item->month,
                    'revenue' => $item->revenue,
                    'invoice_count' => $item->invoice_count,
                ];
            });

        return response()->json([
            'message' => 'Statistiques des factures récupérées avec succès',
            'data' => [
                'general' => $stats,
                'revenue_by_month' => $revenueByMonth,
            ],
        ]);
    }

    public function import(Request $request, Company $company)
    {
        $this->authorize('create', [Invoice::class, $company]);

        $request->validate([
            'file' => 'required|file|mimes:csv,txt|max:10240',
        ]);

        try {
            Excel::import(new InvoicesImport($company->id, Auth::id()), $request->file('file'));

            $newInvoices = $company->invoices()->where('created_at', '>=', now()->subSeconds(30))->get();
            foreach ($newInvoices as $invoice) {
                if ($invoice->customer->email && $invoice->status === 'sent') {
                    SendInvoiceNotification::dispatch($invoice, $company, 'sent');
                }
            }

            return response()->json([
                'message' => 'Factures importées avec succès',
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
                'message' => 'Erreur lors de l\'importation des factures',
                'errors' => $errors,
            ], 422);
        }
    }

    public function export(Request $request, Company $company)
    {
        $this->authorize('viewAny', [Invoice::class, $company]);

        $filters = $request->only(['status', 'customer_id', 'date_from', 'date_to']);
        $search = $request->input('search');

        return Excel::download(
            new InvoicesExport($company->id, $search, $filters),
            'invoices_company_' . $company->id . '_' . now()->format('Ymd_His') . '.csv'
        );
    }
}
