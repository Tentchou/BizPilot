<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Facture {{ $invoice->reference }}</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; }
        .container { max-width: 800px; margin: 0 auto; padding: 20px; }
        .header { text-align: center; margin-bottom: 20px; }
        .table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        .table th, .table td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        .table th { background-color: #f2f2f2; }
        .footer { margin-top: 20px; text-align: center; font-size: 10px; }
        .header img { max-width: 150px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            @if ($company->logo)
                <img src="{{ Storage::disk('public')->path($company->logo) }}" alt="{{ $company->name }} Logo">
            @endif
            <h1>Facture {{ $invoice->reference }}</h1>
            <p>{{ $company->name }}<br>{{ $company->address }}</p>
        </div>
        <div>
            <p><strong>Client</strong>: {{ $invoice->customer->name }}<br>{{ $invoice->customer->email }}<br>{{ $invoice->customer->address }}</p>
            <p><strong>Date d'émission</strong>: {{ $invoice->issue_date->format('d/m/Y') }}<br>
               <strong>Date d'échéance</strong>: {{ $invoice->due_date ? $invoice->due_date->format('d/m/Y') : 'N/A' }}<br>
               <strong>Statut</strong>: {{ $invoice->status }}</p>
        </div>
        <table class="table">
            <thead>
                <tr>
                    <th>Produit</th>
                    <th>Description</th>
                    <th>Quantité</th>
                    <th>Prix unitaire</th>
                    <th>Remise (%)</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($invoice->items as $item)
                    <tr>
                        <td>{{ $item->product->name }}</td>
                        <td>{{ $item->description }}</td>
                        <td>{{ $item->quantity }}</td>
                        <td>{{ number_format($item->unit_price, 2) }} EUR</td>
                        <td>{{ $item->discount_percentage }}%</td>
                        <td>{{ number_format($item->total_price, 2) }} EUR</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div>
            <p><strong>Sous-total</strong>: {{ number_format($invoice->subtotal, 2) }} EUR</p>
            <p><strong>TVA ({{ $invoice->tax_rate }}%)</strong>: {{ number_format($invoice->total - $invoice->subtotal, 2) }} EUR</p>
            <p><strong>Total</strong>: {{ number_format($invoice->total, 2) }} EUR</p>
            <p><strong>Montant dû</strong>: {{ number_format($invoice->amount_due, 2) }} EUR</p>
        </div>
        @if ($invoice->notes)
            <div>
                <h3>Notes</h3>
                <p>{{ $invoice->notes }}</p>
            </div>
        @endif
        <div class="footer">
            <p>&copy; {{ date('Y') }} {{ $company->name }}. Tous droits réservés.</p>
        </div>
    </div>
</body>
</html>
