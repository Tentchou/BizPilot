<?php

namespace App\Jobs;

use App\Models\Company;
use App\Models\Customer;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

class SendCustomerStatusChangedEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $customer;
    protected $company;
    protected $oldStatus;
    protected $newStatus;

    public function __construct(Customer $customer, Company $company, string $oldStatus, string $newStatus)
    {
        $this->customer = $customer;
        $this->company = $company;
        $this->oldStatus = $oldStatus;
        $this->newStatus = $newStatus;
    }

    public function handle(): void
    {
        Mail::send('emails.customer_status_changed', [
            'customer' => $this->customer,
            'company' => $this->company,
            'oldStatus' => $this->oldStatus,
            'newStatus' => $this->newStatus,
        ], function ($message) {
            $message->to($this->customer->email)
                    ->subject('Mise à jour de votre statut chez ' . $this->company->name);
        });
    }
}
