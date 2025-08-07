<?php

namespace App\Jobs;

use App\Models\Invitation;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

class SendInvitationEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $invitation;

    public function __construct(Invitation $invitation)
    {
        $this->invitation = $invitation;
    }

    public function handle(): void
    {
        Mail::send('emails.invitation', [
            'invitation' => $this->invitation,
            'company' => $this->invitation->company,
            'role' => $this->invitation->role,
        ], function ($message) {
            $message->to($this->invitation->email)
                    ->subject('Invitation à rejoindre ' . $this->invitation->company->name);
        });
    }
}
