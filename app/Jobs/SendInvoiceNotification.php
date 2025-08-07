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

class SendInvoiceNotification implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $invoice;
    protected $company;
    protected $type;

    public function __construct(Invoice $invoice, Company $company, string $type)
    {
        $this->invoice = $invoice;
        $this->company = $company;
        $this->type = $type;
    }

    public function handle(): void
    {
        $template = match ($this->type) {
            'sent' => 'invoices.sent',
            'paid' => 'invoices.paid',
            'overdue' => 'invoices.overdue',
            default => null,
        };

        if ($template) {
            Mail::send($template, [
                'invoice' => $this->invoice,
                'company' => $this->company,
            ], function ($message) {
                $message->to($this->invoice->customer->email)
                        ->subject(match ($this->type) {
                            'sent' => 'Nouvelle facture de ' . $this->company->name,
                            'paid' => 'Confirmation de paiement de la facture ' . $this->invoice->reference,
                            'overdue' => 'Rappel : Facture en retard ' . $this->invoice->reference,
                        });
            });
        }
    }
}
