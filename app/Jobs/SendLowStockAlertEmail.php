<?php

namespace App\Jobs;

use App\Models\Company;
use App\Models\Product;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

class SendLowStockAlertEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $product;
    protected $company;

    public function __construct(Product $product, Company $company)
    {
        $this->product = $product;
        $this->company = $company;
    }

    public function handle(): void
    {
        Mail::send('emails.low_stock_alert', [
            'product' => $this->product,
            'company' => $this->company,
        ], function ($message) {
            $message->to($this->company->createdBy->email)
                    ->subject('Alerte de stock faible pour ' . $this->product->name);
        });
    }
}
