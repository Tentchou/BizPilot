<?php

namespace App\Policies;

use App\Models\Company;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class InvoicePolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user, Company $company): bool
    {
        return $user->hasPermission('view_invoices', $company->id);
    }

    public function view(User $user, Invoice $invoice, Company $company): bool
    {
        return $user->hasPermission('view_invoices', $company->id) && $invoice->company_id === $company->id;
    }

    public function create(User $user, Company $company): bool
    {
        return $user->hasPermission('manage_invoices', $company->id);
    }

    public function update(User $user, Invoice $invoice, Company $company): bool
    {
        return $user->hasPermission('manage_invoices', $company->id) && $invoice->company_id === $company->id;
    }

    public function delete(User $user, Invoice $invoice, Company $company): bool
    {
        return $user->hasPermission('manage_invoices', $company->id) && $invoice->company_id === $company->id;
    }

    public function managePayments(User $user, Invoice $invoice, Company $company): bool
    {
        return $user->hasPermission('manage_invoices', $company->id) && $invoice->company_id === $company->id;
    }

    public function generatePdf(User $user, Invoice $invoice, Company $company): bool
    {
        return $user->hasPermission('view_invoices', $company->id) && $invoice->company_id === $company->id;
    }
}
