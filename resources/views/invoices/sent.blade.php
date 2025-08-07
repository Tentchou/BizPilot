<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Nouvelle facture de {{ $company->name }}</title>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; background-color: #f9f9f9; }
        .header { background-color: #007bff; color: white; padding: 10px; text-align: center; }
        .content { padding: 20px; background-color: white; border-radius: 5px; }
        .footer { margin-top: 20px; text-align: center; font-size: 12px; color: #777; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Nouvelle facture</h1>
        </div>
        <div class="content">
            <p>Cher(e) {{ $invoice->customer->name }},</p>
            <p>Nous vous envoyons la facture <strong>{{ $invoice->reference }}</strong> de {{ $company->name }}.</p>
            <ul>
                <li><strong>Date d'émission</strong> : {{ $invoice->issue_date->format('d/m/Y') }}</li>
                <li><strong>Date d'échéance</strong> : {{ $invoice->due_date ? $invoice->due_date->format('d/m/Y') : 'N/A' }}</li>
                <li><strong>Montant total</strong> : {{ number_format($invoice->total, 2) }} Fcfa</li>
            </ul>
            <p>Veuillez procéder au paiement avant la date d'échéance.</p>
            <p>Cordialement,</p>
            <p>L'équipe {{ $company->name }}</p>
        </div>
        <div class="footer">
            <p>&copy; {{ date('Y') }} {{ $company->name }}. Tous droits réservés.</p>
        </div>
    </div>
</body>
</html>
