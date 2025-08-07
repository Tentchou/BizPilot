<?php

namespace App\Imports;

use App\Models\Invoice;
use App\Models\Product;
use App\Models\Customer;
use App\Models\InvoiceItem;
use Illuminate\Validation\Rule;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use App\Jobs\SendLowStockAlertEmail;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class InvoicesImport implements ToCollection, WithHeadingRow
{
    protected $companyId;
    protected $userId;

    public function __construct($companyId, $userId)
    {
        $this->companyId = $companyId;
        $this->userId = $userId;
    }

    public function collection(Collection $rows)
    {
        $invoices = $rows->groupBy('reference');

        foreach ($invoices as $reference => $items) {
            $firstItem = $items->first();
            $customer = Customer::where('company_id', $this->companyId)
                ->where('email', $firstItem['customer_email'])
                ->first();

            if (!$customer) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'customer_email' => "Le client avec l'email {$firstItem['customer_email']} n'existe pas.",
                ]);
            }

            $validator = Validator::make($firstItem->toArray(), [
                'reference' => 'required|string|max:100|unique:invoices,reference,NULL,id,company_id,' . $this->companyId,
                'issue_date' => 'required|date',
                'due_date' => 'nullable|date|after_or_equal:issue_date',
                'tax_rate' => 'required|numeric|min:0|max:100',
                'notes' => 'nullable|string|max:2000',
            ]);

            if ($validator->fails()) {
                throw \Illuminate\Validation\ValidationException::withMessages($validator->errors()->toArray());
            }

            $subtotal = 0;
            foreach ($items as $item) {
                $product = Product::where('company_id', $this->companyId)
                    ->where('sku', $item['product_sku'])
                    ->first();

                if (!$product) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'product_sku' => "Le produit avec le SKU {$item['product_sku']} n'existe pas.",
                    ]);
                }

                $validator = Validator::make($item->toArray(), [
                    'quantity' => 'required|integer|min:1',
                    'unit_price' => 'required|numeric|min:0',
                    'discount_percentage' => 'nullable|numeric|min:0|max:100',
                ]);

                if ($validator->fails()) {
                    throw \Illuminate\Validation\ValidationException::withMessages($validator->errors()->toArray());
                }

                if ($item['quantity'] > $product->quantity_in_stock) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'quantity' => "Stock insuffisant pour le produit {$product->name} (quantité demandée : {$item['quantity']}, stock disponible : {$product->quantity_in_stock}).",
                    ]);
                }

                $subtotal += $item['quantity'] * $item['unit_price'] * (1 - ($item['discount_percentage'] ?? 0) / 100);
            }

            $total = $subtotal * (1 + $firstItem['tax_rate'] / 100);

            DB::transaction(function () use ($firstItem, $items, $customer, $reference, $subtotal, $total) {
                $invoice = Invoice::create([
                    'company_id' => $this->companyId,
                    'customer_id' => $customer->id,
                    'reference' => $reference,
                    'issue_date' => $firstItem['issue_date'],
                    'due_date' => $firstItem['due_date'],
                    'status' => $firstItem['status'] ?? 'draft',
                    'subtotal' => $subtotal,
                    'tax_rate' => $firstItem['tax_rate'],
                    'total' => $total,
                    'notes' => $firstItem['notes'],
                ]);

                foreach ($items as $item) {
                    $product = Product::where('company_id', $this->companyId)
                        ->where('sku', $item['product_sku'])
                        ->first();

                    $invoice->items()->create([
                        'product_id' => $product->id,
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
                        'user_id' => $this->userId,
                        'type' => 'exit',
                        'quantity' => $item['quantity'],
                        'reason' => "Importation de la facture {$invoice->reference}",
                    ]);

                    if ($product->isLowStock()) {
                        SendLowStockAlertEmail::dispatch($product, $invoice->company);
                    }
                }

                $invoice->statusHistories()->create([
                    'user_id' => $this->userId,
                    'status' => $invoice->status,
                    'notes' => 'Facture importée',
                ]);
            });
        }
    }
}
