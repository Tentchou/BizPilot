<?php

namespace App\Jobs;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

class SendTwoFactorEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $user;
    protected $code;

    public function __construct(User $user, string $code)
    {
        $this->user = $user;
        $this->code = $code;
    }

    public function handle(): void
    {
        $htmlContent = "
        <!DOCTYPE html>
        <html lang=\"fr\">
        <head>
            <meta charset=\"UTF-8\">
            <meta name=\"viewport\" content=\"width=device-width, initial-scale=1.0\">
            <title>Code de vérification 2FA</title>
            <style>
                body {
                    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
                    background-color: #f7fafc;
                    margin: 0;
                    padding: 0;
                    color: #4a5568;
                }
                .container {
                    max-width: 600px;
                    margin: 30px auto;
                    background-color: #ffffff;
                    border-radius: 12px;
                    overflow: hidden;
                    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
                }
                .header {
                    background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);
                    padding: 30px 20px;
                    text-align: center;
                    color: white;
                }
                .logo {
                    font-size: 28px;
                    font-weight: bold;
                    margin-bottom: 10px;
                }
                .tagline {
                    font-size: 16px;
                    opacity: 0.9;
                }
                .content {
                    padding: 40px;
                    text-align: center;
                }
                .title {
                    color: #2d3748;
                    font-size: 24px;
                    margin-bottom: 20px;
                    font-weight: 600;
                }
                .code-container {
                    background-color: #f1f5f9;
                    border-radius: 8px;
                    padding: 20px;
                    margin: 30px 0;
                    border: 2px dashed #cbd5e0;
                }
                .code {
                    font-size: 32px;
                    font-weight: bold;
                    letter-spacing: 8px;
                    color: #4f46e5;
                    font-family: 'Courier New', monospace;
                }
                .description {
                    color: #718096;
                    line-height: 1.6;
                    margin: 20px 0;
                }
                .footer {
                    background-color: #edf2f7;
                    padding: 20px;
                    text-align: center;
                    color: #718096;
                    font-size: 14px;
                    border-top: 1px solid #e2e8f0;
                }
                .security-note {
                    font-size: 13px;
                    color: #e53e3e;
                    margin-top: 15px;
                    font-style: italic;
                }
                @media (max-width: 600px) {
                    .container {
                        margin: 15px;
                        border-radius: 8px;
                    }
                    .content {
                        padding: 25px;
                    }
                    .code {
                        font-size: 28px;
                    }
                }
            </style>
        </head>
        <body>
            <div class=\"container\">
                <div class=\"header\">
                    <div class=\"logo\">BizPilot</div>
                    <div class=\"tagline\">Sécurité et simplicité pour votre entreprise</div>
                </div>
                <div class=\"content\">
                    <h1 class=\"title\">Code de Vérification à Deux Facteurs</h1>
                    <p class=\"description\">Bonjour " . $this->user->name . ",</p>
                    <p class=\"description\">Votre code de vérification à deux facteurs est ci-dessous. Ce code est valable pendant 10 minutes.</p>

                    <div class=\"code-container\">
                        <div class=\"code\">" . $this->code . "</div>
                    </div>

                    <p class=\"description\">Saisissez ce code dans l'application pour finaliser votre connexion sécurisée.</p>

                    <div class=\"security-note\">
                        🔒 Ce code est confidentiel. Ne le partagez avec personne.
                    </div>
                </div>
                <div class=\"footer\">
                    <p>© " . date('Y') . " BizPilot. Tous droits réservés.</p>
                    <p>Ce message a été envoyé automatiquement. Veuillez ne pas répondre à cet email.</p>
                </div>
            </div>
        </body>
        </html>
        ";

        Mail::send([], [], function ($message) use ($htmlContent) {
            $message->to($this->user->email)
                    ->subject('🔐 Code de vérification 2FA pour BizPilot')
                    ->html($htmlContent);
        });
    }
}
