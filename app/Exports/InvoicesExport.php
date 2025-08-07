<?php

namespace App\Exports;

use App\Models\Invoice;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class InvoicesExport implements FromQuery, WithHeadings, WithMapping
{
    protected $companyId;
    protected $search;
    protected $filters;

    public function __construct($companyId, $search = null, $filters = [])
    {
        $this->companyId = $companyId;
        $this->search = $search;
        $this->filters = $filters;
    }

    public function query()
    {
        $query = Invoice::query()->where('company_id', $this->companyId)->with(['customer', 'items']);

        if ($this->search) {
            $query->where(function ($q) {
                $q->where('reference', 'like', "%{$this->search}%")
                  ->orWhereHas('customer', function ($q) {
                      $q->where('name', 'like', "%{$this->search}%");
                  });
            });
        }

        if (isset($this->filters['status'])) {
            $query->where('status', $this->filters['status']);
        }

        if (isset($this->filters['customer_id'])) {
            $query->where('customer_id', $this->filters['customer_id']);
        }

        if (isset($this->filters['date_from'])) {
            $query->where('issue_date', '>=', $this->filters['date_from']);
        }

        if (isset($this->filters['date_to'])) {
            $query->where('issue_date', '<=', $this->filters['date_to']);
        }

        return $query;
    }

    public function headings(): array
    {
        return [
            'Référence',
            'Client',
            'Date d\'émission',
            'Date d\'échéance',
            'Statut',
            'Sous-total',
            'Taux de taxe',
            'Total',
            'Montant dû',
            'Notes',
        ];
    }

    public function map($invoice): array
    {
        return [
            $invoice->reference,
            $invoice->customer->name,
            $invoice->issue_date->format('d/m/Y'),
            $invoice->due_date ? $invoice->due_date->format('d/m/Y') : 'N/A',
            $invoice->status,
            number_format($invoice->subtotal, 2),
            $invoice->tax_rate,
            number_format($invoice->total, 2),
            number_format($invoice->amount_due, 2),
            $invoice->notes,
        ];
    }
}
