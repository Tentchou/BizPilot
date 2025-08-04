<?php

namespace App\Jobs;

use App\Models\Company;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

class SendCompanyAssignmentEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $user;
    protected $company;
    protected $role;

    public function __construct(User $user, Company $company, string $role)
    {
        $this->user = $user;
        $this->company = $company;
        $this->role = $role;
    }

    public function handle(): void
    {
        Mail::raw(
            "Vous avez été ajouté à l'entreprise '{$this->company->name}' avec le rôle '{$this->role}'.",
            function ($message) {
                $message->to($this->user->email)
                        ->subject('Ajout à une entreprise sur BizPilot');
            }
        );
    }
}
