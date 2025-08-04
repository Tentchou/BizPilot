<?php

namespace App\Exports;

use App\Models\Customer;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class CustomersExport implements FromQuery, WithHeadings, WithMapping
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
        $query = Customer::query()->where('company_id', $this->companyId);

        if ($this->search) {
            $query->where(function ($q) {
                $q->where('name', 'like', "%{$this->search}%")
                  ->orWhere('email', 'like', "%{$this->search}%")
                  ->orWhere('phone', 'like', "%{$this->search}%");
            });
        }

        if (isset($this->filters['email'])) {
            $query->where('email', $this->filters['email']);
        }

        if (isset($this->filters['phone'])) {
            $query->where('phone', $this->filters['phone']);
        }

        if (isset($this->filters['status'])) {
            $query->where('status', $this->filters['status']);
        }

        return $query;
    }

    public function headings(): array
    {
        return [
            'ID',
            'Nom',
            'Email',
            'Téléphone',
            'Adresse',
            'Statut',
            'Créé le',
        ];
    }

    public function map($customer): array
    {
        return [
            $customer->id,
            $customer->name,
            $customer->email,
            $customer->phone,
            $customer->address,
            $customer->status,
            $customer->created_at->toDateTimeString(),
        ];
    }
}
