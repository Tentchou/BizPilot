<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Alerte de stock faible chez {{ $company->name }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            color: #333;
        }
        .container {
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
            background-color: #f9f9f9;
        }
        .header {
            background-color: #dc3545;
            color: white;
            padding: 10px;
            text-align: center;
        }
        .content {
            padding: 20px;
            background-color: white;
            border-radius: 5px;
        }
        .footer {
            margin-top: 20px;
            text-align: center;
            font-size: 12px;
            color: #777;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Alerte de stock faible</h1>
        </div>
        <div class="content">
            <p>Bonjour,</p>
            <p>Le produit <strong>{{ $product->name }} (SKU: {{ $product->sku }})</strong> a atteint un niveau de stock faible chez {{ $company->name }}.</p>
            <ul>
                <li><strong>Stock actuel</strong> : {{ $product->quantity_in_stock }}</li>
                <li><strong>Seuil de stock faible</strong> : {{ $product->low_stock_threshold }}</li>
            </ul>
            <p>Veuillez vérifier le stock et envisager un réapprovisionnement.</p>
            <p>Cordialement,</p>
            <p>L'équipe BizPilot</p>
        </div>
        <div class="footer">
            <p>&copy; {{ date('Y') }} {{ $company->name }}. Tous droits réservés.</p>
        </div>
    </div>
</body>
</html>
