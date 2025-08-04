<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

class ResetPasswordNotification extends Notification
{
    use Queueable;
    public $token;

    public function __construct($token)
    {
        $this->token = $token;
    }

    public function via($notifiable)
    {
        return ['mail'];
    }

    public function toMail($notifiable)
    {
        $resetUrl = url("/reset-password?token={$this->token}&email={$notifiable->email}");

        return (new MailMessage)
            ->subject('Réinitialisation de votre mot de passe BizPilot')
            ->greeting('Bonjour ' . $notifiable->name . ',')
            ->line('Tu as demandé la réinitialisation de ton mot de passe.')
            ->action('Réinitialiser mon mot de passe', $resetUrl)
            ->line('Si tu n’as pas demandé ce changement, ignore ce mail.')
            ->salutation('Cordialement, l\'équipe BizPilot');
    }
}
