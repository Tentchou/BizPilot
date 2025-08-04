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

class SendCustomerAddedEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $customer;
    protected $company;

    public function __construct(Customer $customer, Company $company)
    {
        $this->customer = $customer;
        $this->company = $company;
    }

    public function handle(): void
    {
        Mail::send('emails.customer_added', [
            'customer' => $this->customer,
            'company' => $this->company,
        ], function ($message) {
            $message->to($this->customer->email)
                    ->subject('Bienvenue chez ' . $this->company->name);
        });
    }
}
