<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run()
    {
        \App\Models\User::factory(5)->create()->each(function ($user) {
            $companies = \App\Models\Company::factory(2)->create(['created_by' => $user->id]);
            foreach ($companies as $company) {
                $company->users()->attach($user->id, ['role' => 'owner']);
                \App\Models\Customer::factory(5)->create(['company_id' => $company->id]);
                \App\Models\Product::factory(5)->create(['company_id' => $company->id]);
                \App\Models\Transaction::factory(5)->create(['company_id' => $company->id]);

                $invoices = \App\Models\Invoice::factory(2)->create([
                    'company_id' => $company->id,
                    'customer_id' => $company->customers()->inRandomOrder()->first()->id,
                ]);

                foreach ($invoices as $invoice) {
                    \App\Models\InvoiceItem::factory(3)->create([
                        'invoice_id' => $invoice->id,
                        'product_id' => $company->products()->inRandomOrder()->first()->id,
                    ]);
                }
            }
        });
    }

}
