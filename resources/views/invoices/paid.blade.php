<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Confirmation de paiement</title>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; background-color: #f9f9f9; }
        .header { background-color: #28a745; color: white; padding: 10px; text-align: center; }
        .content { padding: 20px; background-color: white; border-radius: 5px; }
        .footer { margin-top: 20px; text-align: center; font-size: 12px; color: #777; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Confirmation de paiement</h1>
        </div>
        <div class="content">
            <p>Cher(e) {{ $invoice->customer->name }},</p>
            <p>Nous confirmons que la facture <strong>{{ $invoice->reference }}</strong> a été payée en totalité.</p>
            <ul>
                <li><strong>Montant payé</strong> : {{ number_format($invoice->total, 2) }} Fcfa</li>
                <li><strong>Date de paiement</strong> : {{ $invoice->payments()->latest()->first()->payment_date->format('d/m/Y') }}</li>
            </ul>
            <p>Merci pour votre paiement.</p>
            <p>Cordialement,</p>
            <p>L'équipe {{ $company->name }}</p>
        </div>
        <div class="footer">
            <p>&copy; {{ date('Y') }} {{ $company->name }}. Tous droits réservés.</p>
        </div>
    </div>
</body>
</html>
