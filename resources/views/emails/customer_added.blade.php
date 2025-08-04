<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Bienvenue chez {{ $company->name }}</title>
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
            background-color: #007bff;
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
            <h1>Bienvenue chez {{ $company->name }}</h1>
        </div>
        <div class="content">
            <p>Cher(e) {{ $customer->name }},</p>
            <p>Nous sommes ravis de vous accueillir comme client chez {{ $company->name }} !</p>
            <p>Vos informations :</p>
            <ul>
                <li><strong>Nom</strong> : {{ $customer->name }}</li>
                @if($customer->email)
                    <li><strong>Email</strong> : {{ $customer->email }}</li>
                @endif
                @if($customer->phone)
                    <li><strong>Téléphone</strong> : {{ $customer->phone }}</li>
                @endif
                @if($customer->address)
                    <li><strong>Adresse</strong> : {{ $customer->address }}</li>
                @endif
                <li><strong>Statut</strong> : {{ ucfirst($customer->status) }}</li>
            </ul>
            <p>Pour toute question, contactez-nous à l'adresse {{ $company->email ?? 'support@bizpilot.com' }}.</p>
            <p>Cordialement,</p>
            <p>L'équipe {{ $company->name }}</p>
        </div>
        <div class="footer">
            <p>&copy; {{ date('Y') }} {{ $company->name }}. Tous droits réservés.</p>
        </div>
    </div>
</body>
</html>
