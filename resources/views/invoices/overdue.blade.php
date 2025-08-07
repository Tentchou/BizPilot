<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Rappel : Facture en retard</title>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; background-color: #f9f9f9; }
        .header { background-color: #dc3545; color: white; padding: 10px; text-align: center; }
        .content { padding: 20px; background-color: white; border-radius: 5px; }
        .footer { margin-top: 20px; text-align: center; font-size: 12px; color: #777; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Rappel : Facture en retard</h1>
        </div>
        <div class="content">
            <p>Cher(e) {{ $invoice->customer->name }},</p>
            <p>La facture <strong>{{ $invoice->reference }}</strong> est en retard de paiement.</p>
            <ul>
                <li><strong>Date d'échéance</strong> : {{ $invoice->due_date->format('d/m/Y') }}</li>
                <li><strong>Montant dû</strong> : {{ number_format($invoice->amount_due, 2) }} EUR</li>
            </ul>
            <p>Veuillez régulariser la situation dès que possible.</p>
            <p>Cordialement,</p>
            <p>L'équipe {{ $company->name }}</p>
        </div>
        <div class="footer">
            <p>&copy; {{ date('Y') }} {{ $company->name }}. Tous droits réservés.</p>
        </div>
    </div>
</body>
</html>
