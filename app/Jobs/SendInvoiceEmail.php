<?php

namespace App\Jobs;

use App\Models\Company;
use App\Models\Invoice;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Barryvdh\DomPDF\Facade\Pdf;

class SendInvoiceEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $invoice;
    protected $company;

    public function __construct(Invoice $invoice, Company $company)
    {
        $this->invoice = $invoice;
        $this->company = $company;
    }

    public function handle(): void
    {
        $pdf = Pdf::loadView('invoices.pdf', [
            'invoice' => $this->invoice->load(['customer', 'items.product', 'company']),
        ]);

        Mail::send('emails.invoice', [
            'invoice' => $this->invoice,
            'company' => $this->company,
        ], function ($message) use ($pdf) {
            $message->to($this->invoice->customer->email)
                    ->subject('Facture ' . $this->invoice->reference . ' de ' . $this->company->name)
                    ->attachData($pdf->output(), 'invoice_' . $this->invoice->reference . '.pdf');
        });
    }
}
